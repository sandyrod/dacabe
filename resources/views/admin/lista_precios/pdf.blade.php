<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Lista de Precios</title>
    <style>
        @page { margin:75px 18px 27px; }
        body { color:#713300; font-family:DejaVu Sans,sans-serif; font-size:9px; }
        .header { position:fixed; top:-63px; left:0; right:0; height:56px; border-bottom:3px solid #713300; background:#fff; padding-bottom:5px; z-index:10; }
        .header-table, .product-card-table { width:100%; border-collapse:collapse; }
        .logo { max-width:240px; max-height:55px; }
        h1 { font-size:19px; margin:0 0 3px; }
        .company { color:#514943; font-size:9px; }
        .details { color:#514943; font-size:8px; line-height:1.55; }
        .filters { background:#ffdda0; border:1px solid #713300; color:#514943; padding:4px 6px; margin-bottom:4px; }
        .product-grid { width:100%; border-collapse:separate; border-spacing:4px 5px; table-layout:fixed; }
        .product-cell { width:33.333%; vertical-align:top; padding:0; }
        .product-card { border:1px solid #713300; border-top:4px solid #713300; background:#fff; page-break-inside:avoid; }
        .product-card-table td { vertical-align:top; }
        .photo-cell { height:230px; padding:4px 6px; text-align:center; vertical-align:middle !important; background:#fff; border-bottom:2px solid #713300; }
        .product-photo { width:auto; height:auto; max-width:100%; max-height:230px; }
        .no-photo { width:140px; height:140px; line-height:140px; margin:0 auto; background:#fffaf2; border:1px dashed #713300; color:#71675d; text-align:center; font-size:10px; }
        .product-info { padding:4px 5px 3px; background:#ffdda0; }
        .product-meta { display:table; width:100%; color:#514943; font-size:8px; white-space:nowrap; }
        .product-meta .code, .product-meta .stock { display:table-cell; }
        .code { color:#8c3f00; font-size:8px; font-weight:bold; }
        .stock { color:#514943; font-size:8px; text-align:right; }
        .stock strong { color:#8c3f00; font-size:9px; }
        .description { color:#713300; font-size:10px; font-weight:bold; line-height:12px; height:24px; max-height:24px; padding:3px 0; text-align:center; white-space:normal; overflow:hidden; }
        .group { color:#71675d; font-size:7px; line-height:1; padding-bottom:3px; text-align:center; white-space:nowrap; overflow:hidden; }
        .prices { width:100%; border-collapse:separate; border-spacing:2px 0; }
        .prices td { background:#fffdfa; border:1px solid #8c3f00; padding:2px 3px; }
        .price-label { color:#8c3f00; font-size:8px; font-weight:bold; }
        .price-value { color:#713300; font-size:20px; font-weight:bold; white-space:nowrap; }
        .footer { border-top:1px solid #713300; color:#71675d; font-size:7px; margin-top:5px; padding-top:4px; text-align:center; }
        .tax-notice { position:fixed; bottom:2px; left:0; right:0; border-top:1px solid #713300; color:#8c3f00; font-size:9px; font-weight:bold; padding-top:6px; text-align:center; }
        .empty { color:#71675d; padding:30px; text-align:center; }
    </style>
</head>
<body>
    @php
        $logoPath = $company && $company->logo ? storage_path('app/public/logos/' . $company->logo) : null;
        $logoPath = $logoPath && is_file($logoPath) ? $logoPath : null;
    @endphp
    <div class="tax-notice">Estos precios No incluyen IVA</div>
    <div class="header">
        <table class="header-table">
            <tr>
                <td style="width:45%">
                    @if($logoPath)
                        <img class="logo" src="{{ $logoPath }}" alt="Logo Dacabe">
                    @else
                        <strong style="color:#713300;font-size:16px">DACABE</strong>
                    @endif
                </td>
                <td style="width:35%;text-align:center">
                    <h1>LISTA DE PRECIOS</h1>
                    <div class="company"><strong>{{ optional($company)->name ?: 'Dacabe' }}</strong></div>
                    <div class="company">0412 6202945</div>
                </td>
                <td style="width:20%;text-align:right">
                    <strong>{{ now()->format('d/m/Y') }}</strong><br>
                    @if($zona)<br><span class="details">Zona: {{ $zona->nombre }}</span>@endif
                </td>
            </tr>
        </table>
    </div>

    @if($filtros['buscar'] || $filtros['categoria'] || $filtros['existencia'])
        <div class="filters">
            <strong>Filtros:</strong>
            @if($filtros['buscar']) Producto: {{ $filtros['buscar'] }}@endif
            @if($filtros['buscar'] && $filtros['categoria']) · @endif
            @if($filtros['categoria']) Categorías: {{ $filtros['categoria'] }}@endif
            @if($filtros['existencia'])
                @if($filtros['buscar'] || $filtros['categoria']) · @endif
                Existencia: {{ $filtros['existencia'] }}
            @endif
        </div>
    @endif

    @if($productos->isNotEmpty())
        @foreach($productos->chunk(6) as $productosPagina)
            <div style="page-break-inside: avoid; {{ $loop->last ? '' : 'page-break-after: always;' }}">
                <table class="product-grid">
                    <tbody>
                        @foreach($productosPagina->chunk(3) as $fila)
                            <tr>
                                @foreach($fila as $producto)
                                    @php
                                        $fotoPath = $producto->FOTO ? storage_path('app/public/products/' . $producto->FOTO) : null;
                                        $fotoPath = $fotoPath && is_file($fotoPath) ? $fotoPath : null;
                                    @endphp
                                    <td class="product-cell">
                                        <div class="product-card">
                                            <table class="product-card-table">
                                                <tr>
                                                    <td class="photo-cell">
                                                        @if($fotoPath)
                                                            <img class="product-photo" src="{{ $fotoPath }}" alt="">
                                                        @else
                                                            <div class="no-photo">Sin foto</div>
                                                        @endif
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="product-info">
                                                        <div class="product-meta">
                                                            <span class="code">{{ $producto->CODIGO }}</span>
                                                            <span class="stock">Existencia: <strong>{{ number_format($producto->stock, 0, ',', '.') }}</strong></span>
                                                        </div>
                                                        <div class="description">{!! nl2br(e($producto->DESCR)) !!}</div>
                                                        @if($producto->DGRUPO)
                                                            <div class="group">{{ $producto->DGRUPO }}</div>
                                                        @endif
                                                        <table class="prices">
                                                            <tr>
                                                                @if(in_array($tipoPrecios, ['ref1', 'ambos']))
                                                                    <td>
                                                                        <div class="price-label">REF1</div>
                                                                        <div class="price-value">$ {{ number_format($producto->precio_ref1, 2, ',', '.') }}</div>
                                                                    </td>
                                                                @endif
                                                                @if(in_array($tipoPrecios, ['ref2', 'ambos']))
                                                                    <td>
                                                                        <div class="price-label">REF2</div>
                                                                        <div class="price-value">$ {{ number_format($producto->precio_ref2, 2, ',', '.') }}</div>
                                                                    </td>
                                                                @endif
                                                            </tr>
                                                        </table>
                                                    </td>
                                                </tr>
                                            </table>
                                        </div>
                                    </td>
                                @endforeach
                                @for($columnaVacia = $fila->count(); $columnaVacia < 3; $columnaVacia++)
                                    <td class="product-cell"></td>
                                @endfor
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    @else
        <div class="empty">No hay productos para los filtros seleccionados.</div>
    @endif

    <div class="footer">
        Lista de precios generada por {{ optional($company)->name ?: 'Dacabe' }} · {{ $productos->count() }} productos
    </div>
</body>
</html>
