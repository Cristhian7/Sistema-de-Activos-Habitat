@extends('layouts.app')

@section('title', 'Revisión de la carga - Control de Activos')

@section('content')
@php
    $r = $resultado['resumen'];
    $n = $resultado['nuevos'];
    $puedeConfirmar = !$resultado['error'] && $r['errores'] === 0 && $r['ok'] > 0;
@endphp

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark"><i class="bi bi-clipboard-check me-2"></i>Revisión de la carga</h1>
    <div class="text-muted small">Archivo: <strong>{{ $info['original'] }}</strong></div>
</div>

@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

@if($resultado['error'])
    <div class="alert alert-danger"><i class="bi bi-x-circle me-1"></i> {{ $resultado['error'] }}</div>
@else
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="card border-start border-4 border-secondary h-100"><div class="card-body py-3"><div class="fs-2 fw-bold lh-1">{{ $r['leidas'] }}</div><div class="text-muted small mt-1">Filas leídas</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card border-start border-4 border-success h-100"><div class="card-body py-3"><div class="fs-2 fw-bold lh-1">{{ $r['ok'] }}</div><div class="text-muted small mt-1">Equipos para cargar</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card border-start border-4 border-danger h-100"><div class="card-body py-3"><div class="fs-2 fw-bold lh-1">{{ $r['errores'] }}</div><div class="text-muted small mt-1">Filas con error</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card border-start border-4 border-warning h-100"><div class="card-body py-3"><div class="fs-2 fw-bold lh-1">{{ $r['omitidas'] }}</div><div class="text-muted small mt-1">Filas omitidas</div></div></div></div>
    </div>

    @if($r['errores'] > 0)
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-1"></i>
            Hay <strong>{{ $r['errores'] }}</strong> {{ $r['errores'] === 1 ? 'fila con error' : 'filas con error' }}. Corrígelas en el Excel y vuelve a subirlo: <strong>no se guarda nada</strong> mientras haya errores.
        </div>
    @elseif($r['ok'] === 0)
        <div class="alert alert-warning">No hay equipos nuevos para cargar.</div>
    @endif

    @if($r['ok'] > 0)
        <div class="card border-0 shadow-sm p-4 mb-4">
            <h5 class="fw-bold text-primary mb-3"><i class="bi bi-plus-circle me-2"></i>Lo que se va a crear</h5>
            <div class="row g-3 small">
                <div class="col-md-4">
                    <div class="fw-semibold">{{ $r['ok'] }} equipos y {{ $r['ok'] }} asignaciones</div>
                    <div class="text-muted">Estado Activo · traslado con fecha {{ now()->format('d/m/Y') }} · documento firmado pendiente</div>
                </div>
                <div class="col-md-4">
                    <div class="fw-semibold">{{ count($n['empleados']) }} empleados nuevos</div>
                    <div class="text-muted">Rol Colaborador · puesto "Sin puesto"</div>
                    @if(count($n['empleados']))
                        <details class="mt-1"><summary>Ver lista</summary>
                            <ul class="mb-0 ps-3">
                                @foreach($n['empleados'] as $e)
                                    <li>{{ $e['l4'] }} · {{ $e['nombre'] }} <strong>{{ $e['apellido'] }}</strong> · {{ $e['oficina'] }}</li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </div>
                <div class="col-md-4">
                    @foreach(['afiliados' => 'Afiliados (oficinas)', 'tipos' => 'Tipos de equipo', 'marcas' => 'Marcas', 'modelos' => 'Modelos'] as $clave => $titulo)
                        @if(count($n[$clave]))
                            <div><span class="fw-semibold">{{ $titulo }} nuevos:</span> {{ implode(', ', $n[$clave]) }}</div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <h2 class="h6 fw-bold text-uppercase text-secondary mb-0">Detalle por fila</h2>
        <div class="btn-group btn-group-sm" role="group" aria-label="Filtrar filas">
            <button type="button" class="btn btn-outline-secondary active" data-filtro="todas">Todas</button>
            <button type="button" class="btn btn-outline-danger" data-filtro="error">Con error ({{ $r['errores'] }})</button>
            <button type="button" class="btn btn-outline-warning" data-filtro="omitida">Omitidas ({{ $r['omitidas'] }})</button>
            <button type="button" class="btn btn-outline-success" data-filtro="ok">Para cargar ({{ $r['ok'] }})</button>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="table-responsive" style="max-height: 65vh;">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-dark" style="position: sticky; top: 0; z-index: 1;">
                    <tr>
                        <th class="ps-3">Fila</th>
                        <th>Estado</th>
                        <th>Código</th>
                        <th>Equipo detectado</th>
                        <th>Compra</th>
                        <th>Responsable</th>
                        <th>Oficina</th>
                        <th>Observaciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($resultado['filas'] as $f)
                        @php $d = $f['datos']; @endphp
                        <tr class="fila-revision {{ $f['estado'] === 'error' ? 'table-danger' : ($f['estado'] === 'omitida' ? 'table-warning' : '') }}" data-estado="{{ $f['estado'] }}">
                            <td class="ps-3">{{ $f['fila'] }}</td>
                            <td>
                                @if($f['estado'] === 'ok')
                                    <span class="badge bg-success">Se carga</span>
                                @elseif($f['estado'] === 'error')
                                    <span class="badge bg-danger">Error</span>
                                @else
                                    <span class="badge bg-warning text-dark">Omitida</span>
                                @endif
                            </td>
                            <td class="fw-semibold">{{ $d['codigo'] ?: '—' }}</td>
                            <td class="small">
                                @isset($d['tipo'])
                                    {{ $d['tipo'] }} · {{ $d['marca'] }} {{ $d['modelo'] }}
                                    <div class="text-muted">{{ collect([$d['procesador'], $d['ram'] ? 'RAM ' . $d['ram'] : null, $d['ssd'] ? 'Disco ' . $d['ssd'] : null])->filter()->implode(' · ') ?: 'Sin características reconocidas' }}</div>
                                @else
                                    —
                                @endisset
                            </td>
                            <td class="small text-nowrap">
                                @if(!empty($d['fecha'])){{ \Carbon\Carbon::parse($d['fecha'])->format('d/m/Y') }}@endif
                                @if(isset($d['precio']) && $d['precio'] !== null)<div>Q {{ number_format((float) $d['precio'], 2) }}</div>@endif
                            </td>
                            <td class="small">
                                {{ $d['responsable'] ?: '—' }}
                                <div class="text-muted">L4 {{ $d['l4'] ?: '—' }}
                                    @if($f['estado'] === 'ok')
                                        · {{ !empty($d['empleado_id']) ? 'existente' : 'nuevo' }}
                                    @endif
                                </div>
                            </td>
                            <td class="small">{{ $d['oficina'] ?: '—' }}</td>
                            <td class="small">
                                @foreach($f['errores'] as $m)
                                    <div class="text-danger"><i class="bi bi-x-circle me-1"></i>{{ $m }}</div>
                                @endforeach
                                @foreach($f['avisos'] as $m)
                                    <div class="text-muted"><i class="bi bi-info-circle me-1"></i>{{ $m }}</div>
                                @endforeach
                            </td>
                        </tr>
                    @endforeach
                    <tr id="sinFilas" style="display: none;"><td colspan="8" class="text-center text-muted py-4">No hay filas en esta categoría.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="d-flex justify-content-end gap-2 mb-5">
    <form action="{{ route('importacion.cancelar') }}" method="POST" class="m-0">
        @csrf
        <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-x-lg me-1"></i> {{ $puedeConfirmar ? 'Cancelar' : 'Descartar y subir otro archivo' }}</button>
    </form>
    @if($puedeConfirmar)
        <form action="{{ route('importacion.confirmar') }}" method="POST" class="m-0"
              onsubmit="if (!confirm('Se van a crear {{ $r['ok'] }} equipos con sus asignaciones{{ count($n['empleados']) ? ' y ' . count($n['empleados']) . ' empleados nuevos' : '' }}. ¿Confirmas la carga?')) return false; this.querySelector('button').disabled = true; return true;">
            @csrf
            <button type="submit" class="btn btn-success"><i class="bi bi-check2-circle me-1"></i> Confirmar y cargar {{ $r['ok'] }} equipos</button>
        </form>
    @endif
</div>

<script>
    // Filtro de filas por estado
    document.querySelectorAll('[data-filtro]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            var filtro = boton.dataset.filtro, visibles = 0;
            document.querySelectorAll('[data-filtro]').forEach(function (b) { b.classList.toggle('active', b === boton); });
            document.querySelectorAll('tr.fila-revision').forEach(function (fila) {
                var ver = filtro === 'todas' || fila.dataset.estado === filtro;
                fila.style.display = ver ? '' : 'none';
                if (ver) visibles++;
            });
            document.getElementById('sinFilas').style.display = visibles ? 'none' : '';
        });
    });
</script>
@endsection
