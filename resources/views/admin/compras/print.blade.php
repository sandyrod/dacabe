<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Compra {{ $purchase->nro_factura }}</title>
    <style>
        body { color: #202a35; font: 14px Arial, sans-serif; margin: 32px auto; max-width: 1000px; padding: 0 24px; }
        h1 { font-size: 24px; margin: 0; }
        .muted { color: #637083; }
        .header { align-items: flex-start; border-bottom: 2px solid #263d61; display: flex; justify-content: space-between; padding-bottom: 18px; }
        .meta { display: grid; gap: 12px 28px; grid-template-columns: repeat(3, 1fr); margin: 24px 0; }
        .meta-item { min-width: 0; }
        .label { color: #637083; display: block; font-size: 11px; font-weight: bold; margin-bottom: 4px; text-transform: uppercase; }
        table { border-collapse: collapse; margin-top: 20px; width: 100%; }
        th, td { border-bottom: 1px solid #dce2e9; padding: 10px 8px; text-align: left; }
        th { background: #f3f5f8; font-size: 12px; text-transform: uppercase; }
        .number { text-align: right; white-space: nowrap; }
        .total { font-size: 16px; font-weight: bold; margin-top: 18px; text-align: right; }
        .observation { border-top: 1px solid #dce2e9; margin-top: 24px; padding-top: 14px; }
        .actions { margin-bottom: 20px; }
        button { background: #263d61; border: 0; border-radius: 4px; color: white; cursor: pointer; padding: 10px 16px; }
        @media print {
            body { margin: 0; max-width: none; padding: 0; }
            .actions { display: none; }
        }
        @media (max-width: 600px) {
            .meta { grid-template-columns: repeat(2, 1fr); }
            body { padding: 0 12px; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="actions"><button type="button" onclick="window.print()">Imprimir compra</button></div>
    <header class="header">
        <div>
            <h1>Gestión de Compras</h1>
            <div class="muted">Registro interno de compra</div>
        </div>
        <div class="number">
            <span class="label">Factura</span>
            <strong>{{ $purchase->nro_factura }}</strong>
            @if ($purchase->nro_control)<div class="muted">Control: {{ $purchase->nro_control }}</div>@endif
        </div>
    </header>

    <section class="meta">
        <div class="meta-item">
            <span class="label">Proveedor</span>
            <strong>{{ $purchase->proveedor_nombre }}</strong>
            @if ($purchase->proveedor_rif)<div>{{ $purchase->proveedor_rif }}</div>@endif
            @if ($purchase->proveedor_telefono)<div>{{ $purchase->proveedor_telefono }}</div>@endif
            @if ($purchase->proveedor_direccion)<div>{{ $purchase->proveedor_direccion }}</div>@endif
        </div>
        <div class="meta-item"><span class="label">Fecha</span>{{ \Carbon\Carbon::parse($purchase->fecha)->format('d/m/Y') }}</div>
        <div class="meta-item"><span class="label">Origen</span>{{ ucfirst($purchase->tipo_compra) }}</div>
        <div class="meta-item"><span class="label">Depósito</span>{{ $purchase->deposito_nombre ?: $purchase->CDEPOS }}</div>
        <div class="meta-item"><span class="label">Moneda</span>{{ $purchase->moneda }}</div>
        <div class="meta-item"><span class="label">Estado</span>{{ $purchase->estado === 'recibida' ? 'Recibida' : 'Pendiente de recepción' }}</div>
    </section>

    <table>
        <thead>
            <tr>
                <th>Código</th>
                <th>Descripción</th>
                <th class="number">Cantidad</th>
                <th class="number">Unid./caja</th>
                <th class="number">Costo unitario sin IVA</th>
                <th class="number">IVA %</th>
                <th class="number">Base</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                @php($totalLinea = (float) $item->cantidad * (float) ($item->costo_unitario ?? 0))
                <tr>
                    <td>{{ $item->codigo }}</td>
                    <td>{{ $item->descripcion }}</td>
                    <td class="number">{{ number_format((float) $item->cantidad, 3, ',', '.') }}</td>
                    <td class="number">{{ $item->unidades_caja === null ? '—' : number_format((float) $item->unidades_caja, 3, ',', '.') }}</td>
                    <td class="number">{{ $item->costo_unitario === null ? '—' : number_format((float) $item->costo_unitario, 4, ',', '.') }}</td>
                    <td class="number">{{ $item->iva_porcentaje === null ? '—' : number_format((float) $item->iva_porcentaje, 4, ',', '.') }}</td>
                    <td class="number">{{ $item->costo_unitario === null ? '—' : number_format($totalLinea, 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="total">
        <div>Ítems: {{ $totals['items'] }}</div>
        <div>Base: {{ $purchase->moneda }} {{ number_format($totals['base'], 2, ',', '.') }}</div>
        <div>IVA: {{ $purchase->moneda }} {{ number_format($totals['iva'], 2, ',', '.') }}</div>
        <div>Total: {{ $purchase->moneda }} {{ number_format($totals['total'], 2, ',', '.') }}</div>
        @if ($totals['incomplete'])<div class="muted">Total incompleto: faltan costos o tasas de IVA.</div>@endif
    </div>

    @if ($purchase->observacion)
        <div class="observation"><span class="label">Observación</span>{{ $purchase->observacion }}</div>
    @endif
    @if ($purchase->recibido_at)
        <div class="muted" style="margin-top: 18px">Recepción confirmada: {{ \Carbon\Carbon::parse($purchase->recibido_at)->format('d/m/Y H:i') }}</div>
    @endif
</body>
</html>
