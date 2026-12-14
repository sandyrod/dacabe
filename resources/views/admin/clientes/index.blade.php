@extends('layouts.app')

@section('titulo', config('app.name', 'Laravel') . ' - Clientes')
@section('titulo_header', 'Gestión de Clientes')
@section('subtitulo_header', 'Administre la información de clientes')

@section('content')
<div class="container-fluid">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-warning">{{ session('error') }}</div>
    @endif

    <div class="card card-primary card-outline">
        <div class="card-header">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <form method="GET" action="{{ route('admin.clientes.index') }}" class="form-inline">
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control mr-2"
                        placeholder="Buscar nombre, RIF, código..." aria-label="Buscar clientes">
                    <button class="btn btn-outline-primary" type="submit">
                        <i class="fas fa-search"></i> Buscar
                    </button>
                    @if(request()->filled('search'))
                        <a href="{{ route('admin.clientes.index') }}" class="btn btn-link">Limpiar</a>
                    @endif
                </form>
                <div class="mt-2 mt-md-0">
                    <a href="{{ route('admin.clientes.export', request()->only('search')) }}" class="btn btn-success">
                        <i class="fas fa-file-csv"></i> Exportar CSV
                    </a>
                    <a href="{{ route('admin.clientes.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Nuevo cliente
                    </a>
                </div>
            </div>
        </div>

        <div class="card-body">
            @if($clientes->isEmpty())
                <p class="text-center text-muted mb-0">No se encontraron clientes.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Nombre / Razón social</th>
                                <th>RIF</th>
                                <th>Código</th>
                                <th>Vendedores asociados</th>
                                <th>Teléfono</th>
                                <th>Email</th>
                                <th>RIF adjunto</th>
                                <th>Estado</th>
                                <th class="text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($clientes as $cliente)
                                <tr>
                                    <td>{{ $cliente->NOMBRE }}</td>
                                    <td>{{ $cliente->RIF }}</td>
                                    <td>{{ $cliente->CODCLI }}</td>
                                    <td>
                                        @forelse($cliente->vendedores_asociados as $vendedor)
                                            <span class="badge badge-info mb-1" title="{{ $vendedor['email'] }}">
                                                {{ $vendedor['nombre'] }}
                                            </span>
                                        @empty
                                            <span class="text-muted">Sin vendedores</span>
                                        @endforelse
                                    </td>
                                    <td>{{ $cliente->TELEFONO }}</td>
                                    <td>{{ $cliente->EMAIL }}</td>
                                    <td>
                                        @if($cliente->rif_foto)
                                            <a href="{{ asset('storage/products/' . $cliente->rif_foto) }}" target="_blank" rel="noopener" title="Ver imagen del RIF">
                                                <i class="fas fa-camera"></i> Ver imagen
                                            </a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>{{ $cliente->ACTIVO ? 'Activo' : 'Inactivo' }}</td>
                                    <td class="text-right text-nowrap">
                                        <a href="{{ route('admin.clientes.edit', $cliente->RIF) }}" class="btn btn-sm btn-outline-primary" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="{{ route('cliente-vendedor.index', ['cliente' => $cliente->RIF, 'nuevo' => 1]) }}"
                                            class="btn btn-sm btn-outline-info" title="Asociar o gestionar vendedores">
                                            <i class="fas fa-user-tag"></i>
                                            {{ $cliente->vendedores_asociados->isEmpty() ? 'Asignar' : 'Gestionar' }}
                                        </a>
                                        <form method="POST" action="{{ route('admin.clientes.destroy', $cliente->RIF) }}" class="d-inline"
                                            onsubmit="return confirm('¿Confirma que desea eliminar este cliente?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $clientes->links() }}
            @endif
        </div>
    </div>
</div>
@endsection
