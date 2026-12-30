@extends('layouts.app')

@section('titulo', 'Configuración de OCR')
@section('titulo_header', 'Configuración de OCR')
@section('subtitulo_header', 'Modelo global para la lectura de facturas')

@section('content')
    <div class="container-fluid py-3">
        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        <div class="card">
            <div class="card-header"><h3 class="card-title">Proveedores disponibles en compras</h3></div>
            <form method="POST" action="{{ route('admin.ocr.providers.update') }}">
                @csrf
                <div class="card-body">
                    <div class="custom-control custom-switch mb-2">
                        <input type="hidden" name="openrouter_enabled" value="0">
                        <input type="checkbox" class="custom-control-input" id="openrouter-enabled" name="openrouter_enabled" value="1" {{ old('openrouter_enabled', $providers['openrouter']) ? 'checked' : '' }}>
                        <label class="custom-control-label" for="openrouter-enabled">Habilitar OpenRouter</label>
                    </div>
                    <div class="custom-control custom-switch">
                        <input type="hidden" name="gemini_enabled" value="0">
                        <input type="checkbox" class="custom-control-input" id="gemini-enabled" name="gemini_enabled" value="1" {{ old('gemini_enabled', $providers['gemini']) ? 'checked' : '' }}>
                        <label class="custom-control-label" for="gemini-enabled">Habilitar Gemini</label>
                    </div>
                    @error('openrouter_enabled')<div class="text-danger">{{ $message }}</div>@enderror
                    @error('gemini_enabled')<div class="text-danger">{{ $message }}</div>@enderror
                    <small class="form-text text-muted">Los proveedores deshabilitados no aparecen ni pueden utilizarse en compras.</small>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">Guardar proveedores</button>
                </div>
            </form>
        </div>
        <div class="card">
            <div class="card-header"><h3 class="card-title">Modelo de OpenRouter</h3></div>
            <form method="POST" action="{{ route('admin.ocr.update') }}">
                @csrf
                <div class="card-body">
                    <p>Este modelo se usará para todas las lecturas con OpenRouter. Modelo guardado: <strong>{{ $currentModel }}</strong>.</p>
                    <div class="form-group">
                        <label for="ocr-model">Modelo compatible con imágenes</label>
                        <select name="ocr_model" id="ocr-model" class="form-control @error('ocr_model') is-invalid @enderror" required disabled>
                            <option value="">Cargando modelos…</option>
                        </select>
                        @error('ocr_model')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <small id="ocr-model-price" class="form-text text-muted" aria-live="polite"></small>
                        <button type="button" id="reload-ocr-models" class="btn btn-link btn-sm px-0 d-none">Reintentar carga de modelos</button>
                    </div>
                    <p class="text-muted mb-0">Hay modelos gratuitos y de pago. Las tarifas pueden cambiar y las imágenes pueden generar cargos adicionales. La factura se envía a OpenRouter y al proveedor del modelo; revisa sus políticas de privacidad.</p>
                </div>
                <div class="card-footer">
                    <button id="save-ocr-model" type="submit" class="btn btn-primary" disabled>Guardar configuración</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        (function () {
            const modelsUrl = @json(route('admin.ocr.models'));
            const selectedModel = @json(old('ocr_model', $currentModel));
            const select = document.getElementById('ocr-model');
            const price = document.getElementById('ocr-model-price');
            const reload = document.getElementById('reload-ocr-models');
            const save = document.getElementById('save-ocr-model');
            let models = [];

            function showPrice() {
                const model = models.find(function (item) { return item.id === select.value; });
                save.disabled = !model;
                if (!model) {
                    price.textContent = 'Selecciona un modelo disponible para consultar sus tarifas.';
                    return;
                }
                const prices = model.pricing || {};
                const formatTokenPrice = function (value) {
                    const number = Number(value);
                    return value !== undefined && value !== null && value !== '' && Number.isFinite(number) && number >= 0
                        ? '$' + (number * 1000000).toLocaleString('en-US', {maximumFractionDigits: 8})
                        : 'no disponible';
                };
                const extras = Object.keys(prices).filter(function (key) {
                    return key !== 'prompt' && key !== 'completion' && Number(prices[key]) !== 0;
                }).map(function (key) { return key + ': $' + prices[key]; });
                price.textContent = 'USD por millón de tokens: entrada ' + formatTokenPrice(prices.prompt)
                    + ', salida ' + formatTokenPrice(prices.completion)
                    + (extras.length ? '. Tarifas adicionales del catálogo (USD/unidad): ' + extras.join(', ') : '')
                    + '. Verifica el precio final en OpenRouter.';
            }

            async function loadModels() {
                select.disabled = true;
                save.disabled = true;
                reload.classList.add('d-none');
                select.replaceChildren(new Option('Cargando modelos…', ''));
                price.textContent = '';
                try {
                    const response = await fetch(modelsUrl, {headers: {'Accept': 'application/json'}});
                    const result = await response.json();
                    if (!response.ok) throw new Error(result.message || 'No se pudieron cargar los modelos.');
                    if (!Array.isArray(result.models) || !result.models.length) throw new Error('No hay modelos compatibles disponibles.');
                    models = result.models;
                    select.replaceChildren(new Option('Selecciona un modelo', ''));
                    models.forEach(function (model) {
                        select.add(new Option(model.name + ' (' + model.id + ')', model.id));
                    });
                    if (models.some(function (model) { return model.id === selectedModel; })) select.value = selectedModel;
                    select.disabled = false;
                    showPrice();
                } catch (error) {
                    select.replaceChildren(new Option('Modelos no disponibles', ''));
                    price.textContent = error.message || 'No se pudieron cargar los modelos.';
                    reload.classList.remove('d-none');
                }
            }

            select.addEventListener('change', showPrice);
            reload.addEventListener('click', loadModels);
            loadModels();
        })();
    </script>
@endsection
