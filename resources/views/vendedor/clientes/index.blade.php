@extends('layouts.app')

@section('titulo', 'Mis clientes')
@section('titulo_header', 'Mis clientes')
@section('subtitulo_header', 'Tu cartera de clientes y su actividad comercial')

@section('styles')
<style>
    .seller-hero { background: linear-gradient(120deg, #123b55, #168a9a); border-radius: 14px; color: #fff; padding: 1.75rem; }
    .seller-stat { border: 0; border-radius: 14px; box-shadow: 0 5px 20px rgba(16, 55, 75, .09); }
    .seller-stat .icon { font-size: 1.7rem; opacity: .8; }
    .client-card { border: 0; border-radius: 12px; box-shadow: 0 3px 14px rgba(25, 45, 65, .07); }
    .client-card .contact { color: #64748b; font-size: .9rem; }
    .table td { vertical-align: middle; }
</style>
@endsection

@section('content')
<div class="container-fluid">
    <div class="seller-hero mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <span class="text-uppercase small">Cartera de clientes</span>
                <h2 class="mb-1">{{ trim((string) $vendedor->codigo) ?: 'Mi cartera' }}</h2>
                <p class="mb-0 text-light">Consulta tus clientes asignados, su contacto y el historial de compras.</p>
            </div>
            <i class="fas fa-address-book fa-3x mt-3 mt-md-0"></i>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-3 col-sm-6"><div class="card seller-stat"><div class="card-body d-flex justify-content-between align-items-center"><div><div class="small text-muted text-uppercase">Clientes asignados</div><h3 class="mb-0">{{ number_format((int) $stats->total_clientes) }}</h3></div><i class="fas fa-users text-primary icon"></i></div></div></div>
        <div class="col-xl-3 col-sm-6"><div class="card seller-stat"><div class="card-body d-flex justify-content-between align-items-center"><div><div class="small text-muted text-uppercase">Clientes con compras</div><h3 class="mb-0">{{ number_format((int) $stats->clientes_con_pedidos) }}</h3></div><i class="fas fa-user-check text-success icon"></i></div></div></div>
        <div class="col-xl-3 col-sm-6"><div class="card seller-stat"><div class="card-body d-flex justify-content-between align-items-center"><div><div class="small text-muted text-uppercase">Pedidos registrados</div><h3 class="mb-0">{{ number_format((int) $stats->total_pedidos) }}</h3></div><i class="fas fa-shopping-bag text-info icon"></i></div></div></div>
        <div class="col-xl-3 col-sm-6"><div class="card seller-stat"><div class="card-body d-flex justify-content-between align-items-center"><div><div class="small text-muted text-uppercase">Ventas acumuladas</div><h3 class="mb-0">${{ number_format((float) $stats->ventas_usd, 2, ',', '.') }}</h3></div><i class="fas fa-chart-line text-warning icon"></i></div></div></div>
    </div>

    <div class="card client-card">
        <div class="card-header bg-white">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <div><h5 class="mb-0">Clientes asociados</h5><small class="text-muted">Información de contacto y compras válidas</small></div>
                <form method="GET" action="{{ route('vendedor.clientes.index') }}" class="form-inline mt-2 mt-md-0">
                    <select name="zona" class="form-control mr-2 mb-2 mb-sm-0" aria-label="Filtrar por zona">
                        <option value="">Todas las zonas</option>
                        @foreach($zonas as $zona)
                            <option value="{{ $zona }}" @selected(request('zona') === $zona)>{{ $zona }}</option>
                        @endforeach
                    </select>
                    <div class="input-group">
                        <input name="search" value="{{ request('search') }}" class="form-control" placeholder="Buscar nombre, RIF o contacto">
                        <div class="input-group-append"><button class="btn btn-primary" aria-label="Buscar"><i class="fas fa-search"></i></button></div>
                    </div>
                </form>
            </div>
        </div>
        <div class="card-body">
            @if($clientes->isEmpty())
                <div class="text-center text-muted py-5">
                    <i class="fas fa-address-book fa-3x mb-3"></i>
                    <h5>No hay clientes asociados</h5>
                    <p class="mb-0">Cuando se asignen clientes a tu usuario, aparecerán aquí.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-light"><tr><th>Cliente</th><th>Zona</th><th>RIF</th><th>Contacto</th><th>Última compra</th><th class="text-center">Pedidos</th><th class="text-right">Ventas acumuladas</th></tr></thead>
                        <tbody>
                            @foreach($clientes as $cliente)
                                <tr>
                                    <td><strong>{{ $cliente->nombre }}</strong><div class="contact">{{ $cliente->direccion ?: 'Sin dirección registrada' }}</div></td>
                                    <td>{{ $cliente->zona ?: 'Sin zona' }}</td>
                                    <td><code>{{ $cliente->rif }}</code></td>
                                    <td>{{ $cliente->telefono ?: '—' }}<div class="contact">{{ $cliente->email }}</div></td>
                                    <td>
                                        @if($cliente->ultima_compra)
                                            <span class="badge badge-light">{{ \Carbon\Carbon::parse($cliente->ultima_compra)->format('d/m/Y') }}</span>
                                        @else
                                            <span class="badge badge-secondary">Sin compras</span>
                                        @endif
                                    </td>
                                    <td class="text-center"><span class="badge {{ $cliente->total_pedidos > 0 ? 'badge-success' : 'badge-light' }}">{{ number_format((int) $cliente->total_pedidos) }}</span></td>
                                    <td class="text-right font-weight-bold">${{ number_format((float) $cliente->ventas_usd, 2, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $clientes->links() }}
            @endif
        </div>
    </div>
</div>
@endsection
