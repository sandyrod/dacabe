<?php

namespace App\Http\Controllers\Vendedor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MisClientesController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:100',
            'zona' => 'nullable|string|max:100',
        ]);

        $user = auth()->user();
        $email = strtolower(trim((string) $user->email));
        $vendedor = DB::connection('company')
            ->table('vendedores')
            ->whereRaw('LOWER(TRIM(COALESCE(email, ""))) = ?', [$email])
            ->first();

        abort_unless($vendedor, 403);

        $companyDb = DB::connection('company')->getDatabaseName();
        $mysqlDb = config('database.connections.mysql.database');
        $zonas = DB::connection('company')
            ->table('cliente_vendedor as cv')
            ->join('CLIENTE as c', function ($join) {
                $join->on(
                    DB::raw('TRIM(UPPER(COALESCE(CONVERT(c.RIF USING utf8mb4), ""))) COLLATE utf8mb4_unicode_ci'),
                    '=',
                    DB::raw('TRIM(UPPER(COALESCE(CONVERT(cv.rif USING utf8mb4), ""))) COLLATE utf8mb4_unicode_ci')
                );
            })
            ->whereRaw('LOWER(TRIM(COALESCE(cv.email_vendedor, ""))) = ?', [$email])
            ->whereRaw('TRIM(COALESCE(c.DESZONA, "")) <> ""')
            ->selectRaw('DISTINCT TRIM(c.DESZONA) as zona')
            ->orderBy('zona')
            ->pluck('zona');

        $pedidos = DB::connection('company')
            ->table('pedidos as p')
            ->leftJoin($mysqlDb.'.users as u', 'u.id', '=', 'p.user_id')
            ->leftJoin('pedido_detalle as pd', 'pd.pedido_id', '=', 'p.id')
            ->where(function ($query) use ($email, $vendedor) {
                $query->whereRaw('LOWER(TRIM(COALESCE(u.email, ""))) = ?', [$email]);

                if ($vendedor->codigo) {
                    $query->orWhereRaw('UPPER(TRIM(COALESCE(p.seller_code, ""))) = ?', [strtoupper(trim($vendedor->codigo))]);
                }
            })
            ->whereRaw('UPPER(COALESCE(p.estatus, "")) NOT IN ("CARGANDO", "ANULADO", "CANCELADO")')
            ->whereRaw('TRIM(COALESCE(p.rif, "")) <> ""')
            ->selectRaw('UPPER(TRIM(p.rif)) as rif_norm')
            ->selectRaw('COUNT(DISTINCT p.id) as total_pedidos')
            ->selectRaw('MAX(COALESCE(p.fecha, p.created_at)) as ultima_compra')
            ->selectRaw('COALESCE(SUM(CASE WHEN UPPER(COALESCE(p.estatus, "")) IN ("APROBADO", "PAGADO", "ENTREGADO", "FACTURADO") THEN pd.cantidad * pd.precio_dolar ELSE 0 END), 0) as ventas_usd')
            ->groupByRaw('UPPER(TRIM(p.rif))');

        $query = DB::connection('company')
            ->table('cliente_vendedor as cv')
            ->leftJoin($companyDb.'.CLIENTE as c', function ($join) {
                $join->on(
                    DB::raw('TRIM(UPPER(COALESCE(CONVERT(c.RIF USING utf8mb4), ""))) COLLATE utf8mb4_unicode_ci'),
                    '=',
                    DB::raw('TRIM(UPPER(COALESCE(CONVERT(cv.rif USING utf8mb4), ""))) COLLATE utf8mb4_unicode_ci')
                );
            })
            ->leftJoinSub($pedidos, 'pedidos_resumen', function ($join) {
                $join->on(
                    DB::raw('TRIM(UPPER(COALESCE(CONVERT(pedidos_resumen.rif_norm USING utf8mb4), ""))) COLLATE utf8mb4_unicode_ci'),
                    '=',
                    DB::raw('TRIM(UPPER(COALESCE(CONVERT(cv.rif USING utf8mb4), ""))) COLLATE utf8mb4_unicode_ci')
                );
            })
            ->whereRaw('LOWER(TRIM(COALESCE(cv.email_vendedor, ""))) = ?', [$email])
            ->selectRaw('cv.rif as rif')
            ->selectRaw('COALESCE(c.NOMBRE, "Cliente no encontrado") as nombre')
            ->selectRaw('COALESCE(c.DESZONA, "") as zona')
            ->selectRaw('COALESCE(c.TELEFONO, "") as telefono')
            ->selectRaw('COALESCE(c.EMAIL, "") as email')
            ->selectRaw('COALESCE(c.DIRECCION, "") as direccion')
            ->selectRaw('COALESCE(pedidos_resumen.total_pedidos, 0) as total_pedidos')
            ->selectRaw('pedidos_resumen.ultima_compra as ultima_compra')
            ->selectRaw('COALESCE(pedidos_resumen.ventas_usd, 0) as ventas_usd');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('c.NOMBRE', 'like', '%'.$search.'%')
                    ->orWhere('cv.rif', 'like', '%'.$search.'%')
                    ->orWhere('c.TELEFONO', 'like', '%'.$search.'%')
                    ->orWhere('c.EMAIL', 'like', '%'.$search.'%');
            });
        }

        if ($request->filled('zona')) {
            $query->whereRaw('TRIM(COALESCE(c.DESZONA, "")) = ?', [$request->input('zona')]);
        }

        $stats = DB::connection('company')
            ->query()
            ->fromSub(clone $query, 'clientes')
            ->selectRaw('COUNT(*) as total_clientes')
            ->selectRaw('SUM(CASE WHEN clientes.total_pedidos > 0 THEN 1 ELSE 0 END) as clientes_con_pedidos')
            ->selectRaw('COALESCE(SUM(clientes.total_pedidos), 0) as total_pedidos')
            ->selectRaw('COALESCE(SUM(clientes.ventas_usd), 0) as ventas_usd')
            ->first();

        $clientes = $query->orderBy('nombre')->paginate(25)->withQueryString();

        return view('vendedor.clientes.index', compact('vendedor', 'stats', 'clientes', 'zonas'));
    }
}
