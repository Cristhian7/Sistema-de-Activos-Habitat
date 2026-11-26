<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprobante de Venta #{{ $venta->id_venta }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: "Arial", "Georgia", "Times New Roman", serif; color: #1a1a1a; margin: 0; padding: 0; background: #e5e7eb; }
        .hoja {
            width: 816px; height: 1056px; margin: 20px auto; background: #fff; padding: 44px 56px 52px;
            box-shadow: 0 2px 14px rgba(0,0,0,.15); position: relative; overflow: hidden;
            display: flex; flex-direction: column;
        }
        .centro { flex: 1 1 auto; min-height: 0; }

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
        table td { border: 1px solid #000; padding: 6px 9px; vertical-align: top; }
        table td.etq { background: #c9d7ec; font-weight: 700; text-transform: uppercase; width: 22%; white-space: nowrap; }
        table td.val { width: 28%; }
        table td.precio { font-size: 16px; font-weight: 700; }
        .texto-largo { white-space: pre-line; }
        .clausula { font-size: 12px; color: #374151; margin-top: 14px; line-height: 1.5; }

        .firmas { display: flex; justify-content: center; gap: 110px; flex: 0 0 auto; margin-top: 50px; padding-bottom: 28px; }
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
            .hoja { box-shadow: none; margin: 0; width: 21.59cm; height: 27.94cm; padding: 1.1cm 1.3cm 1.2cm; overflow: hidden; }
            .barra-acciones { display: none; }
            @page { size: letter; margin: 0; }
        }
    </style>
</head>
<body>

    <div class="barra-acciones">
        <button class="btn btn-print" onclick="window.print()">Imprimir</button>
        <a class="btn btn-back" href="{{ route('ventas.index') }}" onclick="if (window.opener && !window.opener.closed) { window.opener.focus(); window.close(); var h = this.href; setTimeout(function () { window.location.href = h; }, 300); return false; }">Volver</a>
        @include('partials.firma-aviso', ['empleado' => $tecnico ?? null])
    </div>

    @php
        $logoPath = public_path('img/logo-habitat.png');
        $logoExiste = file_exists($logoPath);

        $equipo = $venta->equipo;
        $comprador = $venta->comprador;
        $nombreComprador = trim(($comprador->nombre_empleado ?? '') . ' ' . ($comprador->apellido_empleado ?? ''));
        $nombreTecnico = trim(($tecnico->nombre_empleado ?? '') . ' ' . ($tecnico->apellido_empleado ?? ''));
        $dinero = fn ($v) => $v !== null ? 'Q ' . number_format((float) $v, 2) : 'N/A';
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
                <h2>COMPROBANTE DE VENTA</h2>
            </div>
        </div>

        <div class="centro">
            <p class="texto">Por este medio se hace constar la <strong>VENTA</strong> del equipo que se describe a continuación, al colaborador que lo tenía asignado y ya cumplió su vida útil de {{ \App\Models\Equipo\Equipo::VIDA_UTIL_ANOS }} años.</p>

            <div class="subtitulo">Equipo</div>
            <table>
                <tr>
                    <td class="etq">Equipo:</td><td class="val">{{ $equipo->tipoEquipo->nombre_tipo ?? 'N/A' }}</td>
                    <td class="etq">Código:</td><td class="val">{{ $equipo->codigo_contable ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td class="etq">Marca:</td><td class="val">{{ $equipo->marca->nombre_marca ?? 'N/A' }}</td>
                    <td class="etq">Modelo:</td><td class="val">{{ $equipo->modelo->nombre_modelo ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td class="etq">Service Tag:</td><td class="val">{{ $equipo->st ?? 'N/A' }}</td>
                    <td class="etq">Fecha de compra:</td><td class="val">{{ $equipo->fecha_compra ? \Carbon\Carbon::parse($equipo->fecha_compra)->format('d/m/Y') : 'N/A' }}</td>
                </tr>
                <tr>
                    <td class="etq">Tiempo de uso:</td><td class="val">{{ $venta->tiempo_uso }}</td>
                    <td class="etq">Precio de compra:</td><td class="val">{{ $dinero($venta->precio_compra_original) }}</td>
                </tr>
                <tr>
                    <td class="etq">Valor en libros:</td><td class="val" colspan="3">{{ $dinero($venta->valor_libros) }}</td>
                </tr>
            </table>

            <div class="subtitulo">Comprador</div>
            <table>
                <tr>
                    <td class="etq">Nombre:</td><td class="val">{{ $nombreComprador ?: 'N/A' }}</td>
                    <td class="etq">Código L4:</td><td class="val">{{ $comprador->cod_l4 ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td class="etq">Puesto:</td><td class="val">{{ $comprador->puesto->nombre_puesto ?? 'N/A' }}</td>
                    <td class="etq">Afiliado:</td><td class="val">{{ $comprador->afiliado->nombre_afiliado ?? 'N/A' }}</td>
                </tr>
            </table>

            <div class="subtitulo">Venta</div>
            <table>
                <tr>
                    <td class="etq">Fecha de venta:</td><td class="val">{{ $venta->fecha_venta->format('d/m/Y') }}</td>
                    <td class="etq">Precio de venta:</td><td class="val precio">{{ $dinero($venta->precio_venta) }}</td>
                </tr>
                @if($venta->observaciones)
                    <tr>
                        <td class="etq">Observaciones:</td><td class="val texto-largo" colspan="3">{{ $venta->observaciones }}</td>
                    </tr>
                @endif
            </table>

            <p class="clausula">Con esta venta el equipo deja de formar parte del inventario de la fundación y el colaborador lo recibe en el estado en que se encuentra.</p>
        </div>

        <div class="firmas">
            <div class="firma">
                <div class="linea" style="position:relative;">@include('partials.firma-imagen', ['empleado' => $tecnico ?? null])</div>
                <div class="dato">
                    {{ $nombreTecnico ?: 'Técnico' }}<br>
                    {{ $tecnico->afiliado->nombre_afiliado ?? '—' }}<br>
                    <span class="rol">Emite</span>
                </div>
            </div>
            <div class="firma">
                <div class="linea"></div>
                <div class="dato">
                    {{ $nombreComprador ?: 'Comprador' }}<br>
                    {{ $comprador->puesto->nombre_puesto ?? '—' }}<br>
                    <span class="rol">Comprador</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 350); });
    </script>
</body>
</html>
