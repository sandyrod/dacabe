@extends('layouts.app')

@section('titulo', 'Generar Lista de Precios')
@section('titulo_header', 'Generar Lista de Precios')

@section('styles')
<style>
    .price-builder { max-width: 1050px; margin: 0 auto; }
    .price-builder-hero { background:linear-gradient(120deg,#17324d,#087e8b); color:#fff; padding:24px; border-radius:8px; }
    .price-builder-card { background:#fff; border-top:4px solid #ffb703; border-radius:6px; box-shadow:0 5px 18px rgba(23,50,77,.08); }
    .price-builder label { color:#41566a; font-size:.78rem; font-weight:700; text-transform:uppercase; }
    .pdf-loading:not(.d-none) { display:flex; align-items:center; color:#17324d; }
</style>
@endsection

@section('content')
<section class="content pb-4">
    <div class="container-fluid">
        <div class="price-builder">
            <div class="price-builder-hero mb-3 d-flex flex-wrap justify-content-between align-items-center">
                <div>
                    <h2 class="h4 mb-2">Lista de precios para compartir</h2>
                    <p class="mb-0">Selecciona los productos y precios para generar un catálogo PDF con fotografías y existencias.</p>
                </div>
                <a href="{{ route('inicio') }}" class="btn btn-outline-light mt-3 mt-md-0">
                    <i class="fas fa-arrow-left mr-2" aria-hidden="true"></i>Regresar al dashboard
                </a>
            </div>

            <form method="GET" action="{{ route('admin.lista-precios.pdf') }}" class="price-builder-card p-4" id="priceBuilder">
                <div class="form-row">
                    <div class="form-group col-12 col-md-6">
                        <label for="buscar">Producto</label>
                        <input type="search" class="form-control" id="buscar" name="buscar" value="{{ request('buscar') }}" placeholder="Código o descripción">
                    </div>
                    <div class="form-group col-12 col-md-6">
                        <label for="cgrupo">Categorías</label>
                        <select class="form-control select2" id="cgrupo" name="cgrupo[]" multiple data-placeholder="Todas las categorías">
                            @foreach($categorias as $categoria)
                                <option value="{{ $categoria->CGRUPO }}" {{ in_array($categoria->CGRUPO, (array) request('cgrupo', [])) ? 'selected' : '' }}>{{ $categoria->DGRUPO }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-12 col-md-6">
                        <label for="zona_id">Zona</label>
                        <select class="form-control" id="zona_id" name="zona_id">
                            <option value="">Todas las zonas</option>
                            @foreach($zonas as $zona)
                                <option value="{{ $zona->id }}" {{ (string) request('zona_id') === (string) $zona->id ? 'selected' : '' }}>{{ $zona->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-12 col-md-6">
                        <label for="vendedor_id">Vendedor (cálculo de precios)</label>
                        <select class="form-control" id="vendedor_id" name="vendedor_id" required>
                            <option value="">Selecciona un vendedor</option>
                            @foreach($vendedores as $vendedor)
                                <option value="{{ $vendedor->id }}" {{ (string) request('vendedor_id') === (string) $vendedor->id ? 'selected' : '' }}>
                                    {{ $vendedor->codigo ? $vendedor->codigo . ' - ' : '' }}{{ $vendedor->nombre_completo }}
                                </option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">REF1 y REF2 respetan el recargo configurado para este vendedor.</small>
                    </div>
                    <div class="form-group col-12">
                        <label for="precios">Precios a mostrar</label>
                        <select class="form-control" id="precios" name="precios" required>
                            <option value="ref1" {{ request('precios', 'ambos') === 'ref1' ? 'selected' : '' }}>Precio 1 (REF1)</option>
                            <option value="ref2" {{ request('precios', 'ambos') === 'ref2' ? 'selected' : '' }}>Precio 2 (REF2)</option>
                            <option value="ambos" {{ request('precios', 'ambos') === 'ambos' ? 'selected' : '' }}>Ambos precios</option>
                        </select>
                    </div>
                    <div class="form-group col-12">
                        <label for="existencia">Existencia de productos</label>
                        <select class="form-control" id="existencia" name="existencia">
                            <option value="todos" {{ request('existencia', 'todos') === 'todos' ? 'selected' : '' }}>Todos los productos</option>
                            <option value="con_existencia" {{ request('existencia', 'todos') === 'con_existencia' ? 'selected' : '' }}>Solo con existencia</option>
                            <option value="sin_existencia" {{ request('existencia', 'todos') === 'sin_existencia' ? 'selected' : '' }}>Solo sin existencia</option>
                        </select>
                    </div>
                </div>
                <div class="d-flex justify-content-end">
                    <button class="btn btn-danger btn-lg" type="submit" id="generatePdfButton">
                        <i class="fas fa-file-pdf mr-2"></i>Generar PDF
                    </button>
                </div>
            </form>
            <div class="alert alert-danger mt-3 d-none" id="pdfGenerationError" role="alert"></div>
            <div class="alert alert-info mt-3 d-none pdf-loading" id="pdfGenerationLoading" role="status" aria-live="polite">
                <span class="spinner-border spinner-border-sm mr-3" aria-hidden="true"></span>
                Generando el PDF, espera mientras se procesa la lista de precios...
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
    $(function () {
        $('#cgrupo').select2({
            theme: 'bootstrap4',
            width: '100%',
            closeOnSelect: false,
            placeholder: 'Todas las categorías'
        });
        $('#zona_id').on('change', function () {
            const form = document.getElementById('priceBuilder');
            form.action = '{{ route('admin.lista-precios.index') }}';
            form.submit();
        });
        $('#priceBuilder').on('submit', async function (event) {
            event.preventDefault();

            const form = this;
            const button = document.getElementById('generatePdfButton');
            const loading = $('#pdfGenerationLoading');
            const error = $('#pdfGenerationError');
            if (form.dataset.generating === 'true') {
                return;
            }

            form.dataset.generating = 'true';
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm mr-2" aria-hidden="true"></span>Generando PDF...';
            error.addClass('d-none').text('');
            loading.removeClass('d-none');

            try {
                const query = new URLSearchParams(new FormData(form));
                const response = await fetch(form.action + '?' + query.toString(), {
                    headers: {
                        'Accept': 'application/pdf, application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const contentType = response.headers.get('Content-Type') || '';
                if (!response.ok || !contentType.toLowerCase().includes('application/pdf')) {
                    let message = 'No fue posible generar el PDF. Verifica los filtros e inténtalo nuevamente.';
                    if (contentType.toLowerCase().includes('application/json')) {
                        const payload = await response.json();
                        const firstError = payload.errors ? Object.values(payload.errors)[0][0] : null;
                        message = firstError || payload.error || payload.message || message;
                    } else if (contentType.toLowerCase().includes('text/html')) {
                        message = 'El servidor no pudo generar el PDF (HTTP ' + response.status + '). Revisa los registros de Laravel.';
                    }
                    throw new Error(message);
                }

                const disposition = response.headers.get('Content-Disposition') || '';
                const filename = disposition.match(/filename="?([^";]+)"?/i);
                const pdfUrl = URL.createObjectURL(await response.blob());
                const download = document.createElement('a');
                download.href = pdfUrl;
                download.download = filename ? filename[1] : 'lista-precios.pdf';
                document.body.appendChild(download);
                download.click();
                download.remove();
                setTimeout(function () {
                    URL.revokeObjectURL(pdfUrl);
                }, 1000);
            } catch (exception) {
                error.text(exception.message || 'Ocurrió un error al generar el PDF.').removeClass('d-none');
            } finally {
                form.dataset.generating = 'false';
                button.disabled = false;
                button.innerHTML = '<i class="fas fa-file-pdf mr-2"></i>Generar PDF';
                loading.addClass('d-none');
            }
        });
    });
</script>
@endsection
