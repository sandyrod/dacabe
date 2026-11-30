@extends('layouts.app')

@section('titulo', isset($purchase) && $purchase ? 'Modificar compra' : 'Registrar compra')
@section('titulo_header', isset($purchase) && $purchase ? 'Modificar compra' : 'Registrar compra')
@section('subtitulo_header', 'Completa los datos de la compra y sus productos')

@section('styles')
    <style>
        .purchase-card { border: 0; border-radius: 12px; box-shadow: 0 4px 18px rgba(27, 39, 51, .07); }
        .purchase-card .card-header { background: #fff; border-bottom: 1px solid #edf0f3; }
        .purchase-heading { display: flex; align-items: baseline; flex-wrap: wrap; column-gap: .75rem; }
        .purchase-supplier-group { flex-wrap: nowrap; }
        .purchase-supplier-group > .select2-container--bootstrap4 { flex: 1 1 0; min-width: 0; width: 1% !important; }
        .purchase-supplier-group > .input-group-append { flex: 0 0 auto; }
        .purchase-label { color: #64748b; font-size: .78rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .purchase-stat { border-left: 4px solid #2563eb; }
        .purchase-stat.pending { border-left-color: #f59e0b; }
        .purchase-stat.received { border-left-color: #10b981; }
        #purchase-items th { white-space: nowrap; }
        #purchase-items td { vertical-align: middle; }
        .supplier-actions { white-space: nowrap; }
        .table td { vertical-align: middle; }
        @media (max-width: 767.98px) {
            #purchase-items { min-width: 720px; }
        }
    </style>
@endsection

@section('content')
    <div class="container-fluid py-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="{{ route('admin.compras.index') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left mr-1"></i> Volver al listado</a>
            <span class="text-muted small">Las existencias cambian al confirmar la recepción.</span>
        </div>
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                <strong>Revisa la información de la compra:</strong>
                <ul class="mb-0 mt-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row">
            <div class="col-xl-8">
                <div class="card purchase-card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <div class="purchase-heading">
                            <h3 class="card-title font-weight-bold mb-0"><i class="fas fa-file-invoice-dollar text-primary mr-2"></i>{{ isset($purchase) && $purchase ? 'Modificar compra' : 'Registrar compra' }}</h3>
                            <span class="text-muted small">Las existencias cambian al confirmar la recepción.</span>
                        </div>
                    </div>
                    <form method="POST" action="{{ isset($purchase) && $purchase ? route('admin.compras.update', $purchase->id) : route('admin.compras.store') }}" id="purchase-form">
                        @csrf
                        @if (isset($purchase) && $purchase)
                            @method('PUT')
                        @endif
                        <div class="card-body">
                            <div class="row">
                                <div class="form-group col-lg-7">
                                    <label for="proveedor_id">Proveedor <span class="text-danger">*</span></label>
                                    <div class="input-group purchase-supplier-group">
                                        <select name="proveedor_id" id="proveedor_id" class="form-control" required>
                                            <option value="">Selecciona un proveedor</option>
                                            @foreach ($proveedores as $proveedor)
                                                @if ($proveedor->activo || (isset($purchase) && $purchase && (int) $purchase->proveedor_id === (int) $proveedor->id))
                                                <option value="{{ $proveedor->id }}" {{ (string) old('proveedor_id', $purchase->proveedor_id ?? '') === (string) $proveedor->id ? 'selected' : '' }}>
                                                    {{ $proveedor->nombre }}{{ $proveedor->rif ? ' · ' . $proveedor->rif : '' }}
                                                </option>
                                                @endif
                                            @endforeach
                                        </select>
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-primary" data-toggle="modal" data-target="#supplier-modal" title="Crear proveedor">
                                                <i class="fas fa-plus"></i><span class="d-none d-md-inline"> Proveedor</span>
                                            </button>
                                        </div>
                                    </div>
                                    @error('proveedor_id')<small class="text-danger">{{ $message }}</small>@enderror
                                </div>
                                <div class="form-group col-lg-5">
                                    <label for="CDEPOS">Depósito de recepción <span class="text-danger">*</span></label>
                                    <select name="CDEPOS" id="CDEPOS" class="form-control" required>
                                        <option value="">Selecciona el depósito</option>
                                        @foreach ($depositos as $deposito)
                                            <option value="{{ $deposito->CDEPOS }}" {{ old('CDEPOS', $purchase->CDEPOS ?? '') == $deposito->CDEPOS ? 'selected' : '' }}>
                                                {{ $deposito->DDEPOS }} ({{ $deposito->CDEPOS }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('CDEPOS')<small class="text-danger">{{ $message }}</small>@enderror
                                </div>
                                <div class="form-group col-md-4">
                                    <label for="fecha">Fecha de compra <span class="text-danger">*</span></label>
                                    <input type="date" name="fecha" id="fecha" class="form-control" value="{{ old('fecha', $purchase->fecha ?? now()->toDateString()) }}" required>
                                </div>
                                <div class="form-group col-md-4">
                                    <label for="nro_factura">Nro. de factura <span class="text-danger">*</span></label>
                                    <input type="text" name="nro_factura" id="nro_factura" class="form-control" maxlength="80" value="{{ old('nro_factura', $purchase->nro_factura ?? '') }}" required>
                                </div>
                                <div class="form-group col-md-4">
                                    <label for="nro_control">Nro. de control <span class="text-muted font-weight-normal">(opcional)</span></label>
                                    <input type="text" name="nro_control" id="nro_control" class="form-control" maxlength="80" value="{{ old('nro_control', $purchase->nro_control ?? '') }}">
                                </div>
                                <div class="form-group col-md-5">
                                    <label for="tipo_compra">Origen de la compra <span class="text-danger">*</span></label>
                                    <select name="tipo_compra" id="tipo_compra" class="form-control" required>
                                        <option value="nacional" {{ old('tipo_compra', $purchase->tipo_compra ?? 'nacional') === 'nacional' ? 'selected' : '' }}>Nacional</option>
                                        <option value="internacional" {{ old('tipo_compra', $purchase->tipo_compra ?? '') === 'internacional' ? 'selected' : '' }}>Internacional</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-3">
                                    <label for="moneda">Moneda de factura <span class="text-danger">*</span></label>
                                    <input type="text" name="moneda" id="moneda" class="form-control" maxlength="10" value="{{ old('moneda', $purchase->moneda ?? 'USD') }}" placeholder="USD / VES / EUR" required>
                                </div>
                                <div class="form-group col-md-4">
                                    <label for="observacion">Observación <span class="text-muted font-weight-normal">(opcional)</span></label>
                                    <input type="text" name="observacion" id="observacion" class="form-control" maxlength="2000" value="{{ old('observacion', $purchase->observacion ?? '') }}" placeholder="Notas de esta compra">
                                </div>
                            </div>

                            <hr>
                            <div class="d-flex justify-content-between align-items-center flex-wrap mb-2">
                                <div>
                                    <h5 class="font-weight-bold mb-1">Productos</h5>
                                    <small class="text-muted">Busca un producto o crea uno nuevo sin cerrar ni perder esta compra.</small>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-success mt-2 mt-md-0" data-toggle="modal" data-target="#product-modal">
                                    <i class="fas fa-plus mr-1"></i> Crear producto nuevo
                                </button>
                            </div>
                            <div class="row align-items-end">
                                <div class="form-group col-md-9 mb-2">
                                    <label for="product-search" class="sr-only">Buscar producto</label>
                                    <select id="product-search" class="form-control" style="width: 100%"></select>
                                </div>
                                <div class="form-group col-md-3 mb-2">
                                    <button type="button" id="add-product-button" class="btn btn-primary btn-block"><i class="fas fa-plus mr-1"></i> Añadir</button>
                                </div>
                            </div>
                            <div class="table-responsive mt-3">
                                <table class="table table-sm table-bordered" id="purchase-items">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Producto</th>
                                            <th style="width: 120px">Cantidad</th>
                                            <th style="width: 130px">Unid./caja</th>
                                            <th style="width: 150px">Costo unitario</th>
                                            <th style="width: 45px"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="purchase-items-body">
                                        <tr id="empty-items-row"><td colspan="5" class="text-center text-muted py-4">Aún no has añadido productos.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="small text-muted">El costo unitario es opcional y se guarda como referencia de compra.</div>
                        </div>
                        <div class="card-footer d-flex justify-content-between align-items-center flex-wrap">
                            <span class="text-muted small"><i class="fas fa-info-circle mr-1"></i> La compra quedará pendiente hasta confirmar su recepción.</span>
                            <button type="submit" class="btn btn-success mt-2 mt-md-0">
                                <i class="fas fa-save mr-1"></i>{{ isset($purchase) && $purchase ? 'Guardar cambios' : 'Registrar compra' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card purchase-card">
                    <div class="card-header">
                        <h3 class="card-title font-weight-bold"><i class="fas fa-address-book text-primary mr-2"></i>Gestión de proveedores</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-sm mb-0">
                                <thead>
                                    <tr><th>Proveedor</th><th>Estado</th><th></th></tr>
                                </thead>
                                <tbody id="supplier-list"></tbody>
                            </table>
                        </div>
                        <div id="no-suppliers" class="text-muted text-center p-3 d-none">Todavía no hay proveedores.</div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="modal fade" id="supplier-modal" tabindex="-1" role="dialog" aria-labelledby="supplier-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <form id="supplier-form">
                    <div class="modal-header">
                        <h5 class="modal-title" id="supplier-modal-title">Nuevo proveedor</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="supplier-id">
                        <input type="hidden" id="supplier-active" value="1">
                        <div class="row">
                            <div class="form-group col-md-8">
                                <label for="supplier-name">Razón social / nombre <span class="text-danger">*</span></label>
                                <input id="supplier-name" class="form-control" maxlength="150" required>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="supplier-rif">RIF / identificación</label>
                                <input id="supplier-rif" class="form-control" maxlength="30">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="supplier-phone">Teléfono</label>
                                <input id="supplier-phone" class="form-control" maxlength="40">
                            </div>
                            <div class="form-group col-md-8">
                                <label for="supplier-email">Correo electrónico</label>
                                <input id="supplier-email" type="email" class="form-control" maxlength="150">
                            </div>
                            <div class="form-group col-12 mb-0">
                                <label for="supplier-address">Dirección</label>
                                <textarea id="supplier-address" class="form-control" rows="2" maxlength="500"></textarea>
                            </div>
                        </div>
                        <div id="supplier-error" class="alert alert-danger d-none mt-3 mb-0"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Guardar proveedor</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="product-modal" tabindex="-1" role="dialog" aria-labelledby="product-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <form id="new-product-form">
                    <div class="modal-header">
                        <h5 class="modal-title" id="product-modal-title">Añadir producto a esta compra</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info py-2"><i class="fas fa-lightbulb mr-1"></i> El producto se creará en el inventario al registrar la compra. Los demás datos del formulario se conservan.</div>
                        <div class="row">
                            <div class="form-group col-md-4">
                                <label for="new-CODIGO">Código <span class="text-danger">*</span></label>
                                <input id="new-CODIGO" class="form-control" maxlength="30" required>
                            </div>
                            <div class="form-group col-md-8">
                                <label for="new-DESCR">Descripción <span class="text-danger">*</span></label>
                                <input id="new-DESCR" class="form-control" maxlength="200" required>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="new-ALTERNO">Código alterno</label>
                                <input id="new-ALTERNO" class="form-control" maxlength="30">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="new-DUNIMEDD">Unidad de medida</label>
                                <input id="new-DUNIMEDD" class="form-control" maxlength="200" placeholder="Ej. Unidad">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="new-CGRUPO">Grupo</label>
                                <select id="new-CGRUPO" class="form-control">
                                    <option value="">Sin grupo</option>
                                    @foreach ($grupos as $grupo)
                                        <option value="{{ $grupo->CGRUPO }}">{{ $grupo->DGRUPO }} ({{ $grupo->CGRUPO }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-3">
                                <label for="new-IMPUEST">Impuesto %</label>
                                <input id="new-IMPUEST" type="number" min="0" step="0.01" class="form-control">
                            </div>
                            <div class="form-group col-md-3">
                                <label for="new-BASE1">Precio base 1</label>
                                <input id="new-BASE1" type="number" min="0" step="0.001" class="form-control">
                            </div>
                            <div class="form-group col-md-3">
                                <label for="new-BASE2">Precio base 2</label>
                                <input id="new-BASE2" type="number" min="0" step="0.001" class="form-control">
                            </div>
                            <div class="form-group col-md-3">
                                <label for="new-SMIN">Stock mínimo</label>
                                <input id="new-SMIN" type="number" min="0" step="0.001" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success"><i class="fas fa-plus mr-1"></i> Añadir a la compra</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        (function ($) {
            const supplierUrl = @json(route('admin.compras.proveedores.store'));
            const supplierUpdateUrl = @json(url('/admin/compras/proveedores'));
            const searchUrl = @json(route('admin.compras.productos.buscar'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            let suppliers = @json($proveedores);
            let supplierRequestPending = false;
            let items = (@json(old('items', $formItems ?? [])) || []).map(function (item) {
                return {
                    nuevo: item.nuevo === true || item.nuevo === 1 || item.nuevo === '1',
                    codigo: item.codigo || '',
                    descripcion: item.descripcion || item.text || '',
                    text: item.text || '',
                    producto: item.producto || {},
                    cantidad: item.cantidad || 1,
                    unidades_caja: item.unidades_caja || '',
                    costo_unitario: item.costo_unitario == null ? '' : item.costo_unitario
                };
            });

            function renderSuppliers() {
                const list = document.getElementById('supplier-list');
                const selector = document.getElementById('proveedor_id');
                const selected = selector.value;
                list.replaceChildren();
                selector.innerHTML = '<option value="">Selecciona un proveedor</option>';

                suppliers.forEach(function (supplier) {
                    if (supplier.activo || String(supplier.id) === String(selected)) {
                        const option = new Option(
                            supplier.nombre + (supplier.rif ? ' · ' + supplier.rif : ''),
                            supplier.id,
                            false,
                            String(supplier.id) === String(selected)
                        );
                        selector.add(option);
                    }

                    const row = document.createElement('tr');
                    const name = document.createElement('td');
                    name.textContent = supplier.nombre;
                    if (supplier.rif) {
                        const rif = document.createElement('div');
                        rif.className = 'small text-muted';
                        rif.textContent = supplier.rif;
                        name.appendChild(rif);
                    }
                    const status = document.createElement('td');
                    const badge = document.createElement('span');
                    badge.className = 'badge badge-' + (supplier.activo ? 'success' : 'secondary');
                    badge.textContent = supplier.activo ? 'Activo' : 'Inactivo';
                    status.appendChild(badge);
                    const actions = document.createElement('td');
                    actions.className = 'supplier-actions';
                    const edit = document.createElement('button');
                    edit.type = 'button';
                    edit.className = 'btn btn-xs btn-outline-primary mr-1';
                    edit.title = 'Editar proveedor';
                    edit.innerHTML = '<i class="fas fa-pen"></i>';
                    edit.addEventListener('click', function () { editSupplier(supplier); });
                    const toggle = document.createElement('button');
                    toggle.type = 'button';
                    toggle.className = 'btn btn-xs btn-outline-' + (supplier.activo ? 'secondary' : 'success');
                    toggle.title = supplier.activo ? 'Desactivar proveedor' : 'Activar proveedor';
                    toggle.innerHTML = '<i class="fas fa-' + (supplier.activo ? 'ban' : 'check') + '"></i>';
                    toggle.addEventListener('click', function () {
                        saveSupplier(Object.assign({}, supplier, {activo: !supplier.activo}), true);
                    });
                    actions.append(edit, toggle);
                    row.append(name, status, actions);
                    list.appendChild(row);
                });

                document.getElementById('no-suppliers').classList.toggle('d-none', suppliers.length > 0);
                if (selected) {
                    selector.value = selected;
                    $(selector).trigger('change');
                }
            }

            function editSupplier(supplier) {
                document.getElementById('supplier-id').value = supplier.id;
                document.getElementById('supplier-name').value = supplier.nombre || '';
                document.getElementById('supplier-rif').value = supplier.rif || '';
                document.getElementById('supplier-phone').value = supplier.telefono || '';
                document.getElementById('supplier-email').value = supplier.email || '';
                document.getElementById('supplier-address').value = supplier.direccion || '';
                document.getElementById('supplier-active').value = supplier.activo ? '1' : '0';
                document.getElementById('supplier-modal-title').textContent = 'Editar proveedor';
                document.getElementById('supplier-error').classList.add('d-none');
                $('#supplier-modal').modal('show');
            }

            async function saveSupplier(data, silent) {
                if (supplierRequestPending) return;
                supplierRequestPending = true;
                const isUpdate = Boolean(data.id);
                const saveButton = document.querySelector('#supplier-form button[type="submit"]');
                const payload = {
                    nombre: data.nombre,
                    rif: data.rif || '',
                    telefono: data.telefono || '',
                    email: data.email || '',
                    direccion: data.direccion || '',
                    activo: data.activo === undefined ? true : Boolean(Number(data.activo))
                };
                saveButton.disabled = true;
                try {
                    const response = await fetch(isUpdate ? supplierUpdateUrl + '/' + data.id : supplierUrl, {
                        method: isUpdate ? 'PUT' : 'POST',
                        headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken},
                        body: JSON.stringify(payload)
                    });
                    const result = await response.json();
                    if (!response.ok) {
                        const message = result.message || Object.values(result.errors || {}).flat().join(' ');
                        if (!silent) {
                            const error = document.getElementById('supplier-error');
                            error.textContent = message || 'No se pudo guardar el proveedor.';
                            error.classList.remove('d-none');
                        } else {
                            window.alert(message || 'No se pudo actualizar el proveedor.');
                        }
                        return;
                    }

                    const supplier = result.proveedor;
                    const index = suppliers.findIndex(function (entry) { return String(entry.id) === String(supplier.id); });
                    if (index >= 0) suppliers[index] = supplier;
                    else suppliers.push(supplier);
                    renderSuppliers();

                    if (!isUpdate) {
                        document.getElementById('proveedor_id').value = supplier.id;
                        $('#proveedor_id').trigger('change');
                    }
                    if (!silent) $('#supplier-modal').modal('hide');
                } catch (error) {
                    const message = 'No se pudo comunicar con el servidor. Intenta nuevamente.';
                    if (!silent) {
                        const errorBox = document.getElementById('supplier-error');
                        errorBox.textContent = message;
                        errorBox.classList.remove('d-none');
                    } else {
                        window.alert(message);
                    }
                } finally {
                    supplierRequestPending = false;
                    saveButton.disabled = false;
                }
            }

            function hiddenInput(name, value) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value === undefined || value === null ? '' : value;
                return input;
            }

            function renderItems() {
                const body = document.getElementById('purchase-items-body');
                body.replaceChildren();

                if (!items.length) {
                    const row = document.createElement('tr');
                    const cell = document.createElement('td');
                    cell.colSpan = 5;
                    cell.className = 'text-center text-muted py-4';
                    cell.textContent = 'Aún no has añadido productos.';
                    row.appendChild(cell);
                    body.appendChild(row);
                    return;
                }

                items.forEach(function (item, index) {
                    const row = document.createElement('tr');
                    const productCell = document.createElement('td');
                    const productCode = item.nuevo ? item.producto.CODIGO : (item.codigo || item.id);
                    const productDescription = item.nuevo ? item.producto.DESCR : (item.descripcion || item.text);
                    const title = document.createElement('strong');
                    title.textContent = productDescription || productCode;
                    productCell.appendChild(title);
                    const code = document.createElement('div');
                    code.className = 'small text-muted';
                    code.textContent = productCode;
                    productCell.appendChild(code);
                    if (item.nuevo) {
                        const badge = document.createElement('span');
                        badge.className = 'badge badge-info mt-1';
                        badge.textContent = 'Nuevo producto';
                        productCell.appendChild(badge);
                        Object.keys(item.producto).forEach(function (field) {
                            productCell.appendChild(hiddenInput('items[' + index + '][producto][' + field + ']', item.producto[field]));
                        });
                    } else {
                        productCell.appendChild(hiddenInput('items[' + index + '][codigo]', item.codigo));
                        productCell.appendChild(hiddenInput('items[' + index + '][descripcion]', item.descripcion));
                    }
                    productCell.appendChild(hiddenInput('items[' + index + '][nuevo]', item.nuevo ? 1 : 0));
                    row.appendChild(productCell);

                    function addNumericCell(property, label, step, minimum, required) {
                        const cell = document.createElement('td');
                        const input = document.createElement('input');
                        input.type = 'number';
                        input.className = 'form-control form-control-sm';
                        input.name = 'items[' + index + '][' + property + ']';
                        input.setAttribute('aria-label', label);
                        input.step = step;
                        input.min = minimum;
                        input.value = item[property] === undefined ? '' : item[property];
                        input.required = Boolean(required);
                        input.addEventListener('input', function () { item[property] = input.value; });
                        cell.appendChild(input);
                        row.appendChild(cell);
                    }

                    addNumericCell('cantidad', 'Cantidad', '1', '1', true);
                    addNumericCell('unidades_caja', 'Unidades por caja', '1', '1');
                    addNumericCell('costo_unitario', 'Costo unitario', '0.0001', '0');

                    const removeCell = document.createElement('td');
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'btn btn-sm btn-outline-danger';
                    remove.title = 'Quitar producto';
                    remove.innerHTML = '<i class="fas fa-times"></i>';
                    remove.addEventListener('click', function () {
                        items.splice(index, 1);
                        renderItems();
                    });
                    removeCell.appendChild(remove);
                    row.appendChild(removeCell);
                    body.appendChild(row);
                });
            }

            function addExistingProduct(product) {
                const label = String(product.text || '');
                const separator = label.indexOf(' — ');
                const codigo = product.codigo || product.id || (separator >= 0 ? label.substring(0, separator) : '');
                const descripcion = product.descripcion
                    || (separator >= 0 ? label.substring(separator + 3) : label)
                    || codigo;

                items.push({
                    nuevo: false,
                    codigo: codigo,
                    descripcion: descripcion,
                    cantidad: 1,
                    unidades_caja: product.unipaq == null ? '' : product.unipaq,
                    costo_unitario: product.ultimo == null ? '' : product.ultimo
                });
                renderItems();
            }

            $('#product-search').select2({
                theme: 'bootstrap4',
                placeholder: 'Buscar por código o descripción',
                minimumInputLength: 1,
                allowClear: true,
                ajax: {
                    url: searchUrl,
                    dataType: 'json',
                    delay: 700,
                    data: function (params) { return {q: params.term}; },
                    processResults: function (data) { return data; },
                    cache: true
                }
            });

            $('#proveedor_id').select2({
                theme: 'bootstrap4',
                placeholder: 'Busca o selecciona un proveedor',
                allowClear: true,
                width: '100%'
            });

            document.getElementById('add-product-button').addEventListener('click', function () {
                const selection = $('#product-search').select2('data')[0];
                if (selection) addExistingProduct(selection);
                else return;
                $('#product-search').val(null).trigger('change');
            });

            document.getElementById('new-product-form').addEventListener('submit', function (event) {
                event.preventDefault();
                const product = {};
                ['CODIGO', 'DESCR', 'ALTERNO', 'DUNIMEDD', 'CGRUPO', 'IMPUEST', 'BASE1', 'BASE2', 'SMIN'].forEach(function (field) {
                    product[field] = document.getElementById('new-' + field).value.trim();
                });
                product.APLICDES = 0;
                items.push({
                    nuevo: true,
                    producto: product,
                    cantidad: 1,
                    unidades_caja: '',
                    costo_unitario: ''
                });
                renderItems();
                this.reset();
                $('#product-modal').modal('hide');
            });

            document.getElementById('supplier-form').addEventListener('submit', function (event) {
                event.preventDefault();
                saveSupplier({
                    id: document.getElementById('supplier-id').value,
                    nombre: document.getElementById('supplier-name').value.trim(),
                    rif: document.getElementById('supplier-rif').value.trim(),
                    telefono: document.getElementById('supplier-phone').value.trim(),
                    email: document.getElementById('supplier-email').value.trim(),
                    direccion: document.getElementById('supplier-address').value.trim(),
                    activo: document.getElementById('supplier-active').value === '1'
                }, false);
            });

            $('#supplier-modal').on('show.bs.modal', function () {
                if (!document.getElementById('supplier-id').value) {
                    document.getElementById('supplier-form').reset();
                    document.getElementById('supplier-active').value = '1';
                    document.getElementById('supplier-modal-title').textContent = 'Nuevo proveedor';
                    document.getElementById('supplier-error').classList.add('d-none');
                }
            });
            $('#supplier-modal').on('hidden.bs.modal', function () {
                document.getElementById('supplier-id').value = '';
            });

            document.getElementById('purchase-form').addEventListener('submit', function (event) {
                if (!items.length) {
                    event.preventDefault();
                    window.alert('Añade al menos un producto a la compra.');
                }
            });

            renderSuppliers();
            renderItems();
        })(jQuery);
    </script>
@endsection
