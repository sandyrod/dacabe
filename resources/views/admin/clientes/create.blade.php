@extends('layouts.app')

@section('titulo', config('app.name', 'Laravel') . ' - Nuevo cliente')
@section('titulo_header', 'Nuevo cliente')
@section('subtitulo_header', 'Registre los datos del cliente')

@section('content')
<div class="container-fluid">
    @include('layouts.partials.errors')
    <div class="card card-primary card-outline">
        <form method="POST" action="{{ route('admin.clientes.store') }}">
            @csrf
            <div class="card-body">
                @include('admin.clientes.form', ['creating' => true])
            </div>
            <div class="card-footer d-flex justify-content-between">
                <a href="{{ route('admin.clientes.index') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Crear cliente</button>
            </div>
        </form>
    </div>
</div>
@endsection
