<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lote {{ $lote->numero_lote }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: "Arial", "Georgia", "Times New Roman", serif; color: #1a1a1a; margin: 0; padding: 0; background: #e5e7eb; }
        .hoja {
            width: 816px; min-height: 1056px; margin: 20px auto; background: #fff; padding: 44px 56px 52px;
            box-shadow: 0 2px 14px rgba(0,0,0,.15); position: relative; overflow: hidden;
            display: flex; flex-direction: column;
        }
        .centro { flex: 1 1 auto; }

        /* Barras verdes superior e inferior, de borde a borde */
        .hoja::before, .hoja::after { content: ""; position: absolute; left: 0; right: 0; height: 16px; background: linear-gradient(90deg, #0a8a3f 0%, #35b55f 55%, #7bd196 100%); }
        .hoja::before { top: 0; }
        .hoja::after { bottom: 0; }

        .encabezado { position: relative; min-height: 96px; margin: 6px 0 18px; display: flex; align-items: center; justify-content: center; }
        .encabezado .logo { position: absolute; left: 0; top: 50%; transform: translateY(-50%); width: 180px; text-align: left; z-index: 1; opacity: .92; }
        .encabezado .logo img { max-width: 100%; height: auto; }
        .logo-fallback { font-family: "Cambria", "Georgia", serif; font-weight: 800; line-height: 1.05; }
        .logo-fallback .l1 { color: #0a8a3f; font-size: 34px; }
        .logo-fallback .l2 { color: #111; font-size: 16px; }
        .logo-fallback .l3 { color: #0a8a3f; font-size: 15px; }
        .titulo { position: relative; text-align: center; z-index: 2; width: 100%; }
        .titulo h1 { font-family: "Cambria", "Georgia", serif; font-size: 28px; font-weight: 700; margin: 0; letter-spacing: 3px; color: #14532d; }
        .titulo h2 { font-family: "Cambria", "Georgia", serif; font-size: 16px; font-weight: 700; margin: 4px 0 0; letter-spacing: 3px; color: #0a8a3f; padding-left: 90px; }

        .texto { font-size: 14px; margin: 10px 0; line-height: 1.5; }
        .subtitulo { font-family: "Cambria", "Georgia", serif; font-size: 13px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: #14532d; margin: 18px 0 6px; }

        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        table td, table th { border: 1px solid #000; padding: 6px 9px; vertical-align: top; }
        table td.etq { background: #c9d7ec; font-weight: 700; text-transform: uppercase; width: 22%; white-space: nowrap; }
        table td.val { width: 28%; }
        .texto-largo { white-space: pre-line; }

        /* Códigos: en el papel se reparten en columnas para ahorrar hojas cuando son muchos */
        table.codigos th { background: #c9d7ec; text-transform: uppercase; font-size: 11px; text-align: center; vertical-align: middle; }
        table.codigos td { vertical-align: middle; }
        table.codigos td.num { text-align: center; width: 8%; }
        table.codigos td.cod { font-weight: 700; font-size: 14px; letter-spacing: .5px; }
        table.codigos td.reg { width: 26%; text-align: center; font-size: 12px; }
        table.codigos td.reg .pendiente { color: #b45309; font-weight: 700; }
        table.codigos td.reg .listo { color: #166534; font-weight: 700; }
        table thead { display: table-header-group; }
        table tr { page-break-inside: avoid; }

        .firmas { display: flex; justify-content: center; gap: 110px; flex: 0 0 auto; margin-top: 50px; padding-bottom: 28px; page-break-inside: avoid; }
        .firma { flex: 0 0 260px; text-align: center; }
        .firma .linea { border-bottom: 1px solid #000; width: 220px; margin: 0 auto 8px; height: 1px; }
        .firma .dato { font-weight: 700; font-size: 14px; line-height: 1.4; }
        .firma .dato .rol { display: inline-block; margin-top: 4px; font-family: "Cambria", "Georgia", serif; text-transform: uppercase; letter-spacing: 1px; color: #0a8a3f; font-weight: 700; }

        .barra-acciones { width: 816px; margin: 20px auto 0; text-align: right; font-family: Arial, sans-serif; }
        .btn { display: inline-block; font-size: 14px; padding: 8px 18px; border-radius: 6px; border: none; cursor: pointer; text-decoration: none; }
        .btn-print { background: #0d6efd; color: #fff; }
        .btn-back { background: #6b7280; color: #fff; margin-left: 8px; }

        @media print {
            html, body { height: auto; margin: 0; }
            body { background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .hoja { box-shadow: none; margin: 0; width: 21.59cm; min-height: 27.94cm; padding: 1.1cm 1.3cm 1.2cm; }
            .barra-acciones { display: none; }
            @page { size: letter; margin: 0; }
        }
    </style>
</head>
<body>

    <div class="barra-acciones">
        <button class="btn btn-print" onclick="window.print()">Imprimir</button>
        <a class="btn btn-back" href="{{ route('lotes.show', $lote->id_lote) }}" onclick="if (window.opener && !window.opener.closed) { window.opener.focus(); window.close(); var h = this.href; setTimeout(function () { window.location.href = h; }, 300); return false; }">Volver</a>
        @include('partials.firma-aviso', ['empleado' => $lote->registrador])
    </div>

    @php
        $logoPath = public_path('img/logo-habitat.png');
        $logoExiste = file_exists($logoPath);
        $registrador = $lote->registrador;
        $nombreRegistrador = trim(($registrador->nombre_empleado ?? '') . ' ' . ($registrador->apellido_empleado ?? ''));
        $dinero = fn ($v) => 'Q ' . number_format((float) $v, 2);
    @endphp

    <div class="hoja">
        <div class="encabezado">
            <div class="logo">
                @if($logoExiste)
                    <img src="data:image/png;base64,{{ base64_encode(file_get_contents($logoPath)) }}" alt="Hábitat para la Humanidad Guatemala">
                @else
                    <div class="logo-fallback"><div class="l1">Hábitat</div><div class="l2">para la Humanidad®</div><div class="l3">Guatemala</div></div>
                @endif
            </div>
            <div class="titulo">
                <h1>OFICINA NACIONAL</h1>
                <h2>LOTE DE EQUIPO NUEVO</h2>
            </div>
        </div>

        <div class="centro">
            <p class="texto">Por este medio se hace constar el ingreso del siguiente <strong>LOTE</strong> de equipo nuevo, con el código contable asignado a cada equipo.</p>

            <div class="subtitulo">Datos del lote</div>
            <table>
                <tr>
                    <td class="etq">Lote:</td><td class="val"><strong>{{ $lote->numero_lote }}</strong></td>
                    <td class="etq">Fecha de compra:</td><td class="val">{{ $lote->fecha_compra->format('d/m/Y') }}</td>
                </tr>
                <tr>
                    <td class="etq">Proveedor:</td><td class="val">{{ $lote->proveedor }}</td>
                    <td class="etq">Factura / OC:</td><td class="val">{{ $lote->numero_factura ?: 'N/A' }}</td>
                </tr>
                <tr>
                    <td class="etq">Equipo:</td><td class="val">{{ $lote->tipoEquipo->nombre_tipo ?? 'N/A' }}</td>
                    <td class="etq">Marca / Modelo:</td><td class="val">{{ $lote->modelo->marca->nombre_marca ?? 'N/A' }} {{ $lote->modelo->nombre_modelo ?? '' }}</td>
                </tr>
                <tr>
                    <td class="etq">Cantidad:</td><td class="val">{{ $lote->cantidad }}</td>
                    <td class="etq">Precio por equipo:</td><td class="val">{{ $dinero($lote->precio_unitario) }}</td>
                </tr>
                <tr>
                    <td class="etq">Total del lote:</td><td class="val" colspan="3"><strong>{{ $dinero($lote->total) }}</strong></td>
                </tr>
                @if($lote->notas)
                    <tr><td class="etq">Notas:</td><td class="val texto-largo" colspan="3">{{ $lote->notas }}</td></tr>
                @endif
            </table>

            <div class="subtitulo">Códigos contables asignados ({{ $lote->codigos->count() }})</div>
            @if($lote->codigos->isEmpty())
                <p class="texto">Este lote se registró antes de asignar códigos contables.</p>
            @else
                <table class="codigos">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Código contable</th>
                            <th>Service Tag</th>
                            <th>Registro en Equipos</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($lote->codigos as $i => $c)
                            @php $equipo = $registrados->get(strtoupper($c->codigo_contable)); @endphp
                            <tr>
                                <td class="num">{{ $i + 1 }}</td>
                                <td class="cod">{{ $c->codigo_contable }}</td>
                                <td>{{ $equipo->st ?? '' }}</td>
                                <td class="reg">
                                    @if($equipo)
                                        <span class="listo">Registrado</span>
                                    @else
                                        <span class="pendiente">Pendiente</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="firmas">
            <div class="firma">
                <div class="linea" style="position:relative;">@include('partials.firma-imagen', ['empleado' => $registrador])</div>
                <div class="dato">
                    {{ $nombreRegistrador ?: 'Compras' }}<br>
                    {{ $registrador->puesto->nombre_puesto ?? '—' }}<br>
                    <span class="rol">Registra</span>
                </div>
            </div>
            <div class="firma">
                <div class="linea"></div>
                <div class="dato">
                    &nbsp;<br>
                    &nbsp;<br>
                    <span class="rol">Recibe</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 350); });
    </script>
</body>
</html>
