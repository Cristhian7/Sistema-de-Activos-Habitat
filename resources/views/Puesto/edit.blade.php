@extends('layouts.app')

@section('title', 'Editar Puesto - Control de Activos')

@section('content')
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark"><i class="bi bi-briefcase me-2"></i>Editar Puesto</h1>
    <a href="{{ route('puestos.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Volver al listado</a>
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

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <p class="text-muted small">Este puesto lo tienen {{ $puesto->empleados_count }} {{ $puesto->empleados_count === 1 ? 'empleado' : 'empleados' }}. Cambiar el nombre se refleja en todos ellos, en la tarjeta de responsabilidad y en los documentos.</p>
        <form action="{{ route('puestos.update', $puesto->id_puesto) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="nombre_puesto" class="form-label fw-semibold">Nombre del puesto <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('nombre_puesto') is-invalid @enderror" id="nombre_puesto" name="nombre_puesto"
                           value="{{ old('nombre_puesto', $puesto->nombre_puesto) }}" maxlength="45" required>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('puestos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Guardar cambios</button>
            </div>
        </form>
    </div>
</div>
@endsection
