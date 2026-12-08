{{--
    Lote de compra del equipo (opcional). Al elegirlo se llenan fecha, precio, tipo, marca y modelo con los del lote,
    y el código contable se elige entre los que Compras asignó al lote.
    Variables: $lotes, $equipo (opcional, al editar)
--}}
@php
    $actual = old('lote_id_lote', $equipo->lote_id_lote ?? '');
    $codigoDelEquipo = isset($equipo) ? $equipo->codigo_contable : null;
@endphp
<label for="lote_id_lote" class="form-label fw-semibold">Lote de compra <span class="text-muted fw-normal">(opcional)</span></label>
<select class="form-select @error('lote_id_lote') is-invalid @enderror" id="lote_id_lote" name="lote_id_lote">
    <option value="">Sin lote</option>
    @foreach($lotes as $lote)
        <option value="{{ $lote->id_lote }}"
                data-fecha="{{ $lote->fecha_compra->format('Y-m-d') }}"
                data-precio="{{ $lote->precio_unitario }}"
                data-tipo="{{ $lote->tipo_equipo_id_tipo_equipo }}"
                data-marca="{{ $lote->modelo->marca_id_marca ?? '' }}"
                data-modelo="{{ $lote->modelo_id_modelo }}"
                data-codigos="{{ json_encode($lote->codigosPendientes((int) $lote->id_lote === (int) ($equipo->lote_id_lote ?? 0) ? $codigoDelEquipo : null)) }}"
                @selected($actual == $lote->id_lote)>
            {{ $lote->numero_lote }} · {{ $lote->proveedor }} · {{ $lote->modelo->marca->nombre_marca ?? '' }} {{ $lote->modelo->nombre_modelo ?? '' }}
            ({{ $lote->equipos_count }}/{{ $lote->cantidad }} registrados)
        </option>
    @endforeach
</select>
<div class="form-text" id="ayuda_lote">Si el equipo viene de un lote, la fecha y el precio de compra, el tipo y el modelo se toman del lote.</div>
@error('lote_id_lote')
    <div class="text-danger small mt-1">{{ $message }}</div>
@enderror

{{-- Códigos que Compras asignó al lote y que todavía no son equipo (aparece solo si el lote los tiene) --}}
<div id="bloqueCodigoLote" class="mt-2" style="display: none;">
    <label for="codigo_del_lote" class="form-label fw-semibold">Código asignado en el lote</label>
    <select class="form-select" id="codigo_del_lote"></select>
    <div class="form-text">Es el código contable que Compras asignó a este equipo. Se llena solo en el campo "Código Contable".</div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var lote = document.getElementById('lote_id_lote');
        var campos = { fecha: 'fecha_compra', precio: 'precio_compra', tipo: 'tipo_equipo_id_tipo_equipo', marca: 'marca_id_marca', modelo: 'modelo_id_modelo' };
        var codigo = document.getElementById('codigo_contable');
        var bloque = document.getElementById('bloqueCodigoLote');
        var selCodigo = document.getElementById('codigo_del_lote');

        function codigosDe(op) {
            try { return JSON.parse(op.dataset.codigos || '[]'); } catch (e) { return []; }
        }

        // Muestra los códigos pendientes del lote y pone el elegido en el campo Código Contable
        function aplicarCodigo(op, conLote) {
            var lista = conLote ? codigosDe(op) : [];

            if (!codigo) return;

            if (!lista.length) {
                bloque.style.display = 'none';
                selCodigo.innerHTML = '';
                codigo.readOnly = false;
                codigo.classList.remove('bg-light');
                return;
            }

            var actual = (codigo.value || '').trim().toUpperCase();
            selCodigo.innerHTML = '';
            lista.forEach(function (c) {
                var o = document.createElement('option'); o.value = c; o.textContent = c; selCodigo.appendChild(o);
            });
            // Si el código ya escrito es del lote se respeta; si no, se propone el primero pendiente
            selCodigo.value = lista.indexOf(actual) >= 0 ? actual : lista[0];
            codigo.value = selCodigo.value;
            codigo.readOnly = true;
            codigo.classList.add('bg-light');
            bloque.style.display = '';
        }

        function aplicar() {
            var op = lote.options[lote.selectedIndex];
            var conLote = !!(op && op.value);

            Object.keys(campos).forEach(function (clave) {
                var el = document.getElementById(campos[clave]);
                if (!el) return;
                if (conLote) {
                    el.value = op.dataset[clave];
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                }
                // Con lote estos datos no se editan a mano (el servidor igual usa los del lote)
                el.classList.toggle('bg-light', conLote);
                if (el.tagName === 'SELECT') {
                    Array.from(el.options).forEach(function (o) { o.disabled = conLote && o.value !== el.value && o.value !== ''; });
                } else {
                    el.readOnly = conLote;
                }
            });

            aplicarCodigo(op, conLote);
        }

        selCodigo.addEventListener('change', function () { if (codigo) codigo.value = selCodigo.value; });
        lote.addEventListener('change', aplicar);
        if (lote.value) aplicar();
    });
</script>
