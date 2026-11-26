@extends('layouts.app')

@section('title', 'Editar Lote - Control de Activos')

@section('content')
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 fw-bold text-dark"><i class="bi bi-boxes me-2"></i>Editar Lote {{ $lote->numero_lote }}</h1>
    <a href="{{ route('lotes.show', $lote->id_lote) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Volver al lote</a>
</div>

@include('Lote._form')
@endsection
