@extends('layouts.app')

@section('title', 'Lotes - Control de Activos')

@section('content')

@vite('resources/js/buscar-lote.js')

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

<!-- Barra de Búsqueda Interactiva -->
<form action="{{ route('lotes.index') }}" method="GET" style="margin-bottom: 0.5rem; display: flex; gap: 0.5rem; flex-wrap: wrap;" onsubmit="return false;">
    <input type="text" id="searchInput" name="search" placeholder="Buscar por lote, fecha, modelo, proveedor, factura o código del equipo" value="{{ request('search') }}" autocomplete="off"
           style="flex: 1; min-width: 250px; padding: 0.5rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.875rem;">
</form>
<div id="contadorResultados" class="small text-muted mb-3" style="min-height: 1.25rem;"></div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th class="py-3 ps-3">Lote</th>
                        <th class="py-3">Proveedor</th>
                        <th class="py-3">Factura</th>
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
                        @php
                            // La fecha se puede buscar como 2026-11-01 o como 01/11/2026
                            $fechaBusqueda = $lote->fecha_compra->format('Y-m-d') . ' ' . $lote->fecha_compra->format('d/m/Y');
                            $modeloBusqueda = trim(($lote->tipoEquipo->nombre_tipo ?? '') . ' ' . ($lote->modelo->marca->nombre_marca ?? '') . ' ' . ($lote->modelo->nombre_modelo ?? ''));
                        @endphp
                        <tr class="fila-lote"
                            data-lote="{{ $lote->numero_lote }}"
                            data-fecha="{{ $fechaBusqueda }}"
                            data-modelo="{{ $modeloBusqueda }}"
                            data-proveedor="{{ $lote->proveedor }}"
                            data-factura="{{ $lote->numero_factura }}"
                            data-codigos="{{ $lote->codigos->pluck('codigo_contable')->implode(' ') }}">
                            <td class="ps-3 fw-semibold">{{ $lote->numero_lote }}
                                @if($lote->codigos->isNotEmpty())
                                    <div class="small text-muted fw-normal" title="{{ $lote->codigos->pluck('codigo_contable')->implode(', ') }}">{{ $lote->codigos->first()->codigo_contable }}{{ $lote->codigos->count() > 1 ? ' … ' . $lote->codigos->last()->codigo_contable : '' }}</div>
                                @endif
                            </td>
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
                                <a href="{{ route('lotes.imprimir', $lote->id_lote) }}" target="_blank" rel="opener" class="btn btn-outline-success btn-sm" title="Imprimir el lote con sus códigos"><i class="bi bi-printer"></i></a>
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
                    <!-- Fila mostrada cuando el filtro no encuentra coincidencias -->
                    <tr id="filaSinResultados" style="display: none;">
                        <td colspan="10" class="text-center text-muted py-4"><i class="bi bi-search me-2"></i>No se encontraron lotes que coincidan con la búsqueda.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
