@extends('layouts.app')

@section('title', 'Roles - Control de Activos')

@section('content')

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark"><i class="bi bi-shield-check me-2"></i>Roles y Permisos</h1>
    <a href="{{ route('roles.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Nuevo Rol
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<p class="text-muted small">El rol de un usuario se asigna en su empleado (Empleados) o al crear su usuario (Usuarios). Aquí se define qué puede hacer cada rol.</p>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th class="py-3 ps-3">Rol</th>
                        <th class="py-3">Permisos</th>
                        <th class="py-3 text-center">Empleados</th>
                        <th class="py-3 text-end pe-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($roles as $rol)
                        <tr>
                            <td class="ps-3 fw-semibold">{{ $rol->nombre_rol }}</td>
                            <td>
                                @if($rol->total)
                                    <span class="badge bg-dark"><i class="bi bi-shield-lock me-1"></i>Acceso total</span>
                                @else
                                    <span class="badge bg-secondary">{{ $rol->cantidad_permisos }} {{ $rol->cantidad_permisos === 1 ? 'permiso' : 'permisos' }}</span>
                                @endif
                            </td>
                            <td class="text-center"><span class="badge bg-secondary">{{ $rol->empleados_count }}</span></td>
                            <td class="text-end pe-3">
                                @if($rol->total)
                                    <span class="text-muted small">No se modifica</span>
                                @else
                                    <a href="{{ route('roles.edit', $rol->id_rol) }}" class="btn btn-outline-primary btn-sm" title="Editar nombre y permisos">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    @if($rol->empleados_count > 0)
                                        <button type="button" class="btn btn-outline-secondary btn-sm" disabled title="Tiene empleados: no se puede eliminar">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @else
                                        <form action="{{ route('roles.destroy', $rol->id_rol) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar el rol {{ e($rol->nombre_rol) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Eliminar"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">No hay roles registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
