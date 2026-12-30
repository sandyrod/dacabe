@extends('layouts.app')

@section('titulo', config('app.name', 'Laravel') . ' - Cumpleañeros del Mes')
@section('titulo_header', 'Cumpleañeros del Mes')
@section('subtitulo_header', $month->copy()->locale('es')->translatedFormat('F Y'))

@section('content')
    <div class="container-fluid">
        <div class="card card-primary card-outline shadow-sm">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
                <div>
                    <h2 class="card-title font-weight-bold">
                        <i class="fas fa-birthday-cake text-danger mr-2" aria-hidden="true"></i>
                        Vendedores que cumplen años en {{ $month->copy()->locale('es')->translatedFormat('F') }}
                    </h2>
                </div>
                <a href="{{ route('vendedores.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-users mr-1" aria-hidden="true"></i>Ver vendedores
                </a>
            </div>
            <div class="card-body">
                @if($birthdaySellers->isEmpty())
                    <div class="alert alert-info mb-0" role="status">
                        No hay vendedores con cumpleaños registrado para este mes.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Vendedor</th>
                                    <th>Fecha de cumpleaños</th>
                                    <th>Día</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($birthdaySellers as $seller)
                                    <tr>
                                        <td class="font-weight-bold">{{ $seller['name'] }}</td>
                                        <td>{{ $seller['birthday']->copy()->locale('es')->translatedFormat('j \d\e F') }}</td>
                                        <td>{{ $seller['birthday']->copy()->locale('es')->translatedFormat('l') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
