@extends('layouts.app')

@section('titulo', 'Gestión de Compras')
@section('titulo_header', 'Gestión de Compras')
@section('subtitulo_header', 'Consulta, filtra y administra las compras registradas')

@section('styles')
    <style>
        .purchase-card { border: 0; border-radius: 12px; box-shadow: 0 4px 18px rgba(27, 39, 51, .07); }
        .purchase-card .card-header { background: #fff; border-bottom: 1px solid #edf0f3; }
        .purchase-stat { border-left: 4px solid #f59e0b; }
        .purchase-stat.received { border-left-color: #10b981; }
        .purchase-stat.suppliers { border-left-color: #2563eb; }
        .purchase-table th { white-space: nowrap; }
        .purchase-table td { vertical-align: middle; }
        .purchase-actions { min-width: 185px; white-space: nowrap; }
        .filter-label { color: #64748b; font-size: .75rem; font-weight: 700; text-transform: uppercase; }
    </style>
@endsection

@section('content')
    <div class="container-fluid py-3">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif

        <div class="d-flex justify-content-end mb-3">
            <a href="{{ route('admin.compras.create') }}" class="btn btn-primary">
                <i class="fas fa-plus mr-1"></i> Registrar compra
            </a>
        </div>

        <div class="row">
            <div class="col-md-4">
                <div class="card purchase-card purchase-stat">
                    <div class="card-body py-3">
                        <div class="text-muted small font-weight-bold text-uppercase">Pendientes de recepción</div>
                        <div class="h4 mb-0">{{ $pendientes }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card purchase-card purchase-stat received">
                    <div class="card-body py-3">
                        <div class="text-muted small font-weight-bold text-uppercase">Recibidas</div>
                        <div class="h4 mb-0">{{ $recibidas }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card purchase-card purchase-stat suppliers">
                    <div class="card-body py-3">
                        <div class="text-muted small font-weight-bold text-uppercase">Proveedores registrados</div>
                        <div class="h4 mb-0">{{ $proveedores->count() }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card purchase-card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h3 class="card-title font-weight-bold mb-2 mb-md-0"><i class="fas fa-list text-primary mr-2"></i>Listado de compras</h3>
                <span class="text-muted small">{{ $compras->total() }} registros</span>
            </div>
            <div class="card-body border-bottom">
                <form method="GET" action="{{ route('admin.compras.index') }}">
                    <div class="form-row align-items-end">
                        <div class="form-group col-lg-3 col-md-6">
                            <label class="filter-label" for="buscar">Factura, control o proveedor</label>
                            <input type="search" class="form-control" id="buscar" name="buscar" value="{{ $filters['buscar'] ?? '' }}" placeholder="Buscar...">
                        </div>
                        <div class="form-group col-lg-2 col-md-6">
                            <label class="filter-label" for="proveedor_id">Proveedor</label>
                            <select class="form-control" id="proveedor_id" name="proveedor_id">
                                <option value="">Todos</option>
                                @foreach ($proveedores as $proveedor)
                                    <option value="{{ $proveedor->id }}" {{ (string) ($filters['proveedor_id'] ?? '') === (string) $proveedor->id ? 'selected' : '' }}>{{ $proveedor->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-lg-2 col-md-4">
                            <label class="filter-label" for="estado">Estado</label>
                            <select class="form-control" id="estado" name="estado">
                                <option value="">Todos</option>
                                <option value="pendiente" {{ ($filters['estado'] ?? '') === 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                                <option value="recibida" {{ ($filters['estado'] ?? '') === 'recibida' ? 'selected' : '' }}>Recibida</option>
                            </select>
                        </div>
                        <div class="form-group col-lg-2 col-md-4">
                            <label class="filter-label" for="tipo_compra">Origen</label>
                            <select class="form-control" id="tipo_compra" name="tipo_compra">
                                <option value="">Todos</option>
                                <option value="nacional" {{ ($filters['tipo_compra'] ?? '') === 'nacional' ? 'selected' : '' }}>Nacional</option>
                                <option value="internacional" {{ ($filters['tipo_compra'] ?? '') === 'internacional' ? 'selected' : '' }}>Internacional</option>
                            </select>
                        </div>
                        <div class="form-group col-lg-3 col-md-4">
                            <label class="filter-label">Fecha de compra</label>
                            <div class="input-group">
                                <input type="date" class="form-control" name="fecha_desde" aria-label="Fecha desde" value="{{ $filters['fecha_desde'] ?? '' }}">
                                <input type="date" class="form-control" name="fecha_hasta" aria-label="Fecha hasta" value="{{ $filters['fecha_hasta'] ?? '' }}">
                            </div>
                        </div>
                        <div class="form-group col-12 mb-0 d-flex justify-content-end">
                            <a href="{{ route('admin.compras.index') }}" class="btn btn-light mr-2"><i class="fas fa-undo mr-1"></i> Limpiar</a>
                            <button type="submit" class="btn btn-outline-primary"><i class="fas fa-search mr-1"></i> Filtrar</button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover purchase-table mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Fecha</th>
                                <th>Factura / Control</th>
                                <th>Proveedor</th>
                                <th>Origen</th>
                                <th>Depósito</th>
                                <th>Moneda</th>
                                <th class="text-center">Productos</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($compras as $compra)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($compra->fecha)->format('d/m/Y') }}</td>
                                    <td>
                                        <strong>{{ $compra->nro_factura }}</strong>
                                        @if ($compra->nro_control)<div class="small text-muted">Control: {{ $compra->nro_control }}</div>@endif
                                    </td>
                                    <td>{{ $compra->proveedor_nombre }}</td>
                                    <td><span class="badge badge-light">{{ ucfirst($compra->tipo_compra) }}</span></td>
                                    <td>{{ $compra->deposito_nombre ?: $compra->CDEPOS }}</td>
                                    <td>{{ $compra->moneda }}</td>
                                    <td class="text-center">{{ $compra->lineas }}</td>
                                    <td>
                                        @if ($compra->estado === 'pendiente')
                                            <span class="badge badge-warning">Pendiente</span>
                                        @else
                                            <span class="badge badge-success">Recibida</span>
                                            @if ($compra->recibido_at)<div class="small text-muted">{{ \Carbon\Carbon::parse($compra->recibido_at)->format('d/m/Y H:i') }}</div>@endif
                                        @endif
                                    </td>
                                    <td class="purchase-actions">
                                        <a href="{{ route('admin.compras.show', $compra->id) }}" class="btn btn-sm btn-outline-info" title="Consultar compra" aria-label="Consultar compra">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('admin.compras.print', $compra->id) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" title="Imprimir compra" aria-label="Imprimir compra">
                                            <i class="fas fa-print"></i>
                                        </a>
                                        @if ($compra->estado === 'pendiente')
                                            <a href="{{ route('admin.compras.edit', $compra->id) }}" class="btn btn-sm btn-outline-primary" title="Modificar compra" aria-label="Modificar compra">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" action="{{ route('admin.compras.recibir', $compra->id) }}" class="d-inline" onsubmit="return confirm('¿Confirmar recepción? Se sumarán estas cantidades al inventario del depósito seleccionado.');">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-success" title="Confirmar recepción" aria-label="Confirmar recepción">
                                                    <i class="fas fa-box-open"></i>
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.compras.destroy', $compra->id) }}" class="d-inline" onsubmit="return confirm('¿Eliminar esta compra pendiente? Esta acción no se puede deshacer.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar compra" aria-label="Eliminar compra">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-5">
                                        <i class="fas fa-search fa-2x d-block mb-2"></i>
                                        No hay compras que coincidan con los filtros.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($compras->hasPages())
                <div class="card-footer d-flex justify-content-center">
                    {{ $compras->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
