@extends('layouts.app')

@section('titulo', 'Mejores clientes por vendedor')
@section('titulo_header', 'Mejores clientes por vendedor')
@section('subtitulo_header', 'Ranking de clientes por pedidos aprobados')

@section('content')
<div class="container-fluid">
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.reportes.clientes.mejores-vendedor') }}" class="form-row align-items-end">
                <div class="col-md-3 form-group mb-md-0">
                    <label for="fecha_desde" class="small text-muted">Desde</label>
                    <input id="fecha_desde" name="fecha_desde" type="date" value="{{ $filtros['fecha_desde'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-3 form-group mb-md-0">
                    <label for="fecha_hasta" class="small text-muted">Hasta</label>
                    <input id="fecha_hasta" name="fecha_hasta" type="date" value="{{ $filtros['fecha_hasta'] ?? '' }}" class="form-control">
                    @error('fecha_hasta')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="col-md-3 form-group mb-md-0">
                    <label for="orden" class="small text-muted">Mostrar top por</label>
                    <select id="orden" name="orden" class="form-control">
                        <option value="pedidos" {{ ($filtros['orden'] ?? 'usd') === 'pedidos' ? 'selected' : '' }}>Número de pedidos</option>
                        <option value="usd" {{ ($filtros['orden'] ?? 'usd') === 'usd' ? 'selected' : '' }}>Total en USD</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex mt-3 mt-md-0">
                    <button class="btn btn-primary mr-2"><i class="fas fa-filter mr-1"></i>Filtrar</button>
                    <a href="{{ route('admin.reportes.clientes.mejores-vendedor', ['orden' => $filtros['orden'] ?? 'usd']) }}" class="btn btn-outline-secondary">Histórico completo</a>
                </div>
            </form>
            <p class="small text-muted mb-0 mt-3">
                Se muestran los 10 clientes por {{ ($filtros['orden'] ?? 'usd') === 'pedidos' ? 'número de pedidos' : 'total en USD' }},
                considerando pedidos aprobados, por vendedor. Sin fechas, se consulta el histórico completo.
            </p>
        </div>
    </div>

    @forelse($clientesPorVendedor as $clientes)
        @php($vendedor = $clientes->first())
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-primary text-white d-flex flex-wrap justify-content-between align-items-center">
                <strong><i class="fas fa-user-tie mr-2"></i>{{ $vendedor->vendedor_codigo }} — {{ $vendedor->vendedor_nombre }}</strong>
                @if($vendedor->vendedor_email)
                    <span class="badge badge-light text-primary mt-1 mt-md-0">{{ $vendedor->vendedor_email }}</span>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th class="text-center">#</th>
                            <th>Cliente</th>
                            <th>RIF</th>
                            <th>Contacto</th>
                            <th>Última compra</th>
                            <th class="text-center">Pedidos</th>
                            <th class="text-right">Ventas aprobadas (USD)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($clientes as $cliente)
                            <tr>
                                <td class="text-center"><span class="badge badge-light">{{ $cliente->posicion }}</span></td>
                                <td><strong>{{ $cliente->nombre }}</strong></td>
                                <td><code>{{ $cliente->rif }}</code></td>
                                <td>{{ $cliente->telefono ?: '—' }}<div class="small text-muted">{{ $cliente->email }}</div></td>
                                <td>{{ $cliente->ultima_compra ? \Carbon\Carbon::parse($cliente->ultima_compra)->format('d/m/Y') : '—' }}</td>
                                <td class="text-center">{{ number_format((int) $cliente->total_pedidos) }}</td>
                                <td class="text-right">${{ number_format((float) $cliente->ventas_usd, 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center text-muted py-5">
                <i class="fas fa-chart-bar fa-3x mb-3"></i>
                <h5>Sin resultados</h5>
                <p class="mb-0">No hay pedidos aprobados para el periodo seleccionado.</p>
            </div>
        </div>
    @endforelse
</div>
@endsection
