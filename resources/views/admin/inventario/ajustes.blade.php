@extends('layouts.app')

@section('titulo', 'Ajustes y movimientos de inventario')
@section('titulo_header', 'Ajustes y movimientos de inventario')
@section('subtitulo_header', 'Existencias por ubicación y seguimiento de cambios')

@section('content')
    <div class="container-fluid">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('info'))
            <div class="alert alert-info">{{ session('info') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="card card-outline card-info">
            <div class="card-header p-0">
                <h3 class="card-title w-100 mb-0">
                    <button class="btn btn-link btn-block text-left collapsed" type="button"
                        data-toggle="collapse" data-target="#historialMovimientos"
                        aria-expanded="false" aria-controls="historialMovimientos">
                        <i class="fas fa-history mr-2"></i>Historial y reporte de movimientos
                        <i class="fas fa-chevron-down float-right mt-1"></i>
                    </button>
                </h3>
            </div>
            <div id="historialMovimientos" class="collapse">
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-6 col-lg-3">
                            <div class="small-box bg-info">
                                <div class="inner"><h3>{{ number_format((int) $stats->total_movimientos) }}</h3><p>Movimientos filtrados</p></div>
                                <div class="icon"><i class="fas fa-exchange-alt"></i></div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="small-box bg-success">
                                <div class="inner"><h3>{{ number_format((int) $stats->aumentos) }}</h3><p>Aumentos</p></div>
                                <div class="icon"><i class="fas fa-arrow-up"></i></div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="small-box bg-warning">
                                <div class="inner"><h3>{{ number_format((int) $stats->disminuciones) }}</h3><p>Disminuciones</p></div>
                                <div class="icon"><i class="fas fa-arrow-down"></i></div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="small-box bg-secondary">
                                <div class="inner"><h3>{{ number_format((float) $stats->variacion_neta, 3, ',', '.') }}</h3><p>Variación neta</p></div>
                                <div class="icon"><i class="fas fa-chart-line"></i></div>
                            </div>
                        </div>
                    </div>

                <form method="GET" action="{{ route('admin.inventario.ajustes.index') }}" class="row align-items-end">
                    <div class="form-group col-lg-3 col-md-6">
                        <label for="hist_producto">Producto</label>
                        <input id="hist_producto" type="search" name="hist_producto" class="form-control"
                            value="{{ request('hist_producto') }}" placeholder="Código o descripción">
                    </div>
                    <div class="form-group col-lg-2 col-md-6">
                        <label for="hist_cdepos">Ubicación</label>
                        <select id="hist_cdepos" name="hist_cdepos" class="form-control">
                            <option value="">Todas</option>
                            @foreach ($depositos as $deposito)
                                <option value="{{ $deposito->CDEPOS }}" {{ request('hist_cdepos') == $deposito->CDEPOS ? 'selected' : '' }}>
                                    {{ $deposito->DDEPOS }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-lg-2 col-md-6">
                        <label for="hist_operacion">Tipo de operación</label>
                        <select id="hist_operacion" name="hist_operacion" class="form-control">
                            <option value="">Todas</option>
                            @foreach (['establecer' => 'Establecer existencia', 'aumentar' => 'Aumentar existencia', 'disminuir' => 'Disminuir existencia', 'cero' => 'Llevar existencia a cero', 'ajustar_reserva' => 'Ajustar reserva'] as $value => $label)
                                <option value="{{ $value }}" {{ request('hist_operacion') === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-lg-2 col-md-6">
                        <label for="hist_responsable">Responsable</label>
                        <input id="hist_responsable" type="search" name="hist_responsable" class="form-control"
                            value="{{ request('hist_responsable') }}" placeholder="Nombre o correo">
                    </div>
                    <div class="form-group col-lg-3 col-md-6">
                        <label for="hist_concepto">Concepto</label>
                        <input id="hist_concepto" type="search" name="hist_concepto" class="form-control"
                            value="{{ request('hist_concepto') }}">
                    </div>
                    <div class="form-group col-md-3">
                        <label for="fecha_inicio">Desde</label>
                        <input id="fecha_inicio" type="date" name="fecha_inicio" class="form-control" value="{{ request('fecha_inicio') }}">
                    </div>
                    <div class="form-group col-md-3">
                        <label for="fecha_fin">Hasta</label>
                        <input id="fecha_fin" type="date" name="fecha_fin" class="form-control" value="{{ request('fecha_fin') }}">
                    </div>
                    <div class="form-group col-md-6">
                        <button type="submit" class="btn btn-info"><i class="fas fa-filter mr-1"></i>Aplicar filtros</button>
                        <a href="{{ route('admin.inventario.ajustes.index', ['cdepos' => $selectedDeposito]) }}" class="btn btn-default">Limpiar filtros</a>
                    </div>
                </form>

                <div class="table-responsive mt-3">
                    <table class="table table-sm table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Fecha y hora</th>
                                <th>Producto</th>
                                <th>Ubicación</th>
                                <th>Operación / concepto</th>
                                <th class="text-right">Existencia anterior</th>
                                <th class="text-right">Variación (stock/reserva)</th>
                                <th class="text-right">Existencia nueva</th>
                                <th class="text-right">Reserva anterior</th>
                                <th class="text-right">Reserva nueva</th>
                                <th>Responsable</th>
                                <th>Observaciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($movimientos as $movimiento)
                                <tr>
                                    <td class="text-nowrap">{{ $movimiento->created_at ? \Carbon\Carbon::parse($movimiento->created_at)->format('d/m/Y H:i:s') : '' }}</td>
                                    <td><strong>{{ $movimiento->codigo }}</strong><br>{{ $movimiento->descripcion }}</td>
                                    <td>{{ $movimiento->deposito_nombre ?? $movimiento->cdepos }}</td>
                                    <td>{{ ucfirst($movimiento->operacion) }}<br><small>{{ $movimiento->concepto }}</small></td>
                                    <td class="text-right">{{ number_format((float) $movimiento->existencia_anterior, 3, ',', '.') }}</td>
                                    <td class="text-right {{ $movimiento->cantidad_delta >= 0 ? 'text-success' : 'text-danger' }}">
                                        {{ $movimiento->cantidad_delta > 0 ? '+' : '' }}{{ number_format((float) $movimiento->cantidad_delta, 3, ',', '.') }}
                                    </td>
                                    <td class="text-right font-weight-bold">{{ number_format((float) $movimiento->existencia_nueva, 3, ',', '.') }}</td>
                                    <td class="text-right">{{ ($movimiento->reserva_anterior ?? null) !== null ? number_format((float) $movimiento->reserva_anterior, 3, ',', '.') : '—' }}</td>
                                    <td class="text-right">{{ ($movimiento->reserva_nueva ?? null) !== null ? number_format((float) $movimiento->reserva_nueva, 3, ',', '.') : '—' }}</td>
                                    <td>{{ $movimiento->responsable_nombre }}<br><small>{{ $movimiento->responsable_email }}</small></td>
                                    <td>{{ $movimiento->observaciones ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="11" class="text-center text-muted">No hay movimientos que coincidan con los filtros.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $movimientos->links() }}
                </div>
            </div>
        </div>

        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-boxes mr-2"></i>Existencias por ubicación</h3>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('admin.inventario.ajustes.index') }}" class="row align-items-end mb-3">
                    <div class="col-md-4">
                        <label for="cdepos">Ubicación</label>
                        <select id="cdepos" name="cdepos" class="form-control" required>
                            @foreach ($depositos as $deposito)
                                <option value="{{ $deposito->CDEPOS }}" {{ (string) $selectedDeposito === (string) $deposito->CDEPOS ? 'selected' : '' }}>
                                    {{ $deposito->DDEPOS }} ({{ $deposito->CDEPOS }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label for="buscar_producto">Producto</label>
                        <input id="buscar_producto" type="search" name="buscar_producto" class="form-control"
                            value="{{ request('buscar_producto') }}" placeholder="Código o descripción">
                    </div>
                    <div class="col-md-3 mt-2 mt-md-0">
                        <button class="btn btn-primary" type="submit"><i class="fas fa-search mr-1"></i>Buscar</button>
                        <a class="btn btn-default" href="{{ route('admin.inventario.ajustes.index', ['cdepos' => $selectedDeposito]) }}">Limpiar</a>
                    </div>
                </form>

                @if ($depositos->isEmpty())
                    <div class="alert alert-warning mb-0">No hay ubicaciones configuradas.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover table-striped">
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Producto</th>
                                    <th class="text-right">Físico</th>
                                    <th class="text-right">Reservado</th>
                                    <th class="text-right">Disponible</th>
                                    <th class="text-center">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($productos as $producto)
                                    <tr>
                                        <td>{{ $producto->CODIGO }}</td>
                                        <td>{{ $producto->DESCR }}</td>
                                        <td class="text-right font-weight-bold">{{ number_format((float) $producto->existencia, 3, ',', '.') }}</td>
                                        <td class="text-right text-warning">{{ number_format((float) $producto->reserva, 3, ',', '.') }}</td>
                                        <td class="text-right font-weight-bold {{ $producto->disponible < 0 ? 'text-danger' : 'text-success' }}">{{ number_format((float) $producto->disponible, 3, ',', '.') }}</td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-primary js-ajustar-stock"
                                                data-codigo="{{ $producto->CODIGO }}"
                                                data-descripcion="{{ $producto->DESCR }}"
                                                data-stock="{{ $producto->existencia }}"
                                                data-reserva="{{ $producto->reserva }}"
                                                data-disponible="{{ $producto->disponible }}"
                                                data-toggle="modal" data-target="#ajusteModal">
                                                <i class="fas fa-edit mr-1"></i>Ajustar
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted">No se encontraron productos.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    {{ $productos->appends(request()->except('page', 'hist_page'))->links() }}
                @endif
            </div>
        </div>
    </div>

    <div class="modal fade" id="ajusteModal" tabindex="-1" role="dialog" aria-labelledby="ajusteModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form method="POST" action="{{ route('admin.inventario.ajustes.store') }}">
                @csrf
                <input type="hidden" name="codigo" id="ajuste_codigo">
                <input type="hidden" name="cdepos" value="{{ $selectedDeposito }}">
                <input type="hidden" name="buscar_producto" value="{{ request('buscar_producto') }}">
                <input type="hidden" name="page" value="{{ request('page', 1) }}">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="ajusteModalLabel">Ajustar existencia</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-1"><strong id="ajuste_producto"></strong></p>
                        <p class="mb-1">Existencia física: <strong id="ajuste_stock"></strong></p>
                        <p class="mb-1">Reserva actual: <strong id="ajuste_reserva_actual"></strong></p>
                        <p>Disponible: <strong id="ajuste_disponible"></strong></p>
                        <div class="form-group">
                            <label for="ajuste_operacion">Operación</label>
                            <select class="form-control" name="operacion" id="ajuste_operacion" required>
                                <option value="establecer">Establecer existencia en</option>
                                <option value="aumentar">Aumentar en</option>
                                <option value="disminuir">Disminuir en</option>
                                <option value="cero">Llevar a cero</option>
                                <option value="ajustar_reserva">Establecer reserva en</option>
                            </select>
                        </div>
                        <div class="form-group" id="ajuste_cantidad_group">
                            <label for="ajuste_cantidad" id="ajuste_cantidad_label">Cantidad final</label>
                            <input type="number" step="0.001" min="0" max="999999999.999" class="form-control"
                                name="cantidad" id="ajuste_cantidad">
                            <small class="form-text text-muted" id="ajuste_cantidad_help">La existencia no puede quedar por debajo de lo reservado.</small>
                        </div>
                        <div class="form-group">
                            <label for="ajuste_concepto">Concepto</label>
                            <input type="text" maxlength="150" class="form-control" name="concepto" id="ajuste_concepto" required>
                        </div>
                        <div class="form-group mb-0">
                            <label for="ajuste_observaciones">Observaciones</label>
                            <textarea class="form-control" name="observaciones" id="ajuste_observaciones" rows="3" maxlength="2000"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i>Guardar ajuste</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(function () {
            var labels = {
                establecer: 'Cantidad final',
                aumentar: 'Cantidad a aumentar',
                disminuir: 'Cantidad a disminuir',
                cero: 'Cantidad',
                ajustar_reserva: 'Reserva total nueva'
            };

            function updateAdjustmentForm() {
                var operation = $('#ajuste_operacion').val();
                var needsQuantity = operation !== 'cero';
                $('#ajuste_cantidad_group').toggle(needsQuantity);
                $('#ajuste_cantidad').prop('required', needsQuantity);
                $('#ajuste_cantidad').prop('min', ['establecer', 'ajustar_reserva'].indexOf(operation) !== -1 ? '0' : '0.001');
                $('#ajuste_cantidad').prop('max', operation === 'ajustar_reserva' ? $('#ajuste_stock').data('value') : '999999999.999');
                $('#ajuste_cantidad_label').text(labels[operation]);
                $('#ajuste_cantidad_help').text(operation === 'ajustar_reserva'
                    ? 'La reserva no puede superar la existencia física.'
                    : 'La existencia no puede quedar por debajo de lo reservado.');
            }

            $('.js-ajustar-stock').on('click', function () {
                var button = $(this);
                $('#ajuste_codigo').val(button.data('codigo'));
                $('#ajuste_producto').text(button.data('codigo') + ' - ' + button.data('descripcion'));
                $('#ajuste_stock').text(Number(button.data('stock')).toLocaleString('es-VE', { minimumFractionDigits: 0, maximumFractionDigits: 3 }));
                $('#ajuste_stock').data('value', button.data('stock'));
                $('#ajuste_reserva_actual').text(Number(button.data('reserva')).toLocaleString('es-VE', { minimumFractionDigits: 0, maximumFractionDigits: 3 }));
                $('#ajuste_disponible').text(Number(button.data('disponible')).toLocaleString('es-VE', { minimumFractionDigits: 0, maximumFractionDigits: 3 }));
                $('#ajuste_operacion').val('establecer');
                $('#ajuste_cantidad').val('');
                $('#ajuste_concepto').val('');
                $('#ajuste_observaciones').val('');
                updateAdjustmentForm();
            });

            $('#ajuste_operacion').on('change', updateAdjustmentForm);
            updateAdjustmentForm();

            var previousCode = @json(old('codigo'));
            if (previousCode) {
                var previousButton = $('.js-ajustar-stock').filter(function () {
                    return String($(this).data('codigo')) === String(previousCode);
                }).first();

                if (previousButton.length) {
                    previousButton.trigger('click');
                    $('#ajuste_operacion').val(@json(old('operacion', 'establecer')));
                    $('#ajuste_cantidad').val(@json(old('cantidad')));
                    $('#ajuste_concepto').val(@json(old('concepto')));
                    $('#ajuste_observaciones').val(@json(old('observaciones')));
                    updateAdjustmentForm();
                    $('#ajusteModal').modal('show');
                }
            }
        });
    </script>
@endsection
