@extends('layouts.app')

@section('titulo', 'Clientes con varios vendedores')
@section('titulo_header', 'Clientes asociados a varios vendedores')
@section('subtitulo_header', 'Identifique clientes con más de una asignación comercial')

@section('styles')
<style>
    .report-hero { background: linear-gradient(120deg, #172b4d, #315c9b); border-radius: 12px; color: #fff; padding: 1.5rem; }
    .report-stat { border: 0; border-radius: 12px; box-shadow: 0 4px 18px rgba(20, 45, 80, .08); }
    .report-stat .icon { font-size: 1.6rem; opacity: .8; }
    .seller-list { min-width: 240px; white-space: normal; }
    .table td { vertical-align: middle; }
</style>
@endsection

@section('content')
<div class="container-fluid">
    <div class="report-hero mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <h3 class="mb-1"><i class="fas fa-user-friends mr-2"></i>Asignaciones compartidas</h3>
                <p class="mb-0 text-light">Clientes vinculados a dos o más vendedores.</p>
            </div>
            <a href="{{ route('admin.reportes.clientes.por-vendedor') }}" class="btn btn-light mt-3 mt-md-0">
                <i class="fas fa-filter mr-1"></i>Ver clientes por vendedor
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="card report-stat">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div><div class="text-muted text-uppercase small">Clientes compartidos</div><h3 class="mb-0">{{ number_format((int) $stats->total_clientes) }}</h3></div>
                    <i class="fas fa-users text-primary icon"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card report-stat">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div><div class="text-muted text-uppercase small">Asignaciones registradas</div><h3 class="mb-0">{{ number_format((int) $stats->total_asignaciones) }}</h3></div>
                    <i class="fas fa-link text-info icon"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card report-stat">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div><div class="text-muted text-uppercase small">Máximo de vendedores</div><h3 class="mb-0">{{ number_format((int) $stats->max_vendedores) }}</h3></div>
                    <i class="fas fa-chart-line text-warning icon"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white">
            <form method="GET" action="{{ route('admin.reportes.clientes.multivendedor') }}" class="form-row align-items-end">
                <div class="col-md-9 form-group mb-md-0">
                    <label for="search" class="small text-muted">Buscar por nombre o RIF</label>
                    <input id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Nombre del cliente o RIF">
                </div>
                <div class="col-md-3 mt-2 mt-md-0">
                    <button class="btn btn-primary btn-block"><i class="fas fa-search mr-1"></i>Buscar</button>
                </div>
            </form>
        </div>
        <div class="card-body">
            @if($clientes->isEmpty())
                <div class="text-center text-muted py-5">
                    <i class="fas fa-user-check fa-3x mb-3"></i>
                    <h5>No se encontraron clientes con varios vendedores</h5>
                    <p class="mb-0">Pruebe otra búsqueda o revise las asociaciones existentes.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-light">
                            <tr><th>Cliente</th><th>RIF</th><th>Contacto</th><th>Vendedores asociados</th><th class="text-center">Cantidad</th></tr>
                        </thead>
                        <tbody>
                            @foreach($clientes as $cliente)
                                <tr>
                                    <td><strong>{{ $cliente->nombre }}</strong><div class="small text-muted">{{ $cliente->direccion }}</div></td>
                                    <td><code>{{ $cliente->rif }}</code></td>
                                    <td>{{ $cliente->telefono ?: '—' }}<div class="small text-muted">{{ $cliente->email }}</div></td>
                                    <td class="seller-list">{{ $cliente->vendedores }}</td>
                                    <td class="text-center"><span class="badge badge-warning">{{ $cliente->vendedores_count }}</span></td>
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
