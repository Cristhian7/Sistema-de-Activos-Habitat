@extends('layouts.app')

@section('title', 'Carga masiva - Control de Activos')

@section('content')

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark"><i class="bi bi-file-earmark-arrow-up me-2"></i>Carga masiva del inventario</h1>
    <a href="{{ route('importacion.plantilla') }}" class="btn btn-outline-success btn-sm">
        <i class="bi bi-file-earmark-spreadsheet me-1"></i> Descargar plantilla
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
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

@if($pendiente)
    <div class="alert alert-info d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div><i class="bi bi-hourglass-split me-1"></i> Tienes una carga sin confirmar: <strong>{{ $pendiente['original'] }}</strong>.</div>
        <a href="{{ route('importacion.revision') }}" class="btn btn-sm btn-primary">Ver la revisión</a>
    </div>
@endif

<div class="row g-4 mb-5">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm p-4 h-100">
            <h5 class="fw-bold text-primary mb-3"><i class="bi bi-upload me-2"></i>Subir el Excel</h5>
            <form action="{{ route('importacion.analizar') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="file" name="archivo" class="form-control mb-3" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i> Revisar archivo</button>
                <div class="form-text mt-2">Solo .xlsx, máximo 15 MB y {{ \App\Support\Importacion\ImportadorInventario::MAX_FILAS }} filas. Al revisar no se guarda nada todavía.</div>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm p-4 h-100">
            <h5 class="fw-bold text-primary mb-3"><i class="bi bi-info-circle me-2"></i>Cómo funciona</h5>
            <ol class="small mb-0 ps-3">
                <li class="mb-1">El Excel debe tener estas columnas (en cualquier orden): <strong>CUENTA CONTABLE, CODIGO ACTIVO, FECHA, CANTIDAD, DESCRIPCION, VALOR, RESPONSABLE, COD.RES (L4) y OFICINA</strong>. La de VALOR EN LIBROS se ignora: el sistema calcula la depreciación.</li>
                <li class="mb-1">Solo se cargan las filas de <strong>Equipo de computadora</strong>. Las demás cuentas se omiten.</li>
                <li class="mb-1">Cada fila es <strong>un equipo</strong> (cantidad 1) con su código. El código L4 del responsable es obligatorio.</li>
                <li class="mb-1">Si el L4 no existe se crea al empleado (rol Colaborador, puesto "Sin puesto"). La oficina es su afiliado y se crea si no existe.</li>
                <li class="mb-1">Tipo, marca, modelo, procesador, RAM y almacenamiento se toman de la descripción cuando se reconocen. Lo que no, queda para completar después, igual que las fotos.</li>
                <li class="mb-1">A cada equipo se le crea su traslado al responsable con la fecha de hoy, con el <strong>documento firmado pendiente</strong>.</li>
                <li>Los equipos que ya existen se omiten, así puedes volver a subir el mismo archivo. Si hay alguna fila con error <strong>no se guarda nada</strong> hasta corregirla.</li>
            </ol>
        </div>
    </div>
</div>
@endsection
