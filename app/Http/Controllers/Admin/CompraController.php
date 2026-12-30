<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\GeminiRateLimitException;
use App\Http\Controllers\Controller;
use App\Models\InvenInformacion;
use App\Models\OrderInven;
use App\Services\AzureInvoiceOcr;
use App\Services\GeminiInvoiceOcr;
use App\Services\OpenRouterInvoiceOcr;
use App\Services\OcrSettings;
use App\Support\PurchaseTotals;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class CompraController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            abort_unless($request->user()->canManagePurchases(), 403);

            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $db = DB::connection('company');
        $filters = $request->validate([
            'buscar' => 'nullable|string|max:80',
            'proveedor_id' => 'nullable|integer',
            'estado' => 'nullable|in:pendiente,recibida',
            'tipo_compra' => 'nullable|in:nacional,internacional',
            'fecha_desde' => 'nullable|date',
            'fecha_hasta' => 'nullable|date',
        ]);
        if (!empty($filters['fecha_desde']) && !empty($filters['fecha_hasta'])
            && \Carbon\Carbon::parse($filters['fecha_hasta'])->lt(\Carbon\Carbon::parse($filters['fecha_desde']))) {
            throw ValidationException::withMessages([
                'fecha_hasta' => 'La fecha hasta debe ser igual o posterior a la fecha desde.',
            ]);
        }
        $query = $db->table('compras as c')
            ->join('compra_proveedores as p', 'p.id', '=', 'c.proveedor_id')
            ->leftJoin('DEPOSITO as d', function ($join) {
                $join->whereRaw('d.CDEPOS COLLATE utf8mb4_unicode_ci = c.CDEPOS COLLATE utf8mb4_unicode_ci');
            })
            ->select('c.*', 'p.nombre as proveedor_nombre', 'd.DDEPOS as deposito_nombre')
            ->selectSub(function ($query) {
                $query->from('compra_detalles')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('compra_id', 'c.id');
            }, 'lineas')
            ->when(!empty($filters['buscar']), function ($query) use ($filters) {
                $term = '%' . $filters['buscar'] . '%';
                $query->where(function ($query) use ($term) {
                    $query->where('c.nro_factura', 'like', $term)
                        ->orWhere('c.nro_control', 'like', $term)
                        ->orWhere('p.nombre', 'like', $term);
                });
            })
            ->when(!empty($filters['proveedor_id']), function ($query) use ($filters) {
                $query->where('c.proveedor_id', $filters['proveedor_id']);
            })
            ->when(!empty($filters['estado']), function ($query) use ($filters) {
                $query->where('c.estado', $filters['estado']);
            })
            ->when(!empty($filters['tipo_compra']), function ($query) use ($filters) {
                $query->where('c.tipo_compra', $filters['tipo_compra']);
            })
            ->when(!empty($filters['fecha_desde']), function ($query) use ($filters) {
                $query->whereDate('c.fecha', '>=', $filters['fecha_desde']);
            })
            ->when(!empty($filters['fecha_hasta']), function ($query) use ($filters) {
                $query->whereDate('c.fecha', '<=', $filters['fecha_hasta']);
            })
            ->orderByDesc('c.fecha')
            ->orderByDesc('c.id');
        $compras = $query->paginate(15)->withQueryString();
        $proveedores = $db->table('compra_proveedores')->orderBy('nombre')->get();
        $pendientes = $db->table('compras')->where('estado', 'pendiente')->count();
        $recibidas = $db->table('compras')->where('estado', 'recibida')->count();

        return view('admin.compras.list', compact('proveedores', 'compras', 'pendientes', 'recibidas', 'filters'));
    }

    public function create()
    {
        return view('admin.compras.index', array_merge(
            $this->purchaseFormData(),
            ['purchase' => null, 'formItems' => []]
        ));
    }

    public function show($id)
    {
        $db = DB::connection('company');
        $purchase = $db->table('compras as c')
            ->join('compra_proveedores as p', 'p.id', '=', 'c.proveedor_id')
            ->leftJoin('DEPOSITO as d', function ($join) {
                $join->whereRaw('d.CDEPOS COLLATE utf8mb4_unicode_ci = c.CDEPOS COLLATE utf8mb4_unicode_ci');
            })
            ->where('c.id', $id)
            ->select('c.*', 'p.nombre as proveedor_nombre', 'd.DDEPOS as deposito_nombre')
            ->first();
        abort_if(!$purchase, 404);

        $items = $db->table('compra_detalles')->where('compra_id', $id)->orderBy('id')->get();

        $totals = PurchaseTotals::calculate($items);

        return view('admin.compras.show', compact('purchase', 'items', 'totals'));
    }

    public function analyzeInvoice(Request $request, AzureInvoiceOcr $azureOcr, GeminiInvoiceOcr $geminiOcr)
    {
        $data = $request->validate([
            'proveedor_id' => 'required|integer',
            'ocr_provider' => 'required|in:azure,gemini,openrouter',
            'factura_imagen' => 'required|image|mimes:jpg,jpeg,png,webp|max:10240',
        ]);

        if (in_array($data['ocr_provider'], ['openrouter', 'gemini'], true)
            && ! app(OcrSettings::class)->providers()[$data['ocr_provider']]) {
            return response()->json(['message' => 'Este proveedor de OCR está deshabilitado en la configuración.'], 403);
        }

        $db = DB::connection('company');
        $supplier = $db->table('compra_proveedores')
            ->where('id', $data['proveedor_id'])
            ->where('activo', true)
            ->first();
        if (! $supplier) {
            throw ValidationException::withMessages([
                'proveedor_id' => 'Selecciona un proveedor activo y válido antes de leer la factura.',
            ]);
        }

        try {
            if ($data['ocr_provider'] === 'openrouter') {
                $extracted = app(OpenRouterInvoiceOcr::class)->analyze($request->file('factura_imagen'), app(OcrSettings::class)->model());
            } else {
                $ocr = $data['ocr_provider'] === 'gemini' ? $geminiOcr : $azureOcr;
                $extracted = $ocr->analyze($request->file('factura_imagen'));
            }
        } catch (GeminiRateLimitException $exception) {
            report($exception);
            $retryAfter = $exception->retryAfterSeconds();
            $message = 'El servicio de lectura alcanzó un límite de solicitudes o cuota (HTTP 429).';
            if ($retryAfter !== null) {
                $message .= ' Espera aproximadamente '.$retryAfter.' segundos antes de volver a intentarlo.';
            } else {
                $message .= ' Espera antes de reintentar y solicita revisar las cuotas del modelo.';
            }

            $headers = $retryAfter === null ? [] : ['Retry-After' => (string) $retryAfter];

            return response()->json([
                'message' => $message,
                'retry_after_seconds' => $retryAfter,
            ], 429, $headers);
        } catch (ConnectionException $exception) {
            report($exception);

            $previous = $exception->getPrevious();
            if ($previous instanceof ConnectException
                && defined('CURLE_OPERATION_TIMEDOUT')
                && ($previous->getHandlerContext()['errno'] ?? null) === CURLE_OPERATION_TIMEDOUT) {
                return response()->json([
                    'message' => 'Se agotó el tiempo de espera al conectar con la IA o analizar la factura. Intenta nuevamente; si continúa, revisa los registros del servidor.',
                ], 504);
            }

            return response()->json([
                'message' => 'No se pudo conectar con el servicio de Lectura de documento o se agotó el tiempo de espera. Verifica la conexión del servidor e intenta nuevamente.',
            ], 502);
        } catch (RuntimeException $exception) {
            report($exception);
            $status = $exception->getCode() > 0 ? ' (HTTP '.$exception->getCode().')' : '';
            $safeMessages = [
                'Gemini API no está configurado.' => 'El servicio de lectura no está configurado.',
                'El modelo de Gemini configurado no es válido.' => 'El modelo de lectura configurado no es válido.',
                'Gemini no completó el análisis de la factura.' => 'El servicio de lectura no completó el análisis de la factura.',
                'Gemini devolvió una respuesta vacía o no válida.' => 'El servicio de lectura devolvió una respuesta vacía o no válida.',
                'Gemini devolvió datos que no son JSON válido.' => 'El servicio de lectura devolvió datos que no son JSON válido.',
                'Gemini devolvió una estructura de factura no válida.' => 'El servicio de lectura devolvió una estructura de factura no válida.',
                'Gemini devolvió una línea de producto no válida.' => 'El servicio de lectura devolvió una línea de producto no válida.',
                'Azure AI Document Intelligence no está configurado.' => 'El servicio de lectura no está configurado.',
                'OpenRouter API no está configurado.' => 'El servicio de lectura no está configurado.',
                'No se pudo consultar el catálogo de modelos de OpenRouter.' => 'No se pudo consultar el catálogo de modelos de lectura.',
                'OpenRouter devolvió una respuesta vacía o no válida.' => 'El servicio de lectura devolvió una respuesta vacía o no válida.',
                'OpenRouter devolvió datos que no son JSON válido.' => 'El servicio de lectura devolvió datos que no son JSON válido.',
                'OpenRouter devolvió una estructura de factura no válida.' => 'El servicio de lectura devolvió una estructura de factura no válida.',
                'OpenRouter devolvió una línea de producto no válida.' => 'El servicio de lectura devolvió una línea de producto no válida.',
            ];
            if ($data['ocr_provider'] === 'gemini' && $exception->getCode() === 503) {
                $message = 'IA no está disponible temporalmente (HTTP 503). Intenta nuevamente en unos minutos.';
            } elseif ($data['ocr_provider'] === 'openrouter' && in_array($exception->getCode(), [401, 403], true)) {
                $message = 'El servicio de lectura rechazó la autorización. Solicita revisar la clave y los permisos configurados.';
            } elseif ($data['ocr_provider'] === 'openrouter' && $exception->getCode() === 402) {
                $message = 'El servicio de lectura requiere créditos suficientes para el modelo seleccionado (HTTP 402).';
            } elseif ($data['ocr_provider'] === 'openrouter' && $exception->getCode() === 429) {
                $message = 'El servicio de lectura alcanzó un límite de solicitudes o cuota (HTTP 429). Espera antes de intentar nuevamente.';
            } elseif (isset($safeMessages[$exception->getMessage()])) {
                $message = $safeMessages[$exception->getMessage()];
            } else {
                $message = 'No se pudo analizar la factura'.$status.'. Revisa el registro del servidor o completa los datos manualmente.';
            }

            return response()->json([
                'message' => $message,
            ], 502);
        }

        $supplierCodes = collect($extracted['items'])
            ->pluck('codigo_proveedor')
            ->filter(function ($code) {
                return $code !== null && $code !== '';
            })
            ->unique()
            ->values();
        $mappings = $supplierCodes->isEmpty()
            ? collect()
            : $db->table('compra_proveedor_productos')
                ->where('proveedor_id', $supplier->id)
                ->whereIn('codigo_proveedor', $supplierCodes)
                ->get()
                ->keyBy('codigo_proveedor');

        $extracted['items'] = array_map(function ($item) use ($mappings) {
            $mapping = $item['codigo_proveedor'] !== null && $item['codigo_proveedor'] !== ''
                ? $mappings->get($item['codigo_proveedor'])
                : null;
            $product = $mapping
                ? (new OrderInven())->where('CODIGO', $mapping->codigo_inven)
                    ->first(['CODIGO', 'DESCR', 'ULTIMO', 'UNIPAQ', 'IMPUEST'])
                : null;

            $item['producto_inven'] = $product ? [
                'codigo' => (string) $product->CODIGO,
                'descripcion' => $product->DESCR,
                'ultimo' => $product->ULTIMO,
                'unipaq' => $product->UNIPAQ,
                'iva_porcentaje' => $product->IMPUEST,
            ] : null;

            return $item;
        }, $extracted['items']);

        return response()->json($extracted);
    }

    public function associateSupplierProduct(Request $request, $id)
    {
        $data = $request->validate([
            'codigo_proveedor' => 'required|string|max:100',
            'codigo_inven' => 'required|string|max:30',
        ]);

        $db = DB::connection('company');
        $supplier = $db->table('compra_proveedores')->where('id', $id)->where('activo', true)->first();
        abort_if(! $supplier, 404);

        $product = (new OrderInven())
            ->where('CODIGO', $data['codigo_inven'])
            ->first(['CODIGO', 'DESCR', 'ULTIMO', 'UNIPAQ', 'IMPUEST']);
        if (! $product) {
            throw ValidationException::withMessages([
                'codigo_inven' => 'Selecciona un producto válido del inventario.',
            ]);
        }

        $mappingKey = [
            'proveedor_id' => $supplier->id,
            'codigo_proveedor' => trim($data['codigo_proveedor']),
        ];
        $now = now();
        $db->table('compra_proveedor_productos')->upsert(
            [array_merge($mappingKey, [
                'codigo_inven' => $product->CODIGO,
                'created_at' => $now,
                'updated_at' => $now,
            ])],
            ['proveedor_id', 'codigo_proveedor'],
            ['codigo_inven', 'updated_at']
        );

        return response()->json([
            'producto' => [
                'codigo' => (string) $product->CODIGO,
                'descripcion' => $product->DESCR,
                'ultimo' => $product->ULTIMO,
                'unipaq' => $product->UNIPAQ,
                'iva_porcentaje' => $product->IMPUEST,
            ],
        ]);
    }

    public function invoiceImage($id)
    {
        $purchase = DB::connection('company')->table('compras')->where('id', $id)->first();
        abort_if(! $purchase || ! $purchase->factura_imagen_path, 404);

        $expectedDirectory = 'purchases/invoices/'.(int) auth()->user()->company_id.'/';
        $relativePath = Str::after($purchase->factura_imagen_path, $expectedDirectory);
        abort_unless(
            Str::startsWith($purchase->factura_imagen_path, $expectedDirectory)
                && $relativePath !== ''
                && basename($relativePath) === $relativePath,
            404
        );
        abort_unless(Storage::disk('local')->exists($purchase->factura_imagen_path), 404);

        return Storage::disk('local')->response($purchase->factura_imagen_path, null, [
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function edit($id)
    {
        $db = DB::connection('company');
        $purchase = $db->table('compras')->where('id', $id)->first();
        abort_if(!$purchase, 404);
        abort_if($purchase->estado !== 'pendiente', 409, 'Solo se pueden modificar compras pendientes.');

        $formItems = $db->table('compra_detalles')
            ->where('compra_id', $id)
            ->get()
            ->map(function ($item) {
                return [
                    'nuevo' => false,
                    'codigo' => $item->codigo,
                    'descripcion' => $item->descripcion,
                    'cantidad' => $item->cantidad,
                    'unidades_caja' => $item->unidades_caja,
                    'costo_unitario' => $item->costo_unitario,
                    'iva_porcentaje' => $item->iva_porcentaje,
                ];
            })
            ->values()
            ->all();

        return view('admin.compras.index', array_merge(
            $this->purchaseFormData(),
            compact('purchase', 'formItems')
        ));
    }

    public function print($id)
    {
        $db = DB::connection('company');
        $purchase = $db->table('compras as c')
            ->join('compra_proveedores as p', 'p.id', '=', 'c.proveedor_id')
            ->leftJoin('DEPOSITO as d', function ($join) {
                $join->whereRaw('d.CDEPOS COLLATE utf8mb4_unicode_ci = c.CDEPOS COLLATE utf8mb4_unicode_ci');
            })
            ->where('c.id', $id)
            ->select('c.*', 'p.nombre as proveedor_nombre', 'p.rif as proveedor_rif', 'p.direccion as proveedor_direccion', 'p.telefono as proveedor_telefono', 'd.DDEPOS as deposito_nombre')
            ->first();
        abort_if(!$purchase, 404);

        $items = $db->table('compra_detalles')->where('compra_id', $id)->orderBy('id')->get();

        $totals = PurchaseTotals::calculate($items);

        return view('admin.compras.print', compact('purchase', 'items', 'totals'));
    }

    private function purchaseFormData(): array
    {
        $db = DB::connection('company');

        return [
            'proveedores' => $db->table('compra_proveedores')->orderBy('nombre')->get(),
            'depositos' => $db->table('DEPOSITO')->orderBy('DDEPOS')->get(['CDEPOS', 'DDEPOS']),
            'grupos' => $db->table('GRUPO')->orderBy('DGRUPO')->get(['CGRUPO', 'DGRUPO']),
            'ocrProviders' => app(OcrSettings::class)->providers(),
        ];
    }

    public function searchProducts(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        if ($search === '') {
            return response()->json(['results' => []]);
        }
        $request->validate(['q' => 'required|string|min:1|max:80']);

        $products = (new OrderInven())
            ->where(function ($query) use ($search) {
                $query->where('CODIGO', 'like', '%' . $search . '%')
                    ->orWhere('DESCR', 'like', '%' . $search . '%')
                    ->orWhere('ALTERNO', 'like', '%' . $search . '%');
            })
            ->orderBy('DESCR')
            ->limit(20)
            ->get(['CODIGO', 'DESCR', 'ALTERNO', 'ULTIMO', 'UNIPAQ', 'IMPUEST']);

        return response()->json([
            'results' => $products->map(function ($product) {
                return [
                    'id' => (string) $product->CODIGO,
                    'text' => $product->CODIGO . ' — ' . $product->DESCR,
                    'codigo' => (string) $product->CODIGO,
                    'descripcion' => $product->DESCR,
                    'ultimo' => $product->ULTIMO,
                    'unipaq' => $product->UNIPAQ,
                    'iva_porcentaje' => $product->IMPUEST,
                ];
            }),
        ]);
    }

    public function storeSupplier(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:150',
            'rif' => 'nullable|string|max:30',
            'telefono' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:150',
            'direccion' => 'nullable|string|max:500',
        ]);

        $id = DB::connection('company')->table('compra_proveedores')->insertGetId(array_merge($data, [
            'activo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return response()->json([
            'message' => 'Proveedor creado.',
            'proveedor' => DB::connection('company')->table('compra_proveedores')->find($id),
        ], 201);
    }

    public function updateSupplier(Request $request, $id)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:150',
            'rif' => 'nullable|string|max:30',
            'telefono' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:150',
            'direccion' => 'nullable|string|max:500',
            'activo' => 'required|boolean',
        ]);

        $db = DB::connection('company');
        $updated = $db->table('compra_proveedores')->where('id', $id)->update(array_merge($data, [
            'updated_at' => now(),
        ]));

        if (!$updated && !$db->table('compra_proveedores')->where('id', $id)->exists()) {
            abort(404);
        }

        return response()->json([
            'message' => 'Proveedor actualizado.',
            'proveedor' => $db->table('compra_proveedores')->find($id),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedPurchaseData($request);
        $db = DB::connection('company');
        $imagePath = $request->file('factura_imagen')
            ? $this->storeInvoiceImage($request->file('factura_imagen'))
            : null;
        $productImagePaths = [];

        try {
            $purchaseId = $db->transaction(function () use ($data, $db, $imagePath, &$productImagePaths) {
                $items = $this->preparePurchaseItems($data['items'], $productImagePaths);
                $now = now();
                $purchaseId = $db->table('compras')->insertGetId(array_merge(
                    $this->purchaseHeader($data),
                    [
                        'factura_imagen_path' => $imagePath,
                        'estado' => 'pendiente',
                        'user_id' => auth()->id(),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                ));

                $this->replacePurchaseItems($db, $purchaseId, $items, $now);

                return $purchaseId;
            });
        } catch (Throwable $exception) {
            $this->cleanupProductImages($productImagePaths);
            if ($imagePath && ! Storage::disk('local')->delete($imagePath)) {
                report(new RuntimeException('No se pudo limpiar la imagen tras fallar el registro de compra.'));
            }
            throw $exception;
        }

        return redirect()->route('admin.compras.index')
            ->with('success', 'Compra registrada. Las existencias se actualizarán al confirmar la recepción.');
    }

    public function update(Request $request, $id)
    {
        $data = $this->validatedPurchaseData($request, true);
        $db = DB::connection('company');
        $newImagePath = $request->file('factura_imagen')
            ? $this->storeInvoiceImage($request->file('factura_imagen'))
            : null;
        $productImagePaths = [];

        try {
            $oldImagePath = $db->transaction(function () use ($data, $db, $id, $newImagePath, &$productImagePaths) {
                $purchase = $db->table('compras')->where('id', $id)->lockForUpdate()->first();
                abort_if(!$purchase, 404);
                abort_if($purchase->estado !== 'pendiente', 409, 'Solo se pueden modificar compras pendientes.');

                $items = $this->preparePurchaseItems($data['items'], $productImagePaths);
                $now = now();
                $oldImagePath = $purchase->factura_imagen_path;
                $header = $this->purchaseHeader($data);
                if ($newImagePath) {
                    $header['factura_imagen_path'] = $newImagePath;
                }
                $db->table('compras')->where('id', $id)->update(array_merge(
                    $header,
                    ['updated_at' => $now]
                ));
                $this->replacePurchaseItems($db, $id, $items, $now);

                return $oldImagePath;
            });
        } catch (Throwable $exception) {
            $this->cleanupProductImages($productImagePaths);
            if ($newImagePath && ! Storage::disk('local')->delete($newImagePath)) {
                report(new RuntimeException('No se pudo limpiar la imagen tras fallar la actualización de compra.'));
            }
            throw $exception;
        }

        if ($newImagePath && $oldImagePath && ! Storage::disk('local')->delete($oldImagePath)) {
            report(new RuntimeException('No se pudo eliminar la imagen anterior de la factura de compra.'));
        }

        return redirect()->route('admin.compras.index')->with('success', 'Compra actualizada.');
    }

    public function destroy($id)
    {
        $db = DB::connection('company');

        $imagePath = $db->transaction(function () use ($db, $id) {
            $purchase = $db->table('compras')->where('id', $id)->lockForUpdate()->first();
            abort_if(!$purchase, 404);
            abort_if($purchase->estado !== 'pendiente', 409, 'Solo se pueden eliminar compras pendientes.');

            $db->table('compras')->where('id', $id)->delete();

            return $purchase->factura_imagen_path;
        });
        if ($imagePath && ! Storage::disk('local')->delete($imagePath)) {
            report(new RuntimeException('No se pudo eliminar la imagen de la compra eliminada.'));
        }

        return redirect()->route('admin.compras.index')->with('success', 'Compra eliminada.');
    }

    private function validatedPurchaseData(Request $request, bool $allowInactiveSupplier = false): array
    {
        $validatedProducts = [];
        $validator = Validator::make($request->all(), [
            'proveedor_id' => 'required|integer',
            'CDEPOS' => 'required|string|max:30',
            'fecha' => 'required|date',
            'tipo_compra' => 'required|in:nacional,internacional',
            'moneda' => 'required|string|max:10',
            'nro_factura' => 'required|string|max:80',
            'nro_control' => 'nullable|string|max:80',
            'observacion' => 'nullable|string|max:2000',
            'factura_imagen' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
            'items' => 'required|array|min:1',
            'items.*.nuevo' => 'required|boolean',
            'items.*.codigo' => 'nullable|string|max:30',
            'items.*.descripcion' => 'nullable|string|max:200',
            'items.*.cantidad' => 'required|numeric|gt:0|max:999999999',
            'items.*.unidades_caja' => 'nullable|integer|gte:1|max:999999999',
            'items.*.costo_unitario' => 'nullable|numeric|gte:0|max:999999999',
            'items.*.iva_porcentaje' => 'nullable|numeric|gte:0|max:999999',
            'items.*.producto' => 'nullable|array',
        ]);

        $validator->after(function ($validator) use ($request, &$validatedProducts) {
            $submittedItems = $request->all()['items'] ?? [];
            if (!is_array($submittedItems)) {
                return;
            }

            foreach ($submittedItems as $index => $item) {
                if (!is_array($item)) {
                    $validator->errors()->add("items.{$index}", 'El producto de la compra no es válido.');
                    continue;
                }

                if (!empty($item['nuevo'])) {
                    $productData = is_array($item['producto'] ?? null) ? $item['producto'] : [];
                    $productValidator = Validator::make($productData, [
                        'CODIGO' => 'required|string|max:30',
                        'DESCR' => 'required|string|max:200',
                        'ALTERNO' => 'nullable|string|max:30',
                        'DUNIMEDD' => 'nullable|string|max:200',
                        'CGRUPO' => 'nullable|string|max:30',
                        'IMPUEST' => 'nullable|numeric|gte:0|max:999999',
                        'BASE1' => 'nullable|numeric|gte:0|max:999999999',
                        'BASE2' => 'nullable|numeric|gte:0|max:999999999',
                        'SMIN' => 'nullable|numeric|gte:0|max:999999999',
                        'APLICDES' => 'nullable|boolean',
                        'comision' => 'nullable|numeric|gte:0|max:100',
                        'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
                    ]);

                    foreach ($productValidator->errors()->all() as $message) {
                        $validator->errors()->add("items.{$index}.producto", $message);
                    }
                    if (!$productValidator->fails()) {
                        $validatedProducts[$index] = $productValidator->validated();
                    }
                } elseif (empty($item['codigo'])) {
                    $validator->errors()->add("items.{$index}.codigo", 'Selecciona un producto válido.');
                }
            }
        });

        $data = $validator->validate();
        foreach ($validatedProducts as $index => $product) {
            $data['items'][$index]['producto'] = $product;
        }
        $data['moneda'] = strtoupper(trim($data['moneda']));
        $db = DB::connection('company');

        $supplierQuery = $db->table('compra_proveedores')->where('id', $data['proveedor_id']);
        if (!$allowInactiveSupplier) {
            $supplierQuery->where('activo', true);
        }
        if (!$supplierQuery->exists()) {
            throw ValidationException::withMessages(['proveedor_id' => 'Selecciona un proveedor activo y válido.']);
        }
        if (!$db->table('DEPOSITO')->where('CDEPOS', $data['CDEPOS'])->exists()) {
            throw ValidationException::withMessages(['CDEPOS' => 'Selecciona un depósito válido.']);
        }

        return $data;
    }

    private function preparePurchaseItems(array $items, array &$productImagePaths = []): array
    {
        $prepared = [];

        foreach ($items as $index => $item) {
            if (!empty($item['nuevo'])) {
                $product = $item['producto'];
                if ((new OrderInven())->where('CODIGO', $product['CODIGO'])->exists()) {
                    throw ValidationException::withMessages([
                        "items.{$index}.producto.CODIGO" => 'Ya existe un producto con ese código.',
                    ]);
                }

                (new OrderInven())->createNew((object) [
                    'CODIGO' => $product['CODIGO'],
                    'DESCR' => $product['DESCR'],
                ]);

                $productFields = [];
                foreach (['ALTERNO', 'DUNIMEDD', 'CGRUPO', 'IMPUEST', 'BASE1', 'BASE2', 'SMIN', 'APLICDES'] as $field) {
                    if (array_key_exists($field, $product) && $product[$field] !== '' && $product[$field] !== null) {
                        $productFields[$field] = $field === 'APLICDES' ? (int) $product[$field] : $product[$field];
                    }
                }
                if (!empty($product['foto'])) {
                    $path = Storage::disk('local')->putFile('public/products', $product['foto']);
                    if (!$path) {
                        throw new RuntimeException('No se pudo guardar la foto del producto.');
                    }
                    $productImagePaths[] = $path;
                    $productFields['FOTO'] = basename($path);
                }
                if ($productFields) {
                    (new OrderInven())->where('CODIGO', $product['CODIGO'])->update($productFields);
                }
                if (isset($product['comision']) && $product['comision'] !== '') {
                    (new InvenInformacion())->saveDetails($product['CODIGO'], (object) [
                        'observaciones' => null,
                        'stock_minimo' => null,
                        'descuento' => null,
                        'comision' => $product['comision'],
                    ]);
                }

                $codigo = $product['CODIGO'];
                $descripcion = $product['DESCR'];
            } else {
                $codigo = $item['codigo'];
                $existingProduct = (new OrderInven())->where('CODIGO', $codigo)->first(['CODIGO', 'DESCR']);
                if (!$existingProduct) {
                    throw ValidationException::withMessages([
                        "items.{$index}.codigo" => 'El producto seleccionado ya no existe.',
                    ]);
                }
                $descripcion = $existingProduct->DESCR;
            }

            $prepared[] = [
                'codigo' => $codigo,
                'descripcion' => $descripcion,
                'cantidad' => $item['cantidad'],
                'unidades_caja' => $item['unidades_caja'] ?? null,
                'costo_unitario' => $item['costo_unitario'] ?? null,
                'iva_porcentaje' => $item['iva_porcentaje'] ?? null,
            ];
        }

        return $prepared;
    }

    private function cleanupProductImages(array $paths): void
    {
        foreach ($paths as $path) {
            if (!Storage::disk('local')->delete($path)) {
                report(new RuntimeException('No se pudo limpiar la foto del producto tras fallar la compra.'));
            }
        }
    }

    private function purchaseHeader(array $data): array
    {
        return [
            'proveedor_id' => $data['proveedor_id'],
            'CDEPOS' => $data['CDEPOS'],
            'fecha' => $data['fecha'],
            'tipo_compra' => $data['tipo_compra'],
            'moneda' => $data['moneda'],
            'nro_factura' => $data['nro_factura'],
            'nro_control' => $data['nro_control'] ?? null,
            'observacion' => $data['observacion'] ?? null,
        ];
    }

    private function storeInvoiceImage(UploadedFile $file): string
    {
        $directory = 'purchases/invoices/'.(int) auth()->user()->company_id;
        $path = $file->storeAs($directory, Str::uuid().'.'.$file->extension(), 'local');

        if (! $path) {
            throw new RuntimeException('No se pudo guardar la imagen de la factura.');
        }

        return $path;
    }

    private function replacePurchaseItems($db, int $purchaseId, array $items, $now): void
    {
        $db->table('compra_detalles')->where('compra_id', $purchaseId)->delete();
        foreach ($items as $item) {
            $db->table('compra_detalles')->insert(array_merge($item, [
                'compra_id' => $purchaseId,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    public function receive($id)
    {
        $db = DB::connection('company');

        $db->transaction(function () use ($db, $id) {
            $purchase = $db->table('compras')->where('id', $id)->lockForUpdate()->first();
            abort_if(!$purchase, 404);
            abort_if($purchase->estado !== 'pendiente', 409, 'Esta compra ya fue recibida.');

            $items = $db->table('compra_detalles')->where('compra_id', $purchase->id)->orderBy('id')->get();
            abort_if($items->isEmpty(), 422, 'La compra no tiene productos.');

            foreach ($items->groupBy('codigo') as $codigo => $productItems) {
                $product = $db->table('INVEN')->where('CODIGO', $codigo)->lockForUpdate()->first(['CODIGO']);
                abort_if(!$product, 422, "El producto {$codigo} ya no existe en INVEN.");

                $cantidad = (float) $productItems->sum('cantidad');
                $unidadesCaja = $productItems->filter(function ($item) {
                    return $item->unidades_caja !== null;
                })->last();
                $ultimoCosto = $productItems->filter(function ($item) {
                    return $item->costo_unitario !== null;
                })->last();
                $invenUpdates = [];
                if ($unidadesCaja) {
                    $invenUpdates['UNIPAQ'] = $unidadesCaja->unidades_caja;
                }
                if ($ultimoCosto) {
                    $invenUpdates['ULTIMO'] = $ultimoCosto->costo_unitario;
                }
                if ($invenUpdates) {
                    $db->table('INVEN')->where('CODIGO', $codigo)->update($invenUpdates);
                }

                $artDeposUnits = $unidadesCaja ? $unidadesCaja->unidades_caja : null;
                $stock = $db->table('ARTDEPOS')
                    ->where('CODIGO', $codigo)
                    ->where('CDEPOS', $purchase->CDEPOS)
                    ->lockForUpdate()
                    ->first();

                if ($stock) {
                    $values = ['EUNIDAD' => (float) $stock->EUNIDAD + $cantidad];
                    if ($artDeposUnits !== null) {
                        $values['ECAJA'] = $artDeposUnits;
                    }
                    \App\Models\ArtDepos::tagMovimiento('COMPRA');
                    $db->table('ARTDEPOS')
                        ->where('CODIGO', $codigo)
                        ->where('CDEPOS', $purchase->CDEPOS)
                        ->update($values);
                } else {
                    $db->table('ARTDEPOS')->insert([
                        'CODIGO' => $codigo,
                        'CDEPOS' => $purchase->CDEPOS,
                        'NOMBRE' => mb_substr($productItems->first()->descripcion, 0, 30, 'UTF-8'),
                        'EUNIDAD' => $cantidad,
                        'ECAJA' => $artDeposUnits ?? 0,
                        'RESERVA' => 0,
                    ]);
                }
            }

            $db->table('compras')->where('id', $purchase->id)->update([
                'estado' => 'recibida',
                'recibido_por' => auth()->id(),
                'recibido_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('admin.compras.index')
            ->with('success', 'Recepción confirmada: existencias, último costo y unidades por caja actualizados.');
    }
}
