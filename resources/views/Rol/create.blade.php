@extends('layouts.app')

@section('title', 'Nuevo Rol - Control de Activos')

@section('content')
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark"><i class="bi bi-shield-plus me-2"></i>Nuevo Rol</h1>
    <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Volver al listado</a>
</div>

@include('Rol._form')
@endsection
