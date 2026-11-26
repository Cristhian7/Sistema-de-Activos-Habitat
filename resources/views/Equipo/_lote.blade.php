{{--
    Lote de compra del equipo (opcional). Al elegirlo se llenan fecha, precio, tipo, marca y modelo con los del lote.
    Variables: $lotes, $equipo (opcional, al editar)
--}}
@php $actual = old('lote_id_lote', $equipo->lote_id_lote ?? ''); @endphp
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

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var lote = document.getElementById('lote_id_lote');
        var campos = { fecha: 'fecha_compra', precio: 'precio_compra', tipo: 'tipo_equipo_id_tipo_equipo', marca: 'marca_id_marca', modelo: 'modelo_id_modelo' };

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
        }

        lote.addEventListener('change', aplicar);
        if (lote.value) aplicar();
    });
</script>
