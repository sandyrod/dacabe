@extends('layouts.app')

@section('titulo', config('app.name', 'Laravel') . ' - Nuevo cliente')
@section('titulo_header', 'Nuevo cliente')
@section('subtitulo_header', 'Registre los datos del cliente')

@section('content')
<div class="container-fluid">
    @include('layouts.partials.errors')
    @if(!empty($fromOrder))
        <div class="alert alert-warning d-flex align-items-start" role="status">
            <i class="fas fa-user-check mt-1 mr-2" aria-hidden="true"></i>
            <div>
                <strong>Cliente nuevo reportado por un vendedor</strong>
                <div>Los datos vienen del pedido #{{ $pedido->id }}. Revísalos y complétalos antes de registrar al cliente.</div>
            </div>
        </div>
    @endif
    @if(!empty($fromOrder) && !empty($pedido->rif_foto))
        <div class="card card-primary card-outline mb-3">
            <div class="card-body">
                <label>Imagen del RIF adjuntada por el vendedor</label>
                <div>
                    <a href="{{ asset('storage/products/' . $pedido->rif_foto) }}" target="_blank" rel="noopener">
                        <img src="{{ asset('storage/products/' . $pedido->rif_foto) }}" alt="Imagen del RIF del cliente"
                            class="img-thumbnail" style="max-width: 100%; max-height: 360px;">
                    </a>
                </div>
            </div>
        </div>
    @endif
    <div class="card card-primary card-outline">
        <form method="POST" action="{{ route('admin.clientes.store') }}">
            @csrf
            <div class="card-body">
                @include('admin.clientes.form', ['creating' => true])
            </div>
            <div class="card-footer d-flex justify-content-between">
                <a href="{{ !empty($fromOrder) ? route('manager.dashboard') : route('admin.clientes.index') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Crear cliente</button>
            </div>
        </form>
    </div>
</div>
@endsection
