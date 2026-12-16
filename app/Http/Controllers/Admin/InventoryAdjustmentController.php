<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ArtDepos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryAdjustmentController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorizeAccess($request);

        $request->validate([
            'cdepos' => 'nullable|string|max:30',
            'buscar_producto' => 'nullable|string|max:120',
            'hist_producto' => 'nullable|string|max:120',
            'hist_cdepos' => 'nullable|string|max:30',
            'hist_operacion' => 'nullable|in:establecer,aumentar,disminuir,cero,ajustar_reserva',
            'hist_concepto' => 'nullable|string|max:150',
            'hist_responsable' => 'nullable|string|max:255',
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
        ]);

        $db = DB::connection('company');
        $depositos = $db->table('DEPOSITO')->select('CDEPOS', 'DDEPOS')->orderBy('DDEPOS')->get();
        $selectedDeposito = $request->input('cdepos', optional($depositos->first())->CDEPOS);

        if ($selectedDeposito !== null && !$depositos->contains('CDEPOS', $selectedDeposito)) {
            throw ValidationException::withMessages(['cdepos' => 'Selecciona una ubicación válida.']);
        }

        $productos = collect();
        if ($selectedDeposito !== null) {
            $stockByProduct = $db->table('ARTDEPOS')
                ->where('CDEPOS', $selectedDeposito)
                ->select('CODIGO')
                ->selectRaw('SUM(COALESCE(EUNIDAD, 0)) as existencia')
                ->selectRaw('SUM(COALESCE(RESERVA, 0)) as reserva')
                ->groupBy('CODIGO');

            $productQuery = $db->table('INVEN as i')
                ->leftJoinSub($stockByProduct, 'stock', function ($join) {
                    $join->on('stock.CODIGO', '=', 'i.CODIGO');
                })
                ->select([
                    'i.CODIGO',
                    'i.DESCR',
                    DB::raw('COALESCE(stock.existencia, 0) as existencia'),
                    DB::raw('COALESCE(stock.reserva, 0) as reserva'),
                    DB::raw('COALESCE(stock.existencia, 0) - COALESCE(stock.reserva, 0) as disponible'),
                ])
                ->orderBy('i.DESCR');

            if ($request->filled('buscar_producto')) {
                $term = trim((string) $request->input('buscar_producto'));
                $productQuery->where(function ($query) use ($term) {
                    $query->where('i.CODIGO', 'like', '%' . $term . '%')
                        ->orWhere('i.DESCR', 'like', '%' . $term . '%');
                });
            }

            $productos = $productQuery->paginate(25)->withQueryString();
        }

        $movimientosQuery = $db->table('artdepos_ajustes as a')->select('a.*');

        if ($request->filled('hist_producto')) {
            $term = trim((string) $request->input('hist_producto'));
            $movimientosQuery->where(function ($query) use ($term) {
                $query->where('a.codigo', 'like', '%' . $term . '%')
                    ->orWhere('a.descripcion', 'like', '%' . $term . '%');
            });
        }

        foreach ([
            'hist_cdepos' => 'a.cdepos',
            'hist_operacion' => 'a.operacion',
        ] as $filter => $column) {
            if ($request->filled($filter)) {
                $movimientosQuery->where($column, $request->input($filter));
            }
        }

        if ($request->filled('hist_concepto')) {
            $movimientosQuery->where('a.concepto', 'like', '%' . trim((string) $request->input('hist_concepto')) . '%');
        }

        if ($request->filled('hist_responsable')) {
            $term = trim((string) $request->input('hist_responsable'));
            $movimientosQuery->where(function ($query) use ($term) {
                $query->where('a.responsable_nombre', 'like', '%' . $term . '%')
                    ->orWhere('a.responsable_email', 'like', '%' . $term . '%');
            });
        }

        if ($request->filled('fecha_inicio')) {
            $movimientosQuery->whereDate('a.created_at', '>=', $request->input('fecha_inicio'));
        }

        if ($request->filled('fecha_fin')) {
            $movimientosQuery->whereDate('a.created_at', '<=', $request->input('fecha_fin'));
        }

        $statsQuery = clone $movimientosQuery;
        $statsQuery->select([]);
        $stats = $statsQuery
            ->selectRaw('COUNT(*) as total_movimientos')
            ->selectRaw('SUM(CASE WHEN a.operacion <> "ajustar_reserva" AND a.cantidad_delta > 0 THEN 1 ELSE 0 END) as aumentos')
            ->selectRaw('SUM(CASE WHEN a.operacion <> "ajustar_reserva" AND a.cantidad_delta < 0 THEN 1 ELSE 0 END) as disminuciones')
            ->selectRaw('COALESCE(SUM(CASE WHEN a.operacion <> "ajustar_reserva" THEN a.cantidad_delta ELSE 0 END), 0) as variacion_neta')
            ->first();

        $movimientos = $movimientosQuery
            ->orderByDesc('a.created_at')
            ->orderByDesc('a.id')
            ->paginate(20, ['*'], 'hist_page')
            ->withQueryString();

        $depositosPorCodigo = $depositos->keyBy('CDEPOS');
        $movimientos->getCollection()->transform(function ($movimiento) use ($depositosPorCodigo) {
            $deposito = $depositosPorCodigo->get($movimiento->cdepos);
            $movimiento->deposito_nombre = $deposito->DDEPOS ?? null;

            return $movimiento;
        });

        return view('admin.inventario.ajustes', compact(
            'depositos',
            'selectedDeposito',
            'productos',
            'movimientos',
            'stats'
        ));
    }

    public function store(Request $request)
    {
        $this->authorizeAccess($request);

        $data = $request->validate([
            'codigo' => 'required|string|max:30',
            'cdepos' => 'required|string|max:30',
            'operacion' => 'required|in:establecer,aumentar,disminuir,cero,ajustar_reserva',
            'cantidad' => 'required_unless:operacion,cero|nullable|numeric|min:0|max:999999999.999',
            'concepto' => 'required|string|max:150',
            'observaciones' => 'nullable|string|max:2000',
        ]);

        if (in_array($data['operacion'], ['aumentar', 'disminuir'], true) && (float) $data['cantidad'] <= 0) {
            throw ValidationException::withMessages(['cantidad' => 'La cantidad debe ser mayor que cero para aumentar o disminuir.']);
        }

        $db = DB::connection('company');
        $user = $request->user();
        $result = $db->transaction(function () use ($db, $data, $user) {
            $producto = $db->table('INVEN')
                ->where('CODIGO', $data['codigo'])
                ->lockForUpdate()
                ->first(['CODIGO', 'DESCR']);

            if (!$producto) {
                throw ValidationException::withMessages(['codigo' => 'El producto seleccionado ya no existe.']);
            }

            if (!$db->table('DEPOSITO')->where('CDEPOS', $data['cdepos'])->exists()) {
                throw ValidationException::withMessages(['cdepos' => 'La ubicación seleccionada ya no existe.']);
            }

            $stock = $db->table('ARTDEPOS')
                ->where('CODIGO', $data['codigo'])
                ->where('CDEPOS', $data['cdepos'])
                ->lockForUpdate()
                ->first();

            $anterior = round((float) ($stock->EUNIDAD ?? 0), 3);
            $reservaAnterior = round((float) ($stock->RESERVA ?? 0), 3);
            $cantidad = (float) ($data['cantidad'] ?? 0);
            $reservaNueva = $reservaAnterior;

            switch ($data['operacion']) {
                case 'aumentar':
                    $nuevo = $anterior + $cantidad;
                    break;
                case 'disminuir':
                    $nuevo = $anterior - $cantidad;
                    if ($nuevo < 0) {
                        throw ValidationException::withMessages(['cantidad' => 'La disminución no puede dejar existencias negativas.']);
                    }
                    break;
                case 'cero':
                    $nuevo = 0;
                    break;
                case 'ajustar_reserva':
                    if ($cantidad > $anterior) {
                        throw ValidationException::withMessages([
                            'cantidad' => 'La reserva no puede superar la existencia física.',
                        ]);
                    }
                    $nuevo = $anterior;
                    $reservaNueva = round($cantidad, 3);
                    break;
                default:
                    $nuevo = $cantidad;
                    break;
            }

            $nuevo = round($nuevo, 3);
            if ($data['operacion'] !== 'ajustar_reserva' && $nuevo < $reservaAnterior) {
                throw ValidationException::withMessages([
                    'cantidad' => 'La existencia no puede quedar por debajo de la cantidad reservada. Ajusta primero la reserva.',
                ]);
            }

            $delta = $data['operacion'] === 'ajustar_reserva'
                ? round($reservaNueva - $reservaAnterior, 3)
                : round($nuevo - $anterior, 3);

            if ($delta == 0.0) {
                return false;
            }

            if ($stock) {
                $isReserva = $data['operacion'] === 'ajustar_reserva';
                ArtDepos::tagMovimiento($isReserva ? 'AJUSTE_RESERVA_ADMIN' : 'AJUSTE_ADMIN');
                $stockQuery = $db->table('ARTDEPOS');
                if ($stock->CODDEPOS !== null) {
                    $stockQuery->where('CODDEPOS', $stock->CODDEPOS);
                } else {
                    $stockQuery->where('CODIGO', $data['codigo'])
                        ->where('CDEPOS', $data['cdepos']);
                }
                $stockQuery->update([
                    $isReserva ? 'RESERVA' : 'EUNIDAD' => $isReserva ? $reservaNueva : $nuevo,
                ]);
            } else {
                ArtDepos::tagMovimiento('AJUSTE_ADMIN');
                $db->table('ARTDEPOS')->insert([
                    'CODIGO' => $producto->CODIGO,
                    'CDEPOS' => $data['cdepos'],
                    'NOMBRE' => $producto->DESCR,
                    'EUNIDAD' => $nuevo,
                    'ECAJA' => 0,
                    'RESERVA' => 0,
                ]);
            }

            $now = now();
            $db->table('artdepos_ajustes')->insert([
                'codigo' => $producto->CODIGO,
                'descripcion' => $producto->DESCR,
                'cdepos' => $data['cdepos'],
                'operacion' => $data['operacion'],
                'concepto' => trim($data['concepto']),
                'cantidad_delta' => $delta,
                'existencia_anterior' => $anterior,
                'existencia_nueva' => $nuevo,
                'reserva_anterior' => $reservaAnterior,
                'reserva_nueva' => $reservaNueva,
                'responsable_id' => $user->id,
                'responsable_nombre' => mb_substr(trim($user->name . ' ' . ($user->last_name ?? '')), 0, 255),
                'responsable_email' => $user->email,
                'observaciones' => $data['observaciones'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return true;
        });

        return redirect()->route('admin.inventario.ajustes.index', [
            'cdepos' => $data['cdepos'],
            'buscar_producto' => $request->input('buscar_producto'),
            'page' => $request->input('page', 1),
        ])->with(
            $result ? 'success' : 'info',
            $result
                ? 'Ajuste de inventario y movimiento registrado correctamente.'
                : 'La existencia o reserva ya tenía ese valor; no se generó un movimiento.'
        );
    }

    private function authorizeAccess(Request $request): void
    {
        abort_unless($request->user()->canManageInventoryAdjustments(), 403);
    }
}
