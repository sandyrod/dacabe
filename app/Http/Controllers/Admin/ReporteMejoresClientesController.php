<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReporteMejoresClientesController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->canViewTopClientsReport(), 403);

        $filtros = $request->validate([
            'fecha_desde' => 'nullable|date',
            'fecha_hasta' => 'nullable|date',
            'orden' => 'nullable|in:pedidos,usd',
        ]);
        $orden = $filtros['orden'] ?? 'usd';

        if (!empty($filtros['fecha_desde']) && !empty($filtros['fecha_hasta'])
            && $filtros['fecha_desde'] > $filtros['fecha_hasta']) {
            return back()
                ->withErrors(['fecha_hasta' => 'La fecha hasta debe ser igual o posterior a la fecha desde.'])
                ->withInput();
        }

        $companyDb = DB::connection('company')->getDatabaseName();
        $mysqlDb = config('database.connections.mysql.database');

        $ventasPorCliente = DB::connection('company')
            ->table('pedidos as p')
            ->leftJoin($mysqlDb . '.users as pu', 'pu.id', '=', 'p.user_id')
            ->join('vendedores as v', function ($join) {
                $join->whereRaw('TRIM(COALESCE(v.codigo, "")) <> ""')
                    ->whereRaw('TRIM(COALESCE(p.seller_code, "")) <> ""')
                    ->whereRaw('UPPER(TRIM(v.codigo)) = UPPER(TRIM(p.seller_code))')
                    ->orWhere(function ($query) {
                        $query->whereRaw('TRIM(COALESCE(v.email, "")) <> ""')
                            ->whereRaw('TRIM(COALESCE(pu.email, "")) <> ""')
                            ->whereRaw('LOWER(TRIM(v.email)) = LOWER(TRIM(pu.email))');
                    });
            })
            ->leftJoin('pedido_detalle as pd', 'pd.pedido_id', '=', 'p.id')
            ->whereIn(DB::raw('UPPER(COALESCE(p.estatus, ""))'), ['APROBADO', 'PAGADO', 'ENTREGADO', 'FACTURADO'])
            ->whereRaw('TRIM(COALESCE(p.rif, "")) <> ""')
            ->when(!empty($filtros['fecha_desde']), function ($query) use ($filtros) {
                $query->whereDate(DB::raw('COALESCE(p.fecha, p.created_at)'), '>=', $filtros['fecha_desde']);
            })
            ->when(!empty($filtros['fecha_hasta']), function ($query) use ($filtros) {
                $query->whereDate(DB::raw('COALESCE(p.fecha, p.created_at)'), '<=', $filtros['fecha_hasta']);
            })
            ->selectRaw('v.id as vendedor_id')
            ->selectRaw('v.codigo as vendedor_codigo')
            ->selectRaw('v.email as vendedor_email')
            ->selectRaw('COALESCE(NULLIF(TRIM(CONCAT_WS(" ", vu.name, vu.last_name)), ""), v.codigo, v.email) as vendedor_nombre')
            ->selectRaw('UPPER(TRIM(p.rif)) as rif_norm')
            ->selectRaw('MIN(p.rif) as rif')
            ->selectRaw('COUNT(DISTINCT p.id) as total_pedidos')
            ->selectRaw('MAX(COALESCE(p.fecha, p.created_at)) as ultima_compra')
            ->selectRaw('COALESCE(SUM(pd.cantidad * pd.precio_dolar), 0) as ventas_usd')
            ->leftJoin($mysqlDb . '.users as vu', function ($join) {
                $join->whereRaw('LOWER(TRIM(COALESCE(vu.email, ""))) = LOWER(TRIM(COALESCE(v.email, "")))');
            })
            ->groupBy('v.id', 'v.codigo', 'v.email')
            ->groupBy('vu.name', 'vu.last_name')
            ->groupByRaw('UPPER(TRIM(p.rif))')
            ->when($orden === 'usd', function ($query) {
                $query->havingRaw('COALESCE(SUM(pd.cantidad * pd.precio_dolar), 0) > 0');
            })
            ->orderBy('v.codigo')
            ->when($orden === 'pedidos', function ($query) {
                $query->orderByDesc('total_pedidos')->orderByDesc('ventas_usd');
            }, function ($query) {
                $query->orderByDesc('ventas_usd')->orderByDesc('total_pedidos');
            })
            ->orderBy('rif')
            ->get();

        $clientesPorVendedor = $ventasPorCliente
            ->groupBy('vendedor_id')
            ->map(function ($clientes) {
                return $clientes->take(10);
            });

        $identificadores = $clientesPorVendedor->flatten(1)->pluck('rif_norm')->unique()->values();
        $clientesInfo = $identificadores->isEmpty()
            ? collect()
            : DB::connection('company')
                ->table($companyDb . '.CLIENTE as c')
                ->whereIn(DB::raw('UPPER(TRIM(c.RIF))'), $identificadores)
                ->selectRaw('UPPER(TRIM(c.RIF)) as rif_norm')
                ->addSelect('c.NOMBRE as nombre', 'c.TELEFONO as telefono', 'c.EMAIL as email')
                ->get()
                ->keyBy('rif_norm');

        $clientesPorVendedor = $clientesPorVendedor
            ->map(function ($clientes) use ($clientesInfo) {
                return $clientes->values()->map(function ($cliente, $index) use ($clientesInfo) {
                    $info = $clientesInfo->get($cliente->rif_norm);
                    $cliente->nombre = $info->nombre ?? 'Cliente no encontrado';
                    $cliente->telefono = $info->telefono ?? '';
                    $cliente->email = $info->email ?? '';
                    $cliente->posicion = $index + 1;

                    return $cliente;
                });
            })
            ->values();

        return view('admin.reportes.mejores_clientes_vendedor', compact('clientesPorVendedor', 'filtros'));
    }
}
