@extends('layouts.app')

@section('titulo', 'Clientes por vendedor')
@section('titulo_header', 'Clientes por vendedor')
@section('subtitulo_header', 'Consulte las asignaciones y la actividad de cada vendedor')

@section('styles')
<style>
    .report-hero { background: linear-gradient(120deg, #172b4d, #315c9b); border-radius: 12px; color: #fff; padding: 1.5rem; }
    .report-stat { border: 0; border-radius: 12px; box-shadow: 0 4px 18px rgba(20, 45, 80, .08); }
    .report-stat .icon { font-size: 1.6rem; opacity: .8; }
    .table td { vertical-align: middle; }
</style>
@endsection

@section('content')
<div class="container-fluid">
    <div class="report-hero mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <h3 class="mb-1"><i class="fas fa-user-tie mr-2"></i>Portafolio de clientes</h3>
                <p class="mb-0 text-light">Filtre un vendedor para consultar sus clientes y actividad comercial.</p>
            </div>
            <a href="{{ route('admin.reportes.clientes.multivendedor') }}" class="btn btn-light mt-3 mt-md-0">
                <i class="fas fa-users mr-1"></i>Clientes con varios vendedores
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.reportes.clientes.por-vendedor') }}" class="form-row align-items-end">
                <div class="col-md-5 form-group mb-md-0">
                    <label for="vendedor" class="small text-muted">Vendedor</label>
                    <select id="vendedor" name="vendedor" class="form-control" required>
                        <option value="">Seleccione un vendedor</option>
                        @foreach($vendedores as $vendedor)
                            <option value="{{ $vendedor->email }}" @selected(optional($vendedorSeleccionado)->email === $vendedor->email)>
                                {{ $vendedor->codigo }} — {{ $vendedor->nombre }} ({{ $vendedor->email }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group mt-2 mt-md-0 mb-md-0">
                    <label for="search" class="small text-muted">Buscar cliente</label>
                    <input id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Nombre o RIF">
                </div>
                <div class="col-md-2 form-group mt-2 mt-md-0 mb-md-0">
                    <label for="sort" class="small text-muted">Ordenar por</label>
                    <select id="sort" name="sort" class="form-control">
                        <option value="nombre_asc" @selected(($validated['sort'] ?? 'nombre_asc') === 'nombre_asc')>Nombre (A-Z)</option>
                        <option value="nombre_desc" @selected(($validated['sort'] ?? '') === 'nombre_desc')>Nombre (Z-A)</option>
                        <option value="pedidos_desc" @selected(($validated['sort'] ?? '') === 'pedidos_desc')>Más pedidos</option>
                        <option value="ventas_desc" @selected(($validated['sort'] ?? '') === 'ventas_desc')>Más ventas</option>
                        <option value="ultima_compra_desc" @selected(($validated['sort'] ?? '') === 'ultima_compra_desc')>Última compra (reciente)</option>
                        <option value="ultima_compra_asc" @selected(($validated['sort'] ?? '') === 'ultima_compra_asc')>Última compra (antigua)</option>
                    </select>
                </div>
                <div class="col-md-2 mt-2 mt-md-0 d-flex">
                    <button class="btn btn-primary flex-fill mr-1"><i class="fas fa-search mr-1"></i>Consultar</button>
                    <button class="btn btn-outline-danger flex-fill" type="submit"
                        formaction="{{ route('admin.reportes.clientes.por-vendedor.pdf') }}" formmethod="GET"
                        formtarget="_blank" title="Exportar clientes filtrados a PDF">
                        <i class="fas fa-file-pdf"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if($stats)
        <div class="row">
            <div class="col-md-3"><div class="card report-stat"><div class="card-body d-flex justify-content-between"><div><div class="small text-muted text-uppercase">Clientes asignados</div><h3 class="mb-0">{{ number_format((int) $stats->total_clientes) }}</h3></div><i class="fas fa-users text-primary icon"></i></div></div></div>
            <div class="col-md-3"><div class="card report-stat"><div class="card-body d-flex justify-content-between"><div><div class="small text-muted text-uppercase">Con pedidos</div><h3 class="mb-0">{{ number_format((int) $stats->clientes_con_pedidos) }}</h3></div><i class="fas fa-shopping-bag text-success icon"></i></div></div></div>
            <div class="col-md-3"><div class="card report-stat"><div class="card-body d-flex justify-content-between"><div><div class="small text-muted text-uppercase">Pedidos registrados</div><h3 class="mb-0">{{ number_format((int) $stats->total_pedidos) }}</h3></div><i class="fas fa-receipt text-info icon"></i></div></div></div>
            <div class="col-md-3"><div class="card report-stat"><div class="card-body d-flex justify-content-between"><div><div class="small text-muted text-uppercase">Ventas acumuladas</div><h3 class="mb-0">${{ number_format((float) $stats->ventas_usd, 2, ',', '.') }}</h3></div><i class="fas fa-dollar-sign text-warning icon"></i></div></div></div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white"><strong>{{ $vendedorSeleccionado->codigo }} — {{ $vendedorSeleccionado->nombre }}</strong><span class="text-muted ml-2">{{ $vendedorSeleccionado->email }}</span></div>
            <div class="card-body">
                @if($clientes->isEmpty())
                    <div class="text-center text-muted py-4"><i class="fas fa-user-slash fa-2x mb-2"></i><p class="mb-0">Este vendedor no tiene clientes para los filtros seleccionados.</p></div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="thead-light"><tr><th>Cliente</th><th>RIF</th><th>Contacto</th><th>Última compra</th><th class="text-center">Pedidos</th><th class="text-right">Ventas</th></tr></thead>
                            <tbody>
                                @foreach($clientes as $cliente)
                                    <tr>
                                        <td><strong>{{ $cliente->nombre }}</strong><div class="small text-muted">{{ $cliente->direccion }}</div></td>
                                        <td><code>{{ $cliente->rif }}</code></td>
                                        <td>{{ $cliente->telefono ?: '—' }}<div class="small text-muted">{{ $cliente->email }}</div></td>
                                        <td>{{ $cliente->ultima_compra ? \Carbon\Carbon::parse($cliente->ultima_compra)->format('d/m/Y') : 'Sin compras' }}</td>
                                        <td class="text-center">{{ number_format((int) $cliente->total_pedidos) }}</td>
                                        <td class="text-right">${{ number_format((float) $cliente->ventas_usd, 2, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    {{ $clientes->links() }}
                @endif
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5"><i class="fas fa-filter fa-3x mb-3"></i><h5>Seleccione un vendedor</h5><p class="mb-0">El reporte mostrará sus clientes y sus estadísticas de pedidos.</p></div></div>
    @endif
</div>
@endsection
