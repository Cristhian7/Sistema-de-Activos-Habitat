@extends('layouts.app')

@section('title', 'Registrar Venta - Control de Activos')

@section('content')
@php
    $empleado = $asignacion->empleado;
    $anos = intdiv($meses, 12);
    $resto = $meses % 12;
@endphp

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark"><i class="bi bi-cash-coin me-2"></i>Registrar Venta</h1>
    <a href="{{ route('ventas.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Volver al listado</a>
</div>

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('ventas.store') }}" method="POST"
      onsubmit="return confirm('¿Confirma la venta del equipo {{ e($equipo->codigo_contable) }} a {{ e($empleado->nombre_empleado . ' ' . $empleado->apellido_empleado) }}? El equipo saldrá del inventario y su traslado se cerrará.');">
    @csrf
    <input type="hidden" name="equipo_id_equipo" value="{{ $equipo->id_equipo }}">

    <div class="row g-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-4 h-100">
                <h5 class="fw-bold text-primary mb-3"><i class="bi bi-laptop me-2"></i>Equipo</h5>
                <div class="row g-3">
                    <div class="col-6"><div class="text-muted small">Código contable</div><div class="fw-semibold">{{ $equipo->codigo_contable }}</div></div>
                    <div class="col-6"><div class="text-muted small">Equipo</div><div class="fw-semibold">{{ $equipo->tipoEquipo->nombre_tipo ?? 'N/A' }}</div></div>
                    <div class="col-6"><div class="text-muted small">Marca</div><div class="fw-semibold">{{ $equipo->marca->nombre_marca ?? 'N/A' }}</div></div>
                    <div class="col-6"><div class="text-muted small">Modelo</div><div class="fw-semibold">{{ $equipo->modelo->nombre_modelo ?? 'N/A' }}</div></div>
                    <div class="col-6"><div class="text-muted small">Service Tag</div><div class="fw-semibold">{{ $equipo->st ?? 'N/A' }}</div></div>
                    <div class="col-6"><div class="text-muted small">Fecha de compra</div><div class="fw-semibold">{{ \Carbon\Carbon::parse($equipo->fecha_compra)->format('d/m/Y') }}</div></div>
                    <div class="col-6"><div class="text-muted small">Tiempo de uso</div><div class="fw-semibold">{{ $anos }} {{ $anos === 1 ? 'año' : 'años' }}{{ $resto ? ' y ' . $resto . ($resto === 1 ? ' mes' : ' meses') : '' }}</div></div>
                    <div class="col-6"><div class="text-muted small">Precio de compra</div><div class="fw-semibold">Q {{ number_format((float) $equipo->precio_compra, 2) }}</div></div>
                    <div class="col-12"><div class="text-muted small">Valor en libros hoy</div><div class="fw-semibold">Q {{ number_format((float) $equipo->valor_libros, 2) }}</div></div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-4 h-100">
                <h5 class="fw-bold text-primary mb-3"><i class="bi bi-person me-2"></i>Comprador</h5>
                <div class="row g-3">
                    <div class="col-12"><div class="text-muted small">Nombre</div><div class="fw-semibold fs-5">{{ $empleado->nombre_empleado }} {{ $empleado->apellido_empleado }}</div></div>
                    <div class="col-6"><div class="text-muted small">Código L4</div><div class="fw-semibold">{{ $empleado->cod_l4 ?? 'N/A' }}</div></div>
                    <div class="col-6"><div class="text-muted small">Puesto</div><div class="fw-semibold">{{ $empleado->puesto->nombre_puesto ?? 'N/A' }}</div></div>
                    <div class="col-6"><div class="text-muted small">Afiliado</div><div class="fw-semibold">{{ $empleado->afiliado->nombre_afiliado ?? 'N/A' }}</div></div>
                    <div class="col-6"><div class="text-muted small">Lo tiene desde</div><div class="fw-semibold">{{ \Carbon\Carbon::parse($asignacion->fecha_envio)->format('d/m/Y') }}</div></div>
                </div>
                <p class="text-muted small mt-3 mb-0">El comprador es el empleado que tiene el equipo asignado.</p>
            </div>
        </div>

        <div class="col-md-12">
            <div class="card border-0 shadow-sm p-4">
                <h5 class="fw-bold text-primary mb-3"><i class="bi bi-receipt me-2"></i>Datos de la venta</h5>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="fecha_venta" class="form-label fw-semibold">Fecha de la venta <span class="text-danger">*</span></label>
                        <input type="date" class="form-control @error('fecha_venta') is-invalid @enderror" id="fecha_venta" name="fecha_venta"
                               value="{{ old('fecha_venta', date('Y-m-d')) }}" min="{{ \Carbon\Carbon::parse($asignacion->fecha_envio)->format('Y-m-d') }}" max="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label for="precio_venta" class="form-label fw-semibold">Precio de venta (Q) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control @error('precio_venta') is-invalid @enderror" id="precio_venta" name="precio_venta"
                               value="{{ old('precio_venta') }}" min="0" step="0.01" required autofocus>
                        <div class="form-text">El valor en libros es Q {{ number_format((float) $equipo->valor_libros, 2) }}; el precio lo defines tú.</div>
                    </div>
                    <div class="col-md-12">
                        <label for="observaciones" class="form-label fw-semibold">Observaciones</label>
                        <textarea class="form-control @error('observaciones') is-invalid @enderror" id="observaciones" name="observaciones" rows="2" maxlength="500">{{ old('observaciones') }}</textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-4 mb-5">
        <a href="{{ route('ventas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        <button type="submit" class="btn btn-success"><i class="bi bi-check2-circle me-1"></i> Registrar venta</button>
    </div>
</form>
@endsection
