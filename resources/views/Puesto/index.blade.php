@extends('layouts.app')

@section('title', 'Puestos - Control de Activos')

@section('content')

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark"><i class="bi bi-briefcase me-2"></i>Puestos</h1>
    @puede('puestos.crear')
    <a href="{{ route('puestos.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Nuevo Puesto
    </a>
    @endpuede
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
                        <th class="py-3 ps-3">Puesto</th>
                        <th class="py-3 text-center">Empleados</th>
                        <th class="py-3 text-end pe-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($puestos as $puesto)
                        <tr>
                            <td class="ps-3 fw-semibold">{{ $puesto->nombre_puesto }}</td>
                            <td class="text-center"><span class="badge bg-secondary">{{ $puesto->empleados_count }}</span></td>
                            <td class="text-end pe-3">
                                @puede('puestos.editar')
                                <a href="{{ route('puestos.edit', $puesto->id_puesto) }}" class="btn btn-outline-primary btn-sm" title="Editar">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                @endpuede
                                @puede('puestos.eliminar')
                                @if($puesto->empleados_count > 0)
                                    <button type="button" class="btn btn-outline-secondary btn-sm" disabled title="Lo tienen empleados: no se puede eliminar">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                @else
                                    <form action="{{ route('puestos.destroy', $puesto->id_puesto) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar el puesto {{ e($puesto->nombre_puesto) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Eliminar"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                                @endpuede
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">No hay puestos registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
