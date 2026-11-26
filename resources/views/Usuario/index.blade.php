@extends('layouts.app')

@section('title', 'Usuarios - Control de Activos')

@section('content')

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark"><i class="bi bi-person-gear me-2"></i>Usuarios</h1>
    <a href="{{ route('usuarios.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Nuevo Usuario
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

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th class="py-3 ps-3">Usuario</th>
                        <th class="py-3">Empleado</th>
                        <th class="py-3">Puesto</th>
                        <th class="py-3">Afiliado</th>
                        <th class="py-3">Rol</th>
                        <th class="py-3">Estado del empleado</th>
                        <th class="py-3 text-end pe-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($usuarios as $usuario)
                        @php $empleado = $usuario->empleado; $propio = (int) auth()->id() === (int) $usuario->id_login; @endphp
                        <tr>
                            <td class="ps-3 fw-semibold">
                                {{ $usuario->usuario }}
                                @if($propio) <span class="badge bg-info text-dark ms-1">Tú</span> @endif
                            </td>
                            <td>{{ trim(($empleado->nombre_empleado ?? '') . ' ' . ($empleado->apellido_empleado ?? '')) ?: 'N/A' }}</td>
                            <td>{{ $empleado->puesto->nombre_puesto ?? 'N/A' }}</td>
                            <td>{{ $empleado->afiliado->nombre_afiliado ?? 'N/A' }}</td>
                            <td><span class="badge bg-primary">{{ $empleado->rol->nombre_rol ?? 'Sin rol' }}</span></td>
                            <td><span class="badge {{ $empleado?->estado?->claseBadge() ?? 'bg-secondary' }}">{{ $empleado->estado->nombre_estado ?? 'N/A' }}</span></td>
                            <td class="text-end pe-3">
                                <a href="{{ route('usuarios.edit', $usuario->id_login) }}" class="btn btn-outline-primary btn-sm" title="Editar / cambiar contraseña">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                @if($propio)
                                    <button type="button" class="btn btn-outline-secondary btn-sm" disabled title="No puedes eliminar tu propio usuario"><i class="bi bi-trash"></i></button>
                                @else
                                    <form action="{{ route('usuarios.destroy', $usuario->id_login) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar el usuario {{ e($usuario->usuario) }}? El empleado no se elimina.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Eliminar usuario"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No hay usuarios registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
