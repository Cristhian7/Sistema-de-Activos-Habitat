{{--
    Formulario de rol (crear y editar).
    Variables: $rol (null al crear), $catalogo, $acciones, $actuales (permisos que ya tiene)
--}}
@php
    // Lo marcado en un intento anterior (si hubo error) tiene prioridad sobre lo guardado
    $marcados = old('permisos', $actuales);
@endphp

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ $rol ? route('roles.update', $rol->id_rol) : route('roles.store') }}" method="POST">
    @csrf
    @if($rol) @method('PUT') @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="row">
                <div class="col-md-6">
                    <label for="nombre_rol" class="form-label fw-semibold">Nombre del rol <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('nombre_rol') is-invalid @enderror" id="nombre_rol" name="nombre_rol"
                           value="{{ old('nombre_rol', $rol->nombre_rol ?? '') }}" maxlength="45" required>
                </div>
                @if($rol && $rol->empleados_count > 0)
                    <div class="col-md-6 d-flex align-items-end">
                        <span class="text-muted small">Lo tienen {{ $rol->empleados_count }} {{ $rol->empleados_count === 1 ? 'empleado' : 'empleados' }}: al cambiar sus permisos se les aplican a ellos.</span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h5 class="fw-bold text-primary mb-1"><i class="bi bi-shield-check me-2"></i>Permisos</h5>
            <p class="text-muted small">Marca lo que este rol puede hacer en cada módulo. Si marcas cualquier acción de un módulo, se agrega "Ver" de ese módulo porque sin entrar al listado no se puede usar el resto.</p>

            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Módulo</th>
                            @foreach(['ver', 'crear', 'editar', 'eliminar'] as $accion)
                                <th class="text-center">{{ $acciones[$accion] }}</th>
                            @endforeach
                            <th class="text-center">Otros</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($catalogo as $modulo => [$etiqueta, $accionesModulo])
                            <tr>
                                <td class="fw-semibold">{{ $etiqueta }}</td>
                                @foreach(['ver', 'crear', 'editar', 'eliminar'] as $accion)
                                    <td class="text-center">
                                        @if(in_array($accion, $accionesModulo, true))
                                            @php $clave = "$modulo.$accion"; @endphp
                                            <input type="checkbox" class="form-check-input permiso" name="permisos[]" value="{{ $clave }}"
                                                   data-modulo="{{ $modulo }}" data-accion="{{ $accion }}" id="p_{{ $modulo }}_{{ $accion }}"
                                                   @checked(in_array($clave, $marcados, true))>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="text-center">
                                    @foreach(array_diff($accionesModulo, ['ver', 'crear', 'editar', 'eliminar']) as $otra)
                                        @php $clave = "$modulo.$otra"; @endphp
                                        <label class="small text-nowrap">
                                            <input type="checkbox" class="form-check-input permiso" name="permisos[]" value="{{ $clave }}"
                                                   data-modulo="{{ $modulo }}" data-accion="{{ $otra }}" @checked(in_array($clave, $marcados, true))>
                                            {{ $acciones[$otra] ?? $otra }}
                                        </label>
                                    @endforeach
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-4 mb-5">
        <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> {{ $rol ? 'Guardar cambios' : 'Guardar' }}</button>
    </div>
</form>

<script>
    // Al marcar cualquier acción de un módulo se marca "Ver"; al quitar "Ver" se quitan las demás
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('input.permiso').forEach(function (caja) {
            caja.addEventListener('change', function () {
                var modulo = caja.dataset.modulo;
                var ver = document.querySelector('input.permiso[data-modulo="' + modulo + '"][data-accion="ver"]');
                if (!ver) return;
                if (caja.checked && caja !== ver) ver.checked = true;
                if (!caja.checked && caja === ver) {
                    document.querySelectorAll('input.permiso[data-modulo="' + modulo + '"]').forEach(function (otra) { otra.checked = false; });
                }
            });
        });
    });
</script>
