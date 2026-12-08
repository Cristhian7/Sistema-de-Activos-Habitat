{{--
    Formulario de lote (crear y editar).
    Variables: $lote (null al crear), $tipos, $marcas, $modelos, $proveedores
--}}
@php
    $bloqueado = $lote && $lote->equipos_count > 0;   // con equipos ya registrados, estos datos no se cambian
    $modeloActual = old('modelo_id_modelo', $lote->modelo_id_modelo ?? '');
    $marcaActual = old('marca_id_marca', $modelos->firstWhere('id_modelo', $modeloActual)->marca_id_marca ?? '');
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

@if($bloqueado)
    <div class="alert alert-info py-2 small">
        <i class="bi bi-info-circle me-1"></i>
        Este lote ya tiene {{ $lote->equipos_count }} {{ $lote->equipos_count === 1 ? 'equipo registrado' : 'equipos registrados' }}:
        el tipo, el modelo, la fecha y el precio ya no se pueden cambiar. Sí puedes cambiar el proveedor, la factura, las notas y la cantidad (nunca menor a los ya registrados).
    </div>
@endif

<form action="{{ $lote ? route('lotes.update', $lote->id_lote) : route('lotes.store') }}" method="POST" novalidate>
    @csrf
    @if($lote) @method('PUT') @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="row g-3">
                @if($lote)
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Número de lote</label>
                        <input type="text" class="form-control bg-light" value="{{ $lote->numero_lote }}" readonly>
                    </div>
                @endif

                <div class="col-md-4">
                    <label for="proveedor" class="form-label fw-semibold">Proveedor <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('proveedor') is-invalid @enderror" id="proveedor" name="proveedor"
                           value="{{ old('proveedor', $lote->proveedor ?? '') }}" maxlength="100" list="listaProveedores" required>
                    <datalist id="listaProveedores">
                        @foreach($proveedores as $p) <option value="{{ $p }}"> @endforeach
                    </datalist>
                </div>

                <div class="col-md-4">
                    <label for="numero_factura" class="form-label fw-semibold">Factura / orden de compra</label>
                    <input type="text" class="form-control @error('numero_factura') is-invalid @enderror" id="numero_factura" name="numero_factura"
                           value="{{ old('numero_factura', $lote->numero_factura ?? '') }}" maxlength="45">
                </div>

                <div class="col-md-4">
                    <label for="fecha_compra" class="form-label fw-semibold">Fecha de compra <span class="text-danger">*</span></label>
                    <input type="date" class="form-control @error('fecha_compra') is-invalid @enderror" id="fecha_compra" name="fecha_compra"
                           value="{{ old('fecha_compra', optional($lote?->fecha_compra)->format('Y-m-d') ?? date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" @readonly($bloqueado) required>
                </div>

                <div class="col-md-4">
                    <label for="tipo_equipo_id_tipo_equipo" class="form-label fw-semibold">Tipo de equipo <span class="text-danger">*</span></label>
                    <select class="form-select @error('tipo_equipo_id_tipo_equipo') is-invalid @enderror" id="tipo_equipo_id_tipo_equipo" name="tipo_equipo_id_tipo_equipo" required>
                        <option value="">Seleccione...</option>
                        @foreach($tipos as $tipo)
                            <option value="{{ $tipo->id_tipo_equipo }}" @selected(old('tipo_equipo_id_tipo_equipo', $lote->tipo_equipo_id_tipo_equipo ?? '') == $tipo->id_tipo_equipo)
                                    @disabled($bloqueado && ($lote->tipo_equipo_id_tipo_equipo ?? null) != $tipo->id_tipo_equipo)>{{ $tipo->nombre_tipo }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="marca_id_marca" class="form-label fw-semibold">Marca <span class="text-danger">*</span></label>
                    <select class="form-select" id="marca_id_marca" name="marca_id_marca" required>
                        <option value="">Seleccione...</option>
                        @foreach($marcas as $marca)
                            <option value="{{ $marca->id_marca }}" @selected($marcaActual == $marca->id_marca)
                                    @disabled($bloqueado && $marcaActual != $marca->id_marca)>{{ $marca->nombre_marca }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="modelo_id_modelo" class="form-label fw-semibold">Modelo <span class="text-danger">*</span></label>
                    <select class="form-select @error('modelo_id_modelo') is-invalid @enderror" id="modelo_id_modelo" name="modelo_id_modelo" required>
                        <option value="">Seleccione primero la marca...</option>
                        @foreach($modelos as $modelo)
                            <option value="{{ $modelo->id_modelo }}" data-marca="{{ $modelo->marca_id_marca }}" @selected($modeloActual == $modelo->id_modelo)>{{ $modelo->nombre_modelo }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">Si falta una marca o un modelo, pídele al Administrador que lo agregue en Catálogos.</div>
                </div>

                <div class="col-md-4">
                    <label for="cantidad" class="form-label fw-semibold">Cantidad de equipos <span class="text-danger">*</span></label>
                    <input type="number" class="form-control @error('cantidad') is-invalid @enderror" id="cantidad" name="cantidad"
                           value="{{ old('cantidad', $lote->cantidad ?? '') }}" min="{{ $lote->equipos_count ?? 1 }}" max="9999" step="1" required>
                </div>

                <div class="col-md-4">
                    <label for="precio_unitario" class="form-label fw-semibold">Precio por equipo (Q) <span class="text-danger">*</span></label>
                    <input type="number" class="form-control @error('precio_unitario') is-invalid @enderror" id="precio_unitario" name="precio_unitario"
                           value="{{ old('precio_unitario', $lote->precio_unitario ?? '') }}" min="0" step="0.01" @readonly($bloqueado) required>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Total del lote</label>
                    <input type="text" class="form-control bg-light" id="total_lote" readonly tabindex="-1">
                </div>

                <div class="col-md-12">
                    <label for="codigos" class="form-label fw-semibold">Códigos contables de los equipos <span class="text-danger">*</span></label>
                    <textarea class="form-control font-monospace @error('codigos') is-invalid @enderror" id="codigos" name="codigos" rows="6" spellcheck="false" autocomplete="off"
                              placeholder="CE-05001&#10;CE-05002&#10;CE-05003">{{ old('codigos', $codigosActuales ?? '') }}</textarea>
                    <div class="d-flex justify-content-between flex-wrap small mt-1">
                        <span class="form-text">Un código por línea (también se aceptan separados por coma). Debe haber uno por cada equipo y no se pueden repetir ni existir ya.</span>
                        <span id="contadorCodigos" class="fw-semibold"></span>
                    </div>
                    @if(!empty($codigosUsados))
                        <div class="form-text">Ya registrados como equipo (no se pueden quitar): {{ implode(', ', $codigosUsados) }}.</div>
                    @endif
                </div>

                <div class="col-md-12">
                    <label for="notas" class="form-label fw-semibold">Notas</label>
                    <textarea class="form-control @error('notas') is-invalid @enderror" id="notas" name="notas" rows="2" maxlength="1000"
                              placeholder="Especificaciones, garantía, condiciones de la compra...">{{ old('notas', $lote->notas ?? '') }}</textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-4 mb-5">
        <a href="{{ $lote ? route('lotes.show', $lote->id_lote) : route('lotes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> {{ $lote ? 'Guardar cambios' : 'Registrar lote' }}</button>
    </div>
</form>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var marca = document.getElementById('marca_id_marca');
        var modelo = document.getElementById('modelo_id_modelo');
        var bloqueado = {{ $bloqueado ? 'true' : 'false' }};

        // Solo se muestran los modelos de la marca elegida
        function filtrarModelos() {
            var m = marca.value, hayVisible = false;
            Array.from(modelo.options).forEach(function (op) {
                if (!op.dataset.marca) return;
                var visible = m !== '' && op.dataset.marca === m;
                op.hidden = !visible;
                op.disabled = !visible || (bloqueado && !op.selected);
                if (visible) hayVisible = true;
            });
            modelo.options[0].textContent = m === '' ? 'Seleccione primero la marca...' : (hayVisible ? 'Seleccione...' : 'Esta marca no tiene modelos');
            var actual = modelo.options[modelo.selectedIndex];
            if (actual && actual.dataset.marca && actual.dataset.marca !== m) modelo.value = '';
        }
        marca.addEventListener('change', filtrarModelos);
        filtrarModelos();

        // Total = cantidad x precio
        var cantidad = document.getElementById('cantidad'), precio = document.getElementById('precio_unitario'), total = document.getElementById('total_lote');
        function calcular() {
            var c = parseInt(cantidad.value, 10), p = parseFloat(precio.value);
            total.value = (isNaN(c) || isNaN(p)) ? '' : 'Q ' + (Math.round(c * p * 100) / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        cantidad.addEventListener('input', calcular); precio.addEventListener('input', calcular); calcular();

        // Contador de códigos: cuántos se escribieron contra la cantidad de equipos del lote
        var codigos = document.getElementById('codigos'), contador = document.getElementById('contadorCodigos');
        function contar() {
            var lista = codigos.value.split(/[\r\n,;]+/).map(function (c) { return c.trim().toUpperCase(); }).filter(function (c) { return c !== ''; });
            var unicos = new Set(lista).size, cant = parseInt(cantidad.value, 10);
            var texto = lista.length + (isNaN(cant) ? '' : ' de ' + cant) + ' códigos';
            var bien = !isNaN(cant) && lista.length === cant && unicos === lista.length;
            if (unicos !== lista.length) texto += ' (hay repetidos)';
            contador.textContent = texto;
            contador.className = 'fw-semibold ' + (bien ? 'text-success' : (lista.length ? 'text-danger' : 'text-muted'));
        }
        codigos.addEventListener('input', contar); cantidad.addEventListener('input', contar); contar();
    });
</script>
