<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReporteClientesVendedorController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function multivendedor(Request $request)
    {
        $this->authorizeAdministrator();
        $request->validate(['search' => 'nullable|string|max:100']);

        $companyDb = DB::connection('company')->getDatabaseName();
        $mysqlDb = config('database.connections.mysql.database');
        $asociaciones = DB::connection('company')
            ->table('cliente_vendedor as cv')
            ->leftJoin('vendedores as v', function ($join) {
                $join->whereRaw('LOWER(TRIM(COALESCE(v.email, ""))) = LOWER(TRIM(COALESCE(cv.email_vendedor, "")))');
            })
            ->leftJoin($mysqlDb . '.users as u', function ($join) {
                $join->whereRaw('LOWER(TRIM(COALESCE(u.email, ""))) = LOWER(TRIM(COALESCE(cv.email_vendedor, "")))');
            })
            ->whereRaw('TRIM(COALESCE(cv.rif, "")) <> ""')
            ->whereRaw('TRIM(COALESCE(cv.email_vendedor, "")) <> ""')
            ->selectRaw('UPPER(TRIM(cv.rif)) as rif_norm')
            ->selectRaw('MIN(TRIM(cv.rif)) as rif')
            ->selectRaw('COUNT(DISTINCT LOWER(TRIM(cv.email_vendedor))) as vendedores_count')
            ->selectRaw('GROUP_CONCAT(DISTINCT CONCAT(COALESCE(NULLIF(TRIM(CONCAT_WS(" ", u.name, u.last_name)), ""), v.codigo, cv.email_vendedor), " (", COALESCE(v.codigo, ""), ")") ORDER BY v.codigo SEPARATOR ", ") as vendedores')
            ->groupByRaw('UPPER(TRIM(cv.rif))')
            ->havingRaw('COUNT(DISTINCT LOWER(TRIM(cv.email_vendedor))) > 1');

        $query = DB::connection('company')
            ->table($companyDb . '.CLIENTE as c')
            ->joinSub($asociaciones, 'asociaciones', function ($join) {
                $join->on(
                    DB::raw('TRIM(UPPER(COALESCE(CONVERT(c.RIF USING utf8mb4), ""))) COLLATE utf8mb4_unicode_ci'),
                    '=',
                    DB::raw('TRIM(UPPER(COALESCE(CONVERT(asociaciones.rif_norm USING utf8mb4), ""))) COLLATE utf8mb4_unicode_ci')
                );
            })
            ->select('c.RIF as rif', 'c.NOMBRE as nombre', 'c.TELEFONO as telefono', 'c.EMAIL as email', 'c.DIRECCION as direccion')
            ->addSelect('asociaciones.vendedores_count', 'asociaciones.vendedores')
            ->orderBy('c.NOMBRE');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('c.NOMBRE', 'like', '%' . $search . '%')
                    ->orWhere('c.RIF', 'like', '%' . $search . '%');
            });
        }

        $stats = DB::connection('company')
            ->query()
            ->fromSub(clone $query, 'clientes')
            ->selectRaw('COUNT(*) as total_clientes')
            ->selectRaw('COALESCE(SUM(clientes.vendedores_count), 0) as total_asignaciones')
            ->selectRaw('COALESCE(MAX(clientes.vendedores_count), 0) as max_vendedores')
            ->first();

        $clientes = $query->paginate(25)->withQueryString();

        return view('admin.reportes.clientes_multivendedor', compact('clientes', 'stats'));
    }

    public function porVendedor(Request $request)
    {
        $this->authorizeAdministrator();
        $validated = $request->validate([
            'vendedor' => 'nullable|email|max:100',
            'search' => 'nullable|string|max:100',
            'sort' => 'nullable|in:nombre_asc,nombre_desc,pedidos_desc,ventas_desc,ultima_compra_desc,ultima_compra_asc',
        ]);

        $vendedores = $this->getVendedores();

        $vendedorSeleccionado = null;
        $clientes = null;
        $stats = null;

        if (!empty($validated['vendedor'])) {
            $vendedorSeleccionado = $vendedores->first(function ($vendedor) use ($validated) {
                return strtolower(trim($vendedor->email)) === strtolower(trim($validated['vendedor']));
            });

            if ($vendedorSeleccionado) {
                $query = $this->clientesPorVendedor($vendedorSeleccionado->email, $vendedorSeleccionado->codigo);
                $this->aplicarFiltrosClientes($query, $validated);

                $stats = DB::connection('company')
                    ->query()
                    ->fromSub(clone $query, 'clientes')
                    ->selectRaw('COUNT(*) as total_clientes')
                    ->selectRaw('SUM(CASE WHEN clientes.total_pedidos > 0 THEN 1 ELSE 0 END) as clientes_con_pedidos')
                    ->selectRaw('COALESCE(SUM(clientes.total_pedidos), 0) as total_pedidos')
                    ->selectRaw('COALESCE(SUM(clientes.ventas_usd), 0) as ventas_usd')
                    ->first();

                $this->ordenarClientes($query, $validated['sort'] ?? 'nombre_asc');
                $clientes = $query->orderBy('c.RIF')->paginate(25)->withQueryString();
            }
        }

        return view('admin.reportes.clientes_por_vendedor', compact(
            'vendedores',
            'vendedorSeleccionado',
            'clientes',
            'stats',
            'validated'
        ));
    }

    public function exportPdf(Request $request)
    {
        $this->authorizeAdministrator();
        $validated = $request->validate([
            'vendedor' => 'required|email|max:100',
            'search' => 'nullable|string|max:100',
            'sort' => 'nullable|in:nombre_asc,nombre_desc,pedidos_desc,ventas_desc,ultima_compra_desc,ultima_compra_asc',
        ]);

        $vendedores = $this->getVendedores();

        $vendedorSeleccionado = $vendedores->first(function ($vendedor) use ($validated) {
            return strtolower(trim($vendedor->email)) === strtolower(trim($validated['vendedor']));
        });
        abort_if(!$vendedorSeleccionado, 404, 'No se encontró el vendedor seleccionado.');

        $query = $this->clientesPorVendedor($vendedorSeleccionado->email, $vendedorSeleccionado->codigo);
        $this->aplicarFiltrosClientes($query, $validated);
        $this->ordenarClientes($query, $validated['sort'] ?? 'nombre_asc');
        $clientes = $query->orderBy('c.RIF')->get();

        return Pdf::loadView('admin.reportes.clientes_por_vendedor_pdf', [
            'vendedor' => $vendedorSeleccionado,
            'clientes' => $clientes,
            'search' => trim((string) ($validated['search'] ?? '')),
            'sortLabel' => $this->sortLabel($validated['sort'] ?? 'nombre_asc'),
        ])->setPaper('letter', 'landscape')
            ->download('clientes-vendedor-' . now()->format('Ymd-His') . '.pdf');
    }

    private function aplicarFiltrosClientes($query, array $filters): void
    {
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('c.NOMBRE', 'like', '%' . $search . '%')
                    ->orWhere('c.RIF', 'like', '%' . $search . '%');
            });
        }
    }

    private function ordenarClientes($query, string $sort): void
    {
        switch ($sort) {
            case 'nombre_desc':
                $query->orderBy('c.NOMBRE', 'desc');
                break;
            case 'pedidos_desc':
                $query->orderBy('total_pedidos', 'desc')->orderBy('c.NOMBRE');
                break;
            case 'ventas_desc':
                $query->orderBy('ventas_usd', 'desc')->orderBy('c.NOMBRE');
                break;
            case 'ultima_compra_desc':
                $query->orderBy('ultima_compra', 'desc')->orderBy('c.NOMBRE');
                break;
            case 'ultima_compra_asc':
                $query->orderBy('ultima_compra')->orderBy('c.NOMBRE');
                break;
            default:
                $query->orderBy('c.NOMBRE');
        }
    }

    private function sortLabel(string $sort): string
    {
        return [
            'nombre_asc' => 'Nombre (A-Z)',
            'nombre_desc' => 'Nombre (Z-A)',
            'pedidos_desc' => 'Más pedidos',
            'ventas_desc' => 'Más ventas',
            'ultima_compra_desc' => 'Última compra (reciente)',
            'ultima_compra_asc' => 'Última compra (antigua)',
        ][$sort] ?? 'Nombre (A-Z)';
    }

    private function getVendedores()
    {
        $mysqlDb = config('database.connections.mysql.database');

        return DB::connection('company')
            ->table('vendedores as v')
            ->leftJoin($mysqlDb . '.users as u', function ($join) {
                $join->whereRaw('LOWER(TRIM(COALESCE(u.email, ""))) = LOWER(TRIM(COALESCE(v.email, "")))');
            })
            ->select('v.email', 'v.codigo')
            ->selectRaw('COALESCE(NULLIF(TRIM(CONCAT_WS(" ", u.name, u.last_name)), ""), v.email) as nombre')
            ->orderBy('v.codigo')
            ->get();
    }

    private function clientesPorVendedor(string $email, ?string $codigo)
    {
        $companyDb = DB::connection('company')->getDatabaseName();
        $mysqlDb = config('database.connections.mysql.database');
        $pedidos = DB::connection('company')
            ->table('pedidos as p')
            ->leftJoin($mysqlDb . '.users as u', 'u.id', '=', 'p.user_id')
            ->leftJoin('pedido_detalle as pd', 'pd.pedido_id', '=', 'p.id')
            ->where(function ($query) use ($email, $codigo) {
                $query->whereRaw('LOWER(TRIM(COALESCE(u.email, ""))) = ?', [strtolower(trim($email))]);

                if ($codigo) {
                    $query->orWhereRaw('UPPER(TRIM(COALESCE(p.seller_code, ""))) = ?', [strtoupper(trim($codigo))]);
                }
            })
            ->whereRaw('UPPER(COALESCE(p.estatus, "")) NOT IN ("CARGANDO", "ANULADO", "CANCELADO")')
            ->whereRaw('TRIM(COALESCE(p.rif, "")) <> ""')
            ->selectRaw('UPPER(TRIM(p.rif)) as rif_norm')
            ->selectRaw('COUNT(DISTINCT p.id) as total_pedidos')
            ->selectRaw('MAX(COALESCE(p.fecha, p.created_at)) as ultima_compra')
            ->selectRaw('COALESCE(SUM(CASE WHEN UPPER(COALESCE(p.estatus, "")) IN ("APROBADO", "PAGADO", "ENTREGADO", "FACTURADO") THEN pd.cantidad * pd.precio_dolar ELSE 0 END), 0) as ventas_usd')
            ->groupByRaw('UPPER(TRIM(p.rif))');

        return DB::connection('company')
            ->table('cliente_vendedor as cv')
            ->leftJoin($companyDb . '.CLIENTE as c', function ($join) {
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
            ->whereRaw('LOWER(TRIM(COALESCE(cv.email_vendedor, ""))) = ?', [strtolower(trim($email))])
            ->selectRaw('cv.rif as rif')
            ->selectRaw('COALESCE(c.NOMBRE, "Cliente no encontrado") as nombre')
            ->selectRaw('COALESCE(c.TELEFONO, "") as telefono')
            ->selectRaw('COALESCE(c.EMAIL, "") as email')
            ->selectRaw('COALESCE(c.DIRECCION, "") as direccion')
            ->selectRaw('COALESCE(pedidos_resumen.total_pedidos, 0) as total_pedidos')
            ->selectRaw('pedidos_resumen.ultima_compra as ultima_compra')
            ->selectRaw('COALESCE(pedidos_resumen.ventas_usd, 0) as ventas_usd');
    }

    private function authorizeAdministrator(): void
    {
        abort_unless(
            auth()->user()->isAdministrator()
                || auth()->user()->isAdministrativerUser()
                || auth()->user()->hasRole('admin_pedidos'),
            403
        );
    }
}
