<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Pedido;
use App\Models\PedidoDetalle;
use App\User;

class ProductMovementController extends Controller
{
    public function index(Request $request)
    {
        $stockByProduct = DB::connection('company')
            ->table('ARTDEPOS')
            ->select('CODIGO')
            ->selectRaw('SUM(COALESCE(EUNIDAD, 0)) as stock_actual')
            ->selectRaw('SUM(COALESCE(RESERVA, 0)) as stock_reservado')
            ->groupBy('CODIGO');

        $query = PedidoDetalle::select(
            'pedido_detalle.*',
            'pedidos.fecha as fecha_pedido',
            'pedidos.descripcion as cliente',
            'pedidos.seller_code',
            'pedidos.estatus as pedido_estatus',
            'stock.stock_actual',
            'stock.stock_reservado',
            DB::raw('COALESCE(stock.stock_actual, 0) - COALESCE(stock.stock_reservado, 0) as stock_disponible')
        )
            ->join('pedidos', 'pedidos.id', '=', 'pedido_detalle.pedido_id');
        $query->leftJoinSub($stockByProduct, 'stock', function ($join) {
            $join->on(
                DB::raw('CONVERT(stock.CODIGO USING utf8mb4) COLLATE utf8mb4_unicode_ci'),
                '=',
                DB::raw('CONVERT(pedido_detalle.codigo_inven USING utf8mb4) COLLATE utf8mb4_unicode_ci')
            );
        });

        // Filtros
        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('pedido_detalle.codigo_inven', 'like', "%{$searchTerm}%")
                    ->orWhere('pedido_detalle.inven_descr', 'like', "%{$searchTerm}%")
                    ->orWhere('pedidos.descripcion', 'like', "%{$searchTerm}%")
                    ->orWhere('pedidos.id', 'like', "%{$searchTerm}%");
            });
        }

        if ($request->filled('vendedor')) {
            $query->where('pedidos.seller_code', $request->vendedor);
        }

        if ($request->filled('fecha_inicio')) {
            $query->whereDate('pedidos.fecha', '>=', $request->fecha_inicio);
        }

        if ($request->filled('fecha_fin')) {
            $query->whereDate('pedidos.fecha', '<=', $request->fecha_fin);
        }

        $sortField = $request->get('sort', 'pedidos.fecha');
        $sortDirection = $request->get('direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        // Estadísticas (basadas en el query filtrado pero sin paginar)
        $statsQuery = clone $query;
        $totalProductos = $statsQuery->sum('pedido_detalle.cantidad');
        $totalMonto = $statsQuery->sum(DB::raw('pedido_detalle.cantidad * pedido_detalle.precio_dolar'));
        $totalPedidos = $statsQuery->distinct('pedido_detalle.pedido_id')->count('pedido_detalle.pedido_id');

        $movimientos = $query->paginate(20)->withQueryString();

        // Vendedores para el filtro
        $vendedores = DB::connection('company')
            ->table('vendedores as v')
            ->join(DB::raw(config('database.connections.mysql.database') . '.users as u'), function ($join) {
                $join->whereRaw('CONVERT(v.email USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(u.email USING utf8mb4) COLLATE utf8mb4_unicode_ci');
            })
            ->select('v.codigo', DB::raw("CONCAT(v.codigo, ' - ', u.name) as nombre_completo"))
            ->orderBy('v.codigo')
            ->get();

        return view('admin.productos.movimiento', compact(
            'movimientos',
            'vendedores',
            'totalProductos',
            'totalMonto',
            'totalPedidos'
        ));
    }
}
