@extends('layouts.app')

@section('title', 'Nuevo Usuario - Control de Activos')

@section('content')
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark"><i class="bi bi-person-plus me-2"></i>Nuevo Usuario</h1>
    <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Volver al listado</a>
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
        @if($empleados->isEmpty())
            <div class="alert alert-warning mb-0">
                Todos los empleados activos ya tienen usuario. Primero registra al empleado en
                <a href="{{ route('empleados.create') }}" class="alert-link">Empleados</a>.
            </div>
        @else
            <form action="{{ route('usuarios.store') }}" method="POST" autocomplete="off">
                @csrf
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="empleado_id_empleado" class="form-label fw-semibold">Empleado <span class="text-danger">*</span></label>
                        <select class="form-select @error('empleado_id_empleado') is-invalid @enderror" id="empleado_id_empleado" name="empleado_id_empleado" required>
                            <option value="">Seleccione un empleado...</option>
                            @foreach($empleados as $empleado)
                                <option value="{{ $empleado->id_empleado }}" data-rol="{{ $empleado->rol_id_rol }}" @selected(old('empleado_id_empleado') == $empleado->id_empleado)>
                                    {{ $empleado->nombre_empleado }} {{ $empleado->apellido_empleado }} — {{ $empleado->puesto->nombre_puesto ?? 'Sin puesto' }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">Solo aparecen empleados activos que todavía no tienen usuario.</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="rol_id_rol" class="form-label fw-semibold">Rol <span class="text-danger">*</span></label>
                        <select class="form-select @error('rol_id_rol') is-invalid @enderror" id="rol_id_rol" name="rol_id_rol" required>
                            <option value="">Seleccione un rol...</option>
                            @foreach($roles as $rol)
                                <option value="{{ $rol->id_rol }}" @selected(old('rol_id_rol') == $rol->id_rol)>{{ $rol->nombre_rol }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">Al guardar, este rol también queda como el rol del empleado.</div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="usuario" class="form-label fw-semibold">Usuario <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('usuario') is-invalid @enderror" id="usuario" name="usuario" value="{{ old('usuario') }}" maxlength="45" required autocomplete="off">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="password" class="form-label fw-semibold">Contraseña <span class="text-danger">*</span></label>
                        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" minlength="8" required autocomplete="new-password">
                        <div class="form-text">Mínimo 8 caracteres.</div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="password_confirmation" class="form-label fw-semibold">Confirmar contraseña <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" minlength="8" required autocomplete="new-password">
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Guardar</button>
                </div>
            </form>

            <script>
                // Al elegir el empleado se propone el rol que ya tiene
                document.getElementById('empleado_id_empleado').addEventListener('change', function () {
                    var rol = this.options[this.selectedIndex].dataset.rol;
                    if (rol) document.getElementById('rol_id_rol').value = rol;
                });
            </script>
        @endif
    </div>
</div>
@endsection
