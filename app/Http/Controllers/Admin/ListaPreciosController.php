<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InvenFoto;
use App\Models\OrderGrupo;
use App\Models\Vendedor;
use App\Models\VendedorDeposito;
use App\Models\VendedorZona;
use App\Models\Zona;
use App\Services\ListaPreciosPricing;
use App\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class ListaPreciosController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorizeAdministrator();

        $zonas = Zona::orderBy('nombre')->get();
        $vendedoresQuery = Vendedor::orderBy('codigo');
        if ($request->filled('zona_id')) {
            $zonaId = (int) $request->input('zona_id');
            $vendedoresQuery->where(function ($query) use ($zonaId) {
                $query->whereIn('id', VendedorZona::where('zona_id', $zonaId)->select('vendedor_id'))
                    ->orWhere('zona_id', $zonaId);
            });
        }
        $vendedores = $vendedoresQuery->get(['id', 'codigo', 'email', 'recargo']);
        $usuarios = User::whereIn('email', $vendedores->pluck('email')->all())
            ->get(['email', 'name', 'last_name'])
            ->keyBy('email');
        $vendedores->each(function ($vendedor) use ($usuarios) {
            $usuario = $usuarios->get($vendedor->email);
            $vendedor->nombre_completo = $usuario
                ? trim($usuario->name . ' ' . $usuario->last_name)
                : $vendedor->email;
        });

        $categorias = OrderGrupo::orderBy('DGRUPO')->get(['CGRUPO', 'DGRUPO']);

        return view('admin.lista_precios.index', compact('zonas', 'vendedores', 'categorias'));
    }

    public function pdf(Request $request)
    {
        $this->authorizeAdministrator();

        $validated = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'zona_id' => ['nullable', 'integer', Rule::exists('company.zonas', 'id')],
            'vendedor_id' => ['required', 'integer', Rule::exists('company.vendedores', 'id')],
            'cgrupo' => ['nullable', 'array'],
            'cgrupo.*' => ['string', 'max:30', Rule::exists('company.GRUPO', 'CGRUPO')],
            'precios' => ['required', Rule::in(['ref1', 'ref2', 'ambos'])],
            'existencia' => ['nullable', Rule::in(['todos', 'con_existencia', 'sin_existencia'])],
        ]);

        $vendedor = Vendedor::findOrFail($validated['vendedor_id']);
        if (!empty($validated['zona_id'])) {
            $perteneceAZona = VendedorZona::where('vendedor_id', $vendedor->id)
                ->where('zona_id', $validated['zona_id'])
                ->exists() || (int) $vendedor->zona_id === (int) $validated['zona_id'];
            abort_unless($perteneceAZona, 422, 'El vendedor seleccionado no pertenece a la zona indicada.');
        }

        $depositos = VendedorDeposito::where('vendedor_id', $vendedor->id)->pluck('CDEPOS');
        abort_if($depositos->isEmpty(), 422, 'El vendedor seleccionado no tiene depósitos asignados.');

        $recargo = (float) ($vendedor->recargo ?? 0);
        $pricing = app(ListaPreciosPricing::class)->getPricingContext($recargo);
        $priceExpressions = app(ListaPreciosPricing::class)->getPriceExpressions($pricing, false);
        $stockExpression = 'COALESCE(SUM(ad.EUNIDAD - COALESCE(ad.RESERVA, 0)), 0)';
        $stockFilterExpression = 'ROUND(' . $stockExpression . ', 0)';
        $filtroExistencia = $validated['existencia'] ?? 'todos';

        $productosQuery = DB::connection('company')->table('INVEN as i')
            ->join('ARTDEPOS as ad', function ($join) use ($depositos) {
                $join->on('ad.CODIGO', '=', 'i.CODIGO')->whereIn('ad.CDEPOS', $depositos->all());
            })
            ->leftJoin('GRUPO as g', 'g.CGRUPO', '=', 'i.CGRUPO')
            ->select([
                'i.CODIGO',
                'i.DESCR',
                'i.CGRUPO',
                'i.FOTO',
                'g.DGRUPO',
                DB::raw($stockExpression . ' as stock'),
                DB::raw($priceExpressions['precio_ref1'] . ' as precio_ref1'),
                DB::raw($priceExpressions['precio_ref2'] . ' as precio_ref2'),
            ])
            ->groupBy(
                'i.CODIGO',
                'i.DESCR',
                'i.CGRUPO',
                'i.FOTO',
                'i.BASE1',
                'i.BASE2',
                'i.BASE3',
                'i.BASE4',
                'i.IMPUEST',
                'g.DGRUPO'
            );

        if (!empty($validated['buscar'])) {
            $buscar = trim($validated['buscar']);
            $productosQuery->where(function ($query) use ($buscar) {
                $query->where('i.CODIGO', 'like', '%' . $buscar . '%')
                    ->orWhere('i.DESCR', 'like', '%' . $buscar . '%');
            });
        }
        if (!empty($validated['cgrupo'])) {
            $productosQuery->whereIn('i.CGRUPO', $validated['cgrupo']);
        }
        if ($filtroExistencia === 'con_existencia') {
            $productosQuery->havingRaw($stockFilterExpression . ' > 0');
        } elseif ($filtroExistencia === 'sin_existencia') {
            $productosQuery->havingRaw($stockFilterExpression . ' <= 0');
        }

        $productos = $productosQuery->orderBy('i.DESCR')->get();
        $sinFoto = $productos->filter(function ($producto) {
            return empty($producto->FOTO);
        })->pluck('CODIGO');
        if ($sinFoto->isNotEmpty()) {
            $fotos = InvenFoto::whereIn('codigo', $sinFoto)
                ->orderBy('id')
                ->get()
                ->unique('codigo')
                ->pluck('foto', 'codigo');
            $productos->each(function ($producto) use ($fotos) {
                $producto->FOTO = $producto->FOTO ?: $fotos->get($producto->CODIGO);
            });
        }

        $zonas = Zona::orderBy('nombre')->get()->keyBy('id');
        $zona = !empty($validated['zona_id']) ? $zonas->get($validated['zona_id']) : null;
        $company = auth()->user()->company;
        $tipoPrecios = $validated['precios'];
        $filtros = [
            'buscar' => $validated['buscar'] ?? null,
            'categoria' => !empty($validated['cgrupo'])
                ? OrderGrupo::whereIn('CGRUPO', $validated['cgrupo'])->pluck('DGRUPO')->implode(', ')
                : null,
            'existencia' => $filtroExistencia === 'con_existencia'
                ? 'Con existencia'
                : ($filtroExistencia === 'sin_existencia' ? 'Sin existencia' : null),
        ];

        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        try {
            return Pdf::loadView('admin.lista_precios.pdf', compact(
                'productos',
                'company',
                'vendedor',
                'zona',
                'tipoPrecios',
                'filtros'
            ))->setPaper('letter', 'portrait')
                ->download('lista-precios-' . now()->format('Y-m-d-His') . '.pdf');
        } catch (Throwable $exception) {
            Log::error('Error al generar la lista de precios administrativa.', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'No fue posible generar el PDF.',
                    'error' => $exception->getMessage(),
                ], 500);
            }

            throw $exception;
        }
    }

    private function authorizeAdministrator(): void
    {
        abort_unless(auth()->user()->canGeneratePriceLists(), 403);
    }
}
