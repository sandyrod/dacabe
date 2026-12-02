<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Lista de Precios</title>
    <style>
        @page { margin:22px 24px 42px; }
        body { color:#713300; font-family:DejaVu Sans,sans-serif; font-size:9px; }
        .header { border-bottom:3px solid #713300; padding-bottom:10px; margin-bottom:12px; }
        .header-table, .product-card-table { width:100%; border-collapse:collapse; }
        .logo { max-width:240px; max-height:115px; }
        h1 { font-size:19px; margin:0 0 5px; }
        .company { color:#514943; font-size:9px; }
        .details { color:#514943; font-size:8px; line-height:1.55; }
        .filters { background:#fff3df; border:1px solid #713300; color:#514943; padding:7px 9px; margin-bottom:8px; }
        .product-grid { width:100%; border-collapse:separate; border-spacing:8px 10px; table-layout:fixed; }
        .product-cell { width:50%; vertical-align:top; padding:0; }
        .product-card { border:1px solid #713300; border-top:4px solid #713300; background:#fff; page-break-inside:avoid; }
        .product-card-table td { vertical-align:top; }
        .photo-cell { height:248px; padding:10px 8px; text-align:center; vertical-align:middle !important; background:#fff; border-bottom:2px solid #713300; }
        .product-photo { width:auto; height:auto; max-width:100%; max-height:230px; }
        .no-photo { width:210px; height:210px; line-height:210px; margin:0 auto; background:#fffaf2; border:1px dashed #713300; color:#71675d; text-align:center; font-size:10px; }
        .product-info { padding:10px 10px 9px; background:#fff3df; }
        .code { color:#8c3f00; font-size:9px; font-weight:bold; }
        .description { color:#713300; font-size:14px; font-weight:bold; line-height:1.2; padding:6px 0; text-align:center; }
        .group { color:#71675d; font-size:9px; padding-bottom:6px; text-align:center; }
        .prices { width:100%; border-collapse:separate; border-spacing:2px 0; }
        .prices td { background:#fffdfa; border:1px solid #8c3f00; padding:8px 5px; }
        .price-label { color:#8c3f00; font-size:8px; font-weight:bold; }
        .price-value { color:#713300; font-size:20px; font-weight:bold; white-space:nowrap; }
        .stock { border-top:1px solid #713300; color:#514943; font-size:11px; margin-top:7px; padding-top:6px; }
        .stock strong { color:#8c3f00; font-size:13px; }
        .footer { border-top:1px solid #713300; color:#71675d; font-size:7px; margin-top:10px; padding-top:7px; text-align:center; }
        .tax-notice { position:fixed; bottom:-30px; left:0; right:0; border-top:1px solid #713300; color:#8c3f00; font-size:9px; font-weight:bold; padding-top:6px; text-align:center; }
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
        <table class="product-grid">
            <tbody>
                @foreach($productos->chunk(2) as $fila)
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
                                                <div class="code">{{ $producto->CODIGO }}</div>
                                                <div class="description">{{ $producto->DESCR }}</div>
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
                                                <div class="stock">Existencia: <strong>{{ number_format($producto->stock, 0, ',', '.') }}</strong></div>
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </td>
                        @endforeach
                        @for($columnaVacia = $fila->count(); $columnaVacia < 2; $columnaVacia++)
                            <td class="product-cell"></td>
                        @endfor
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="empty">No hay productos para los filtros seleccionados.</div>
    @endif

    <div class="footer">
        Lista de precios generada por {{ optional($company)->name ?: 'Dacabe' }} · {{ $productos->count() }} productos
    </div>
</body>
</html>
