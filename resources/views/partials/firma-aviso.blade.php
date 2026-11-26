{{--
    Aviso (solo en pantalla, no se imprime) cuando quien firma el documento todavía no registra su firma.
    Variable: $empleado (el que firma)
--}}
@php
    $idFirma = $empleado->id_empleado ?? null;
    $esPropia = $idFirma && (int) $idFirma === (int) (auth()->user()?->empleado_id_empleado);
@endphp
@if($idFirma && !\App\Support\Firma::tiene($idFirma))
    <span style="float:left; max-width:560px; text-align:left; font-size:13px; background:#fff3cd; border:1px solid #ffe69c; color:#664d03; border-radius:6px; padding:6px 10px;">
        @if($esPropia)
            Todavía no tienes tu firma registrada, por eso este documento sale sin ella.
            <a href="{{ route('firma.mostrar') }}" target="_blank" style="color:#664d03; font-weight:700;">Regístrala en Mi firma</a>.
        @else
            {{ trim(($empleado->nombre_empleado ?? '') . ' ' . ($empleado->apellido_empleado ?? '')) }} todavía no registra su firma: este documento sale sin ella.
        @endif
    </span>
@endif
