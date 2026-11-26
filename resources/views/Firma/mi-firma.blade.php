@extends('layouts.app')

@section('title', 'Mi firma - Control de Activos')

@section('content')

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark"><i class="bi bi-pen me-2"></i>Mi firma</h1>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<p class="text-muted">
    Tu firma se coloca sola en los documentos que emites (traslados, bajas, mantenimientos, tarjetas de responsabilidad y ventas),
    en la línea de quien entrega o realiza. La otra persona firma a mano al imprimir.
</p>

<div class="row g-4 mb-5">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm p-4 h-100">
            <h5 class="fw-bold text-primary mb-3"><i class="bi bi-check2-square me-2"></i>Firma actual</h5>
            @if($firma)
                <div class="border rounded p-3 bg-white text-center mb-2">
                    <img src="{{ $firma }}" alt="Mi firma" style="max-width: 100%; max-height: 120px;">
                </div>
                <div class="small text-muted mb-3">Guardada el {{ \Carbon\Carbon::parse($fecha)->format('d/m/Y H:i') }}</div>
                <form action="{{ route('firma.eliminar') }}" method="POST" onsubmit="return confirm('¿Eliminar tu firma? Los documentos saldrán sin firma.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i> Eliminar mi firma</button>
                </form>
            @else
                <div class="text-muted border rounded p-4 text-center">
                    <i class="bi bi-pen fs-1 d-block mb-2"></i>
                    Todavía no registras tu firma. Los documentos que emitas saldrán sin ella.
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm p-4 mb-4">
            <h5 class="fw-bold text-primary mb-1"><i class="bi bi-vector-pen me-2"></i>Dibujar mi firma</h5>
            <p class="text-muted small">Fírmate dentro del recuadro con el mouse, el dedo o un lápiz táctil.</p>
            <form action="{{ route('firma.guardar') }}" method="POST" id="formDibujo">
                @csrf
                <input type="hidden" name="dibujo" id="dibujo">
                <canvas id="lienzo" width="700" height="220" class="border rounded bg-white w-100" style="touch-action: none; cursor: crosshair; max-width: 700px;"></canvas>
                <div class="d-flex gap-2 mt-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimpiar"><i class="bi bi-eraser me-1"></i> Limpiar</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="btnGuardarDibujo"><i class="bi bi-save me-1"></i> Guardar firma dibujada</button>
                </div>
                <div class="text-danger small mt-2 d-none" id="avisoVacio">Dibuja tu firma antes de guardar.</div>
            </form>
        </div>

        <div class="card border-0 shadow-sm p-4">
            <h5 class="fw-bold text-primary mb-1"><i class="bi bi-image me-2"></i>Subir una imagen de mi firma</h5>
            <p class="text-muted small">PNG, JPG o WEBP, máximo {{ $maxKb }} KB. Lo mejor es una foto o escaneo de tu firma en papel blanco, bien recortada (con fondo transparente se ve mejor).</p>
            <form action="{{ route('firma.guardar') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="input-group" style="max-width: 560px;">
                    <input type="file" name="archivo" class="form-control" accept="image/png,image/jpeg,image/webp" required>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1"></i> Subir</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Dibujo de la firma con mouse, dedo o lápiz (PNG con fondo transparente)
    document.addEventListener('DOMContentLoaded', function () {
        var lienzo = document.getElementById('lienzo');
        var ctx = lienzo.getContext('2d');
        var dibujando = false, hayTrazo = false;

        ctx.lineWidth = 2.6; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.strokeStyle = '#111';

        function punto(e) {
            var r = lienzo.getBoundingClientRect();
            return { x: (e.clientX - r.left) * lienzo.width / r.width, y: (e.clientY - r.top) * lienzo.height / r.height };
        }
        lienzo.addEventListener('pointerdown', function (e) {
            dibujando = true; lienzo.setPointerCapture(e.pointerId);
            var p = punto(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); ctx.lineTo(p.x + 0.01, p.y + 0.01); ctx.stroke(); hayTrazo = true;
            document.getElementById('avisoVacio').classList.add('d-none');
        });
        lienzo.addEventListener('pointermove', function (e) {
            if (!dibujando) return;
            var p = punto(e); ctx.lineTo(p.x, p.y); ctx.stroke();
        });
        ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (n) { lienzo.addEventListener(n, function () { dibujando = false; }); });

        document.getElementById('btnLimpiar').addEventListener('click', function () {
            ctx.clearRect(0, 0, lienzo.width, lienzo.height); hayTrazo = false;
        });
        document.getElementById('formDibujo').addEventListener('submit', function (e) {
            if (!hayTrazo) { e.preventDefault(); document.getElementById('avisoVacio').classList.remove('d-none'); return; }
            document.getElementById('dibujo').value = lienzo.toDataURL('image/png');
        });
    });
</script>
@endsection
