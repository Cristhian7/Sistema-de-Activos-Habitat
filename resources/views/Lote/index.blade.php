@extends('layouts.app')

@section('title', 'Lotes - Control de Activos')

@section('content')

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark"><i class="bi bi-boxes me-2"></i>Lotes de Equipo Nuevo</h1>
    @puede('lotes.crear')
    <a href="{{ route('lotes.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Nuevo Lote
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
                        <th class="py-3 ps-3">Lote</th>
                        <th class="py-3">Proveedor</th>
                        <th class="py-3">Factura / OC</th>
                        <th class="py-3">Fecha de compra</th>
                        <th class="py-3">Equipo</th>
                        <th class="py-3 text-center">Cantidad</th>
                        <th class="py-3 text-end">Precio c/u</th>
                        <th class="py-3 text-end">Total</th>
                        <th class="py-3">Registrados</th>
                        <th class="py-3 text-end pe-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($lotes as $lote)
                        <tr>
                            <td class="ps-3 fw-semibold">{{ $lote->numero_lote }}</td>
                            <td>{{ $lote->proveedor }}</td>
                            <td>{{ $lote->numero_factura ?: '—' }}</td>
                            <td>{{ $lote->fecha_compra->format('d/m/Y') }}</td>
                            <td>
                                {{ $lote->tipoEquipo->nombre_tipo ?? 'N/A' }}
                                <div class="small text-muted">{{ $lote->modelo->marca->nombre_marca ?? '' }} {{ $lote->modelo->nombre_modelo ?? '' }}</div>
                            </td>
                            <td class="text-center">{{ $lote->cantidad }}</td>
                            <td class="text-end">Q {{ number_format((float) $lote->precio_unitario, 2) }}</td>
                            <td class="text-end fw-semibold">Q {{ number_format($lote->total, 2) }}</td>
                            <td>
                                @if($lote->pendientes === 0)
                                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Completo</span>
                                @else
                                    <span class="badge bg-warning text-dark">{{ $lote->equipos_count }} de {{ $lote->cantidad }}</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('lotes.show', $lote->id_lote) }}" class="btn btn-outline-secondary btn-sm" title="Ver"><i class="bi bi-eye"></i></a>
                                @puede('lotes.editar')
                                <a href="{{ route('lotes.edit', $lote->id_lote) }}" class="btn btn-outline-primary btn-sm" title="Editar"><i class="bi bi-pencil"></i></a>
                                @endpuede
                                @puede('lotes.eliminar')
                                    @if($lote->equipos_count > 0)
                                        <button type="button" class="btn btn-outline-secondary btn-sm" disabled title="Ya tiene equipos registrados: no se puede eliminar"><i class="bi bi-trash"></i></button>
                                    @else
                                        <form action="{{ route('lotes.destroy', $lote->id_lote) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar el lote {{ e($lote->numero_lote) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Eliminar"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endif
                                @endpuede
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted py-4">No hay lotes registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
