@extends('layouts.app')

@section('title', 'Venta de Equipos - Control de Activos')

@section('content')

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark"><i class="bi bi-cash-coin me-2"></i>Venta de Equipos</h1>
    <a href="{{ route('ventas.reporte') }}" target="_blank" rel="opener" class="btn btn-success btn-sm">
        <i class="bi bi-printer me-1"></i> Imprimir reporte
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        @if(session('venta_id'))
            <a href="{{ route('ventas.imprimir', session('venta_id')) }}" target="_blank" rel="opener" class="alert-link ms-1">Imprimir comprobante</a>
        @endif
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<p class="text-muted small">
    Cuando un equipo cumple {{ $anos }} años desde su compra, el colaborador que lo usa puede comprarlo.
    Al registrar la venta el equipo sale del inventario y el traslado queda cerrado.
</p>

<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="card border-start border-4 border-warning h-100"><div class="card-body py-3">
            <div class="fs-2 fw-bold lh-1">{{ $elegibles->count() }}</div>
            <div class="text-muted small mt-1">Equipos que ya se pueden comprar</div>
        </div></div>
    </div>
    <div class="col-sm-4">
        <div class="card border-start border-4 border-success h-100"><div class="card-body py-3">
            <div class="fs-2 fw-bold lh-1">{{ $ventas->count() }}</div>
            <div class="text-muted small mt-1">Ventas realizadas</div>
        </div></div>
    </div>
    <div class="col-sm-4">
        <div class="card border-start border-4 border-primary h-100"><div class="card-body py-3">
            <div class="fs-2 fw-bold lh-1">Q {{ number_format($totalVendido, 2) }}</div>
            <div class="text-muted small mt-1">Total vendido</div>
        </div></div>
    </div>
</div>

<h2 class="h6 fw-bold text-uppercase text-secondary mb-2">Equipos que ya se pueden comprar</h2>
<div class="card border-0 shadow-sm mb-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th class="ps-3">Código Contable</th>
                    <th>Equipo</th>
                    <th>Marca / Modelo</th>
                    <th>Fecha de compra</th>
                    <th>Antigüedad</th>
                    <th>Lo usa (comprador)</th>
                    <th>Afiliado</th>
                    <th class="text-end">Valor en libros</th>
                    @puede('ventas.crear')<th class="text-end pe-3">Acciones</th>@endpuede
                </tr>
            </thead>
            <tbody>
                @forelse($elegibles as $equipo)
                    @php
                        $empleado = $equipo->asignacionActual->empleado;
                        $meses = (int) \Carbon\Carbon::parse($equipo->fecha_compra)->diffInMonths(now());
                    @endphp
                    <tr>
                        <td class="ps-3 fw-semibold">{{ $equipo->codigo_contable }}</td>
                        <td>{{ $equipo->tipoEquipo->nombre_tipo ?? 'N/A' }}</td>
                        <td>{{ $equipo->marca->nombre_marca ?? 'N/A' }} {{ $equipo->modelo->nombre_modelo ?? '' }}</td>
                        <td>{{ \Carbon\Carbon::parse($equipo->fecha_compra)->format('d/m/Y') }}</td>
                        <td>{{ intdiv($meses, 12) }} {{ intdiv($meses, 12) === 1 ? 'año' : 'años' }}{{ $meses % 12 ? ' y ' . ($meses % 12) . ($meses % 12 === 1 ? ' mes' : ' meses') : '' }}</td>
                        <td>{{ trim($empleado->nombre_empleado . ' ' . $empleado->apellido_empleado) }}</td>
                        <td>{{ $empleado->afiliado->nombre_afiliado ?? 'N/A' }}</td>
                        <td class="text-end">Q {{ number_format((float) $equipo->valor_libros, 2) }}</td>
                        @puede('ventas.crear')
                        <td class="text-end pe-3">
                            <a href="{{ route('ventas.create', $equipo->id_equipo) }}" class="btn btn-success btn-sm"><i class="bi bi-cash-coin me-1"></i>Vender</a>
                        </td>
                        @endpuede
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">Ningún equipo asignado ha cumplido {{ $anos }} años todavía.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<h2 class="h6 fw-bold text-uppercase text-secondary mb-2">Ventas realizadas</h2>
<div class="card border-0 shadow-sm mb-5">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th class="ps-3">Fecha</th>
                    <th>Código Contable</th>
                    <th>Equipo</th>
                    <th>Comprador</th>
                    <th>Afiliado</th>
                    <th>Tiempo de uso</th>
                    <th class="text-end">Valor en libros</th>
                    <th class="text-end">Precio de venta</th>
                    <th class="text-end pe-3">Comprobante</th>
                </tr>
            </thead>
            <tbody>
                @forelse($ventas as $venta)
                    <tr>
                        <td class="ps-3">{{ $venta->fecha_venta->format('d/m/Y') }}</td>
                        <td class="fw-semibold">{{ $venta->equipo->codigo_contable ?? 'N/A' }}</td>
                        <td>{{ $venta->equipo->tipoEquipo->nombre_tipo ?? 'N/A' }} {{ $venta->equipo->marca->nombre_marca ?? '' }} {{ $venta->equipo->modelo->nombre_modelo ?? '' }}</td>
                        <td>{{ trim(($venta->comprador->nombre_empleado ?? '') . ' ' . ($venta->comprador->apellido_empleado ?? '')) }}</td>
                        <td>{{ $venta->comprador->afiliado->nombre_afiliado ?? 'N/A' }}</td>
                        <td>{{ $venta->tiempo_uso }}</td>
                        <td class="text-end">Q {{ number_format((float) $venta->valor_libros, 2) }}</td>
                        <td class="text-end fw-semibold">Q {{ number_format((float) $venta->precio_venta, 2) }}</td>
                        <td class="text-end pe-3">
                            <a href="{{ route('ventas.imprimir', $venta->id_venta) }}" target="_blank" rel="opener" class="btn btn-outline-success btn-sm" title="Imprimir comprobante"><i class="bi bi-printer"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">Todavía no se ha vendido ningún equipo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
