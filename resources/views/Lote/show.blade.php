@extends('layouts.app')

@section('title', 'Detalle del Lote - Control de Activos')

@section('content')
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark"><i class="bi bi-boxes me-2"></i>Lote {{ $lote->numero_lote }}</h1>
    <div class="d-flex gap-2">
        @puede('lotes.editar')
        <a href="{{ route('lotes.edit', $lote->id_lote) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i> Editar</a>
        @endpuede
        <a href="{{ route('lotes.index') }}" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Volver al listado</a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="row g-4">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm p-4">
            <h5 class="fw-bold text-primary mb-3"><i class="bi bi-info-circle me-2"></i>Información del Lote</h5>
            <div class="row g-3">
                <div class="col-md-4"><div class="text-muted small">Proveedor</div><div class="fw-semibold">{{ $lote->proveedor }}</div></div>
                <div class="col-md-4"><div class="text-muted small">Factura / orden de compra</div><div class="fw-semibold">{{ $lote->numero_factura ?: 'N/A' }}</div></div>
                <div class="col-md-4"><div class="text-muted small">Fecha de compra</div><div class="fw-semibold">{{ $lote->fecha_compra->format('d/m/Y') }}</div></div>
                <div class="col-md-4"><div class="text-muted small">Tipo de equipo</div><div class="fw-semibold">{{ $lote->tipoEquipo->nombre_tipo ?? 'N/A' }}</div></div>
                <div class="col-md-4"><div class="text-muted small">Marca</div><div class="fw-semibold">{{ $lote->modelo->marca->nombre_marca ?? 'N/A' }}</div></div>
                <div class="col-md-4"><div class="text-muted small">Modelo</div><div class="fw-semibold">{{ $lote->modelo->nombre_modelo ?? 'N/A' }}</div></div>
                <div class="col-md-3"><div class="text-muted small">Cantidad</div><div class="fw-semibold">{{ $lote->cantidad }}</div></div>
                <div class="col-md-3"><div class="text-muted small">Precio por equipo</div><div class="fw-semibold">Q {{ number_format((float) $lote->precio_unitario, 2) }}</div></div>
                <div class="col-md-3"><div class="text-muted small">Total del lote</div><div class="fw-semibold">Q {{ number_format($lote->total, 2) }}</div></div>
                <div class="col-md-3">
                    <div class="text-muted small">Registrado por</div>
                    <div class="fw-semibold">{{ $lote->registrador ? $lote->registrador->nombre_empleado . ' ' . $lote->registrador->apellido_empleado : 'N/A' }}</div>
                    <div class="small text-muted">{{ $lote->creado_en->format('d/m/Y H:i') }}</div>
                </div>
                @if($lote->notas)
                    <div class="col-md-12"><div class="text-muted small">Notas</div><div class="fw-semibold" style="white-space: pre-line;">{{ $lote->notas }}</div></div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-12">
        <div class="card border-0 shadow-sm p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-primary mb-0"><i class="bi bi-laptop me-2"></i>Equipos registrados de este lote</h5>
                @if($lote->pendientes === 0)
                    <span class="badge bg-success">Completo: {{ $lote->equipos_count }} de {{ $lote->cantidad }}</span>
                @else
                    <span class="badge bg-warning text-dark">{{ $lote->equipos_count }} de {{ $lote->cantidad }} registrados · faltan {{ $lote->pendientes }}</span>
                @endif
            </div>

            @if($equipos->isEmpty())
                <p class="text-muted mb-0">Todavía no se registra ningún equipo de este lote. Quien registra los equipos elige este lote en <em>Equipos &gt; Nuevo Equipo</em> y la fecha y el precio se toman de aquí.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th>Código contable</th><th>Service Tag</th><th>Estado</th></tr></thead>
                        <tbody>
                            @foreach($equipos as $equipo)
                                <tr>
                                    <td class="fw-semibold">{{ $equipo->codigo_contable }}</td>
                                    <td>{{ $equipo->st ?? 'N/A' }}</td>
                                    <td><span class="badge {{ $equipo->estado?->claseBadge() ?? 'bg-secondary' }}">{{ $equipo->estado->nombre_estado ?? 'N/A' }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
<div class="mb-5"></div>
@endsection
