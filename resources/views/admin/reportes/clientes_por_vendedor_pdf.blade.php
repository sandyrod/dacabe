<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Clientes por vendedor</title>
    <style>
        @page { margin: 24px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1f2937; }
        .header { border-bottom: 2px solid #315c9b; margin-bottom: 12px; padding-bottom: 8px; }
        .title { color: #172b4d; font-size: 18px; font-weight: 700; }
        .details { color: #475569; font-size: 9px; margin-top: 3px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d5deea; padding: 5px; vertical-align: top; }
        th { background: #eef4fb; color: #1e3a5f; font-size: 8px; text-align: left; text-transform: uppercase; }
        .number { text-align: right; white-space: nowrap; }
        .muted { color: #64748b; font-size: 8px; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">Clientes por vendedor</div>
        <div class="details">
            Vendedor: {{ $vendedor->codigo }} — {{ $vendedor->nombre }} ({{ $vendedor->email }})
        </div>
        @if($search)
            <div class="details">Búsqueda: {{ $search }}</div>
        @endif
        <div class="details">Orden: {{ $sortLabel }} · {{ $clientes->count() }} cliente(s) · Generado {{ now()->format('d/m/Y H:i') }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Cliente</th>
                <th>RIF</th>
                <th>Contacto</th>
                <th>Dirección</th>
                <th>Última compra</th>
                <th class="number">Pedidos</th>
                <th class="number">Ventas (USD)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($clientes as $cliente)
                <tr>
                    <td>{{ $cliente->nombre }}</td>
                    <td>{{ $cliente->rif }}</td>
                    <td>
                        {{ $cliente->telefono ?: '—' }}
                        @if($cliente->email)
                            <div class="muted">{{ $cliente->email }}</div>
                        @endif
                    </td>
                    <td>{{ $cliente->direccion ?: '—' }}</td>
                    <td>{{ $cliente->ultima_compra ? \Carbon\Carbon::parse($cliente->ultima_compra)->format('d/m/Y') : 'Sin compras' }}</td>
                    <td class="number">{{ number_format((int) $cliente->total_pedidos) }}</td>
                    <td class="number">${{ number_format((float) $cliente->ventas_usd, 2, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No hay clientes para los filtros seleccionados.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
