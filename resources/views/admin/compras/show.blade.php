@extends('layouts.app')

@section('titulo', 'Consulta de compra')
@section('titulo_header', 'Consulta de compra')
@section('subtitulo_header', 'Factura registrada y productos de la compra')

@section('styles')
    <style>
        .purchase-card { border: 0; border-radius: 12px; box-shadow: 0 4px 18px rgba(27, 39, 51, .07); }
        .purchase-meta { color: #64748b; font-size: .8rem; font-weight: 700; text-transform: uppercase; }
        .invoice-preview { max-height: 75vh; max-width: 100%; object-fit: contain; }
    </style>
@endsection

@section('content')
    <div class="container-fluid py-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="{{ route('admin.compras.index') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left mr-1"></i> Volver al listado</a>
            <div>
                <a href="{{ route('admin.compras.print', $purchase->id) }}" target="_blank" rel="noopener" class="btn btn-outline-primary">
                    <i class="fas fa-print mr-1"></i> Imprimir
                </a>
                @if ($purchase->estado === 'pendiente')
                    <a href="{{ route('admin.compras.edit', $purchase->id) }}" class="btn btn-primary">
                        <i class="fas fa-edit mr-1"></i> Modificar
                    </a>
                @endif
            </div>
        </div>

        <div class="row">
            <div class="{{ $purchase->factura_imagen_path ? 'col-xl-7' : 'col-12' }}">
                <div class="card purchase-card mb-3">
                    <div class="card-header bg-white">
                        <h3 class="card-title font-weight-bold mb-0">Factura {{ $purchase->nro_factura }}</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3"><div class="purchase-meta">Proveedor</div>{{ $purchase->proveedor_nombre }}</div>
                            <div class="col-md-4 mb-3"><div class="purchase-meta">Fecha</div>{{ \Carbon\Carbon::parse($purchase->fecha)->format('d/m/Y') }}</div>
                            <div class="col-md-4 mb-3"><div class="purchase-meta">Número de control</div>{{ $purchase->nro_control ?: '—' }}</div>
                            <div class="col-md-4 mb-3"><div class="purchase-meta">Depósito</div>{{ $purchase->deposito_nombre ?: $purchase->CDEPOS }}</div>
                            <div class="col-md-4 mb-3"><div class="purchase-meta">Origen / moneda</div>{{ ucfirst($purchase->tipo_compra) }} · {{ $purchase->moneda }}</div>
                            <div class="col-md-4 mb-3"><div class="purchase-meta">Estado</div>{{ $purchase->estado === 'recibida' ? 'Recibida' : 'Pendiente de recepción' }}</div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm mb-0">
                                <thead class="thead-light">
                                    <tr><th>Código</th><th>Descripción</th><th class="text-right">Cantidad</th><th class="text-right">Costo unitario sin IVA</th><th class="text-right">IVA %</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($items as $item)
                                        <tr>
                                            <td>{{ $item->codigo }}</td>
                                            <td>{{ $item->descripcion }}</td>
                                            <td class="text-right">{{ number_format((float) $item->cantidad, 3, ',', '.') }}</td>
                                            <td class="text-right">{{ $item->costo_unitario === null ? '—' : number_format((float) $item->costo_unitario, 4, ',', '.') }}</td>
                                            <td class="text-right">{{ $item->iva_porcentaje === null ? '—' : number_format((float) $item->iva_porcentaje, 4, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="text-right mt-3">
                            <div>Ítems: <strong>{{ $totals['items'] }}</strong></div>
                            <div>Base: <strong>{{ $purchase->moneda }} {{ number_format($totals['base'], 2, ',', '.') }}</strong></div>
                            <div>IVA: <strong>{{ $purchase->moneda }} {{ number_format($totals['iva'], 2, ',', '.') }}</strong></div>
                            <div>Total: <strong>{{ $purchase->moneda }} {{ number_format($totals['total'], 2, ',', '.') }}</strong></div>
                            @if ($totals['incomplete'])<div class="text-warning">Total incompleto: faltan costos o tasas de IVA.</div>@endif
                        </div>
                        @if ($purchase->observacion)
                            <div class="mt-3"><div class="purchase-meta">Observación</div>{{ $purchase->observacion }}</div>
                        @endif
                    </div>
                </div>
            </div>

            @if ($purchase->factura_imagen_path)
                <div class="col-xl-5">
                    <div class="card purchase-card">
                        <div class="card-header bg-white">
                            <h3 class="card-title font-weight-bold mb-0">Imagen de la factura</h3>
                        </div>
                        <div class="card-body text-center">
                            <a href="{{ route('admin.compras.factura', $purchase->id) }}" target="_blank" rel="noopener">
                                <img src="{{ route('admin.compras.factura', $purchase->id) }}" class="invoice-preview" alt="Factura original del proveedor">
                            </a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
