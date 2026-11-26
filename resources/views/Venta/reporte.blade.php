@extends('Reporte.print-layout')

@section('content')

<div class="kpis">
    <div class="kpi"><div class="num">{{ $elegibles->count() }}</div><div class="etq">Equipos que ya se pueden comprar</div></div>
    <div class="kpi"><div class="num">{{ $ventas->count() }}</div><div class="etq">Ventas realizadas</div></div>
    <div class="kpi"><div class="num">Q {{ number_format($totalVendido, 2) }}</div><div class="etq">Total vendido</div></div>
</div>

<div class="seccion-titulo">Equipos que ya se pueden comprar</div>
<table>
    <thead>
        <tr>
            <th>No.</th>
            <th>Código Contable</th>
            <th>Equipo</th>
            <th>Marca / Modelo</th>
            <th>Fecha de compra</th>
            <th>Antigüedad</th>
            <th>Lo usa (comprador)</th>
            <th>Afiliado</th>
            <th class="text-end">Valor en libros</th>
        </tr>
    </thead>
    <tbody>
        @forelse($elegibles as $i => $equipo)
            @php
                $empleado = $equipo->asignacionActual->empleado;
                $meses = (int) \Carbon\Carbon::parse($equipo->fecha_compra)->diffInMonths(now());
            @endphp
            <tr>
                <td>{{ $i + 1 }}</td>
                <td class="fw-bold">{{ $equipo->codigo_contable }}</td>
                <td>{{ $equipo->tipoEquipo->nombre_tipo ?? 'N/A' }}</td>
                <td>{{ $equipo->marca->nombre_marca ?? 'N/A' }} {{ $equipo->modelo->nombre_modelo ?? '' }}</td>
                <td>{{ \Carbon\Carbon::parse($equipo->fecha_compra)->format('d/m/Y') }}</td>
                <td>{{ intdiv($meses, 12) }} {{ intdiv($meses, 12) === 1 ? 'año' : 'años' }}{{ $meses % 12 ? ' y ' . ($meses % 12) . ($meses % 12 === 1 ? ' mes' : ' meses') : '' }}</td>
                <td>{{ trim($empleado->nombre_empleado . ' ' . $empleado->apellido_empleado) }}</td>
                <td>{{ $empleado->afiliado->nombre_afiliado ?? 'N/A' }}</td>
                <td class="text-end">Q {{ number_format((float) $equipo->valor_libros, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-center text-muted">Ningún equipo asignado ha cumplido {{ \App\Models\Equipo\Equipo::VIDA_UTIL_ANOS }} años todavía.</td></tr>
        @endforelse
    </tbody>
</table>

<div class="seccion-titulo">Ventas realizadas</div>
<table>
    <thead>
        <tr>
            <th>Fecha</th>
            <th>Código Contable</th>
            <th>Equipo</th>
            <th>Comprador</th>
            <th>Afiliado</th>
            <th>Tiempo de uso</th>
            <th class="text-end">Valor en libros</th>
            <th class="text-end">Precio de venta</th>
        </tr>
    </thead>
    <tbody>
        @forelse($ventas as $venta)
            <tr>
                <td>{{ $venta->fecha_venta->format('d/m/Y') }}</td>
                <td class="fw-bold">{{ $venta->equipo->codigo_contable ?? 'N/A' }}</td>
                <td>{{ $venta->equipo->tipoEquipo->nombre_tipo ?? 'N/A' }} {{ $venta->equipo->marca->nombre_marca ?? '' }} {{ $venta->equipo->modelo->nombre_modelo ?? '' }}</td>
                <td>{{ trim(($venta->comprador->nombre_empleado ?? '') . ' ' . ($venta->comprador->apellido_empleado ?? '')) }}</td>
                <td>{{ $venta->comprador->afiliado->nombre_afiliado ?? 'N/A' }}</td>
                <td>{{ $venta->tiempo_uso }}</td>
                <td class="text-end">Q {{ number_format((float) $venta->valor_libros, 2) }}</td>
                <td class="text-end fw-bold">Q {{ number_format((float) $venta->precio_venta, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center text-muted">Todavía no se ha vendido ningún equipo.</td></tr>
        @endforelse
    </tbody>
    @if($ventas->count() > 1)
        <tfoot>
            <tr><th colspan="7">Total vendido</th><th class="text-end">Q {{ number_format($totalVendido, 2) }}</th></tr>
        </tfoot>
    @endif
</table>
@endsection
