@extends('layouts.app')

@section('title', 'Editar Usuario - Control de Activos')

@section('content')
@php $empleado = $usuario->empleado; @endphp
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark"><i class="bi bi-person-gear me-2"></i>Editar Usuario</h1>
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
        <p class="text-muted">
            Empleado: <strong>{{ $empleado->nombre_empleado }} {{ $empleado->apellido_empleado }}</strong>
            ({{ $empleado->puesto->nombre_puesto ?? 'Sin puesto' }}). El empleado de un usuario no se cambia: para otra persona crea un usuario nuevo.
        </p>
        <form action="{{ route('usuarios.update', $usuario->id_login) }}" method="POST" autocomplete="off">
            @csrf
            @method('PUT')
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="usuario" class="form-label fw-semibold">Usuario <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('usuario') is-invalid @enderror" id="usuario" name="usuario" value="{{ old('usuario', $usuario->usuario) }}" maxlength="45" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="rol_id_rol" class="form-label fw-semibold">Rol <span class="text-danger">*</span></label>
                    <select class="form-select @error('rol_id_rol') is-invalid @enderror" id="rol_id_rol" name="rol_id_rol" required @if($esPropio) title="No puedes cambiar tu propio rol" @endif>
                        @foreach($roles as $rol)
                            <option value="{{ $rol->id_rol }}" @selected(old('rol_id_rol', $empleado->rol_id_rol) == $rol->id_rol)>{{ $rol->nombre_rol }}</option>
                        @endforeach
                    </select>
                    @if($esPropio) <div class="form-text">Es tu usuario: no puedes cambiar tu propio rol.</div> @endif
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="password" class="form-label fw-semibold">Nueva contraseña</label>
                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" minlength="8" autocomplete="new-password">
                    <div class="form-text">Déjala vacía para no cambiarla. Mínimo 8 caracteres.</div>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="password_confirmation" class="form-label fw-semibold">Confirmar nueva contraseña</label>
                    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password">
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Guardar cambios</button>
            </div>
        </form>
    </div>
</div>
@endsection
