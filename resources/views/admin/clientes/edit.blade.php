@extends('layouts.app')

@section('titulo', config('app.name', 'Laravel') . ' - Editar cliente')
@section('titulo_header', 'Editar cliente')
@section('subtitulo_header', $cliente->NOMBRE)

@section('content')
<div class="container-fluid">
    @include('layouts.partials.errors')
    <div class="card card-primary card-outline">
        <form method="POST" action="{{ route('admin.clientes.update', $cliente->RIF) }}">
            @csrf
            @method('PUT')
            @if($rifFoto)
                <div class="card-body border-bottom">
                    <label>Imagen del RIF adjuntada por el vendedor</label>
                    <div>
                        <a href="{{ asset('storage/products/' . $rifFoto) }}" target="_blank" rel="noopener">
                            <img src="{{ asset('storage/products/' . $rifFoto) }}" alt="Imagen del RIF del cliente"
                                class="img-thumbnail" style="max-width: 100%; max-height: 360px;">
                        </a>
                    </div>
                </div>
            @endif
            <div class="card-body">
                @include('admin.clientes.form', ['creating' => false])
            </div>
            <div class="card-footer d-flex justify-content-between">
                <a href="{{ route('admin.clientes.index') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar cambios</button>
            </div>
        </form>
    </div>
</div>
@endsection
