{{--
    Firma del empleado sobre la línea de firma de un documento (si la tiene registrada).
    Va dentro de <div class="linea" style="position:relative;">. Variable: $empleado (el que firma)
--}}
@php $uriFirma = \App\Support\Firma::dataUri($empleado->id_empleado ?? null); @endphp
@if($uriFirma)
    <img src="{{ $uriFirma }}" alt="Firma de {{ trim(($empleado->nombre_empleado ?? '') . ' ' . ($empleado->apellido_empleado ?? '')) }}"
         style="position:absolute; left:50%; transform:translateX(-50%); bottom:2px; max-width:200px; max-height:44px; mix-blend-mode:multiply;">
@endif
