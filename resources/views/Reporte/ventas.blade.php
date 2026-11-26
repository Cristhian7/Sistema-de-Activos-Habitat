@extends($imprimir ? 'Reporte.print-layout' : 'layouts.app')

@section('title', 'Reporte de Equipos Vendidos - Control de Activos')

@section('content')

@unless($imprimir)
    @include('Reporte._cabecera', ['icono' => 'bi-cash-coin', 'ruta' => 'reportes.ventas'])

    <!-- Filtros -->
    <form method="GET" action="{{ route('reportes.ventas') }}" class="card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="codigo" class="form-label small fw-semibold mb-1">Código contable</label>
                    <input type="text" id="codigo" name="codigo" class="form-control" value="{{ $f['codigo'] }}" placeholder="Ej. CE-02222 o 2222">
                </div>
                <div class="col-md-2">
                    <label for="anio" class="form-label small fw-semibold mb-1">Año de venta</label>
                    <select id="anio" name="anio" class="form-select">
                        <option value="">Todos</option>
                        @foreach($anios as $anio)
                            <option value="{{ $anio }}" @selected($f['anio'] == $anio)>{{ $anio }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="mes" class="form-label small fw-semibold mb-1">Mes de venta</label>
                    <select id="mes" name="mes" class="form-select">
                        <option value="">Todos</option>
                        @foreach($meses as $numero => $nombre)
                            <option value="{{ $numero }}" @selected($f['mes'] == $numero)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="afiliado" class="form-label small fw-semibold mb-1">Afiliado del comprador</label>
                    <select id="afiliado" name="afiliado" class="form-select">
                        <option value="">Todos</option>
                        @foreach($afiliados as $afiliado)
                            <option value="{{ $afiliado->id_afiliado }}" @selected($f['afiliado'] == $afiliado->id_afiliado)>{{ $afiliado->nombre_afiliado }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i> Buscar</button>
                    <a href="{{ route('reportes.ventas') }}" class="btn btn-outline-secondary btn-sm">Limpiar</a>
                </div>
            </div>
        </div>
    </form>
@endunless

@include('Reporte._kpis', ['kpis' => [
    ['num' => $ventas->count(), 'etq' => 'Equipos vendidos (según filtros)', 'color' => 'success'],
    ['num' => $totalGeneral, 'etq' => 'Total de ventas registradas', 'color' => 'secondary'],
    ['num' => 'Q ' . number_format($totalVendido, 2), 'etq' => 'Total vendido (según filtros)', 'color' => 'primary'],
    ['num' => 'Q ' . number_format($totalLibros, 2), 'etq' => 'Valor en libros al vender', 'color' => 'info'],
]])

<div class="{{ $imprimir ? 'resumenes' : 'row g-3 mb-4' }}">
    <div class="{{ $imprimir ? '' : 'col-md-6' }}">
        @include('Reporte._resumen', ['titulo' => 'Ventas por afiliado', 'columna' => 'Afiliado', 'filas' => $porAfiliado])
    </div>
    <div class="{{ $imprimir ? '' : 'col-md-6' }}">
        @include('Reporte._resumen', ['titulo' => 'Ventas por mes', 'columna' => 'Mes', 'filas' => $porMes])
    </div>
</div>

@if($imprimir)
    <div class="seccion-titulo">Listado de equipos vendidos</div>
@else
    <h2 class="h6 fw-bold text-uppercase text-secondary mb-2">Listado de equipos vendidos</h2>
@endif

<div class="{{ $imprimir ? '' : 'card' }}">
    <div class="{{ $imprimir ? '' : 'table-responsive' }}">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Fecha de venta</th>
                    <th>Código Contable</th>
                    <th>Equipo</th>
                    <th>Marca / Modelo</th>
                    <th>Comprador</th>
                    <th>Afiliado</th>
                    <th>Fecha de compra</th>
                    <th>Tiempo de uso</th>
                    <th class="text-end">Valor en libros</th>
                    <th class="text-end">Precio de venta</th>
                </tr>
            </thead>
            <tbody>
                @forelse($ventas as $venta)
                    <tr>
                        <td>{{ $venta->fecha_venta->format('d/m/Y') }}</td>
                        <td class="fw-semibold">{{ $venta->equipo->codigo_contable ?? 'N/A' }}</td>
                        <td>{{ $venta->equipo->tipoEquipo->nombre_tipo ?? 'N/A' }}</td>
                        <td>{{ $venta->equipo->marca->nombre_marca ?? 'N/A' }} {{ $venta->equipo->modelo->nombre_modelo ?? '' }}</td>
                        <td>{{ trim(($venta->comprador->nombre_empleado ?? '') . ' ' . ($venta->comprador->apellido_empleado ?? '')) ?: 'N/A' }}</td>
                        <td>{{ $venta->comprador->afiliado->nombre_afiliado ?? 'N/A' }}</td>
                        <td>{{ $venta->equipo?->fecha_compra ? \Carbon\Carbon::parse($venta->equipo->fecha_compra)->format('d/m/Y') : 'N/A' }}</td>
                        <td>{{ $venta->tiempo_uso }}</td>
                        <td class="text-end">Q {{ number_format((float) $venta->valor_libros, 2) }}</td>
                        <td class="text-end fw-semibold">Q {{ number_format((float) $venta->precio_venta, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">No hay equipos vendidos con esos filtros.</td>
                    </tr>
                @endforelse
            </tbody>
            @if($ventas->count() > 1)
                <tfoot>
                    <tr>
                        <th colspan="8">Total</th>
                        <th class="text-end">Q {{ number_format($totalLibros, 2) }}</th>
                        <th class="text-end">Q {{ number_format($totalVendido, 2) }}</th>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
