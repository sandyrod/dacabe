@php
    $values = old() ?: (isset($cliente) ? (array) $cliente : []);
    $textFields = [
        'NOMBRE' => 'Nombre / Razón social',
        'RIF' => 'RIF',
        'CODCLI' => 'Código de cliente',
        'TELEFONO' => 'Teléfono',
        'CELULAR' => 'Celular',
        'EMAIL' => 'Correo electrónico',
        'DIRECCION' => 'Dirección',
        'DIRECCION2' => 'Dirección adicional',
        'CONTACTO' => 'Persona de contacto',
        'CEDULA' => 'Cédula',
        'NIT' => 'NIT',
        'OBSERV' => 'Observaciones',
    ];
    $maxLengths = [
        'NOMBRE' => 200,
        'RIF' => 15,
        'CODCLI' => 8,
        'TELEFONO' => 15,
        'CELULAR' => 15,
        'EMAIL' => 50,
        'DIRECCION' => 200,
        'DIRECCION2' => 50,
        'CONTACTO' => 50,
        'CEDULA' => 10,
        'NIT' => 15,
        'OBSERV' => 100,
    ];
@endphp

<div class="row">
    @foreach($textFields as $field => $label)
        @php
            $readonly = !$creating && $field === 'CODCLI';
            $wide = in_array($field, ['NOMBRE', 'DIRECCION', 'DIRECCION2', 'OBSERV'], true);
        @endphp
        <div class="{{ $wide ? 'col-md-6' : 'col-md-3' }}">
            <div class="form-group">
                <label for="{{ $field }}">{{ $label }}@if($field === 'NOMBRE' || $field === 'RIF') <span class="text-danger">*</span>@endif</label>
                <input type="{{ $field === 'EMAIL' ? 'email' : 'text' }}" id="{{ $field }}" name="{{ $field }}" value="{{ $values[$field] ?? '' }}"
                    class="form-control @error($field) is-invalid @enderror"
                    maxlength="{{ $maxLengths[$field] }}"
                    @if($field === 'NOMBRE' || $field === 'RIF') required @endif
                    @if($readonly) readonly @endif>
                @if($readonly)
                    <small class="form-text text-muted">No se modifica para conservar el historial asociado.</small>
                @endif
                @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    @endforeach

    <div class="col-md-3">
        <div class="form-group">
            <label for="DESZONA">Zona</label>
            <select id="DESZONA" name="DESZONA" class="form-control">
                <option value="">Seleccione una zona</option>
                @foreach($zonas as $zona)
                    <option value="{{ $zona }}" {{ (string) ($values['DESZONA'] ?? '') === (string) $zona ? 'selected' : '' }}>
                        {{ $zona }}
                    </option>
                @endforeach
            </select>
            @error('DESZONA')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="col-md-3">
        <div class="form-group">
            <label for="ACTIVO">Estado</label>
            <select id="ACTIVO" name="ACTIVO" class="form-control" required>
                <option value="1" {{ (string) ($values['ACTIVO'] ?? 1) === '1' ? 'selected' : '' }}>Activo</option>
                <option value="0" {{ (string) ($values['ACTIVO'] ?? 1) === '0' ? 'selected' : '' }}>Inactivo</option>
            </select>
        </div>
    </div>
    <div class="col-md-3">
        <div class="form-group">
            <label for="CLIAGERET">Agente de retención</label>
            <select id="CLIAGERET" name="CLIAGERET" class="form-control" required>
                <option value="0" {{ (string) ($values['CLIAGERET'] ?? 0) === '0' ? 'selected' : '' }}>No</option>
                <option value="1" {{ (string) ($values['CLIAGERET'] ?? 0) === '1' ? 'selected' : '' }}>Sí</option>
            </select>
        </div>
    </div>
</div>
