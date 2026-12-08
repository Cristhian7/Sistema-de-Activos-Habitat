<?php

namespace App\Http\Controllers\Lote;

use App\Http\Controllers\Controller;
use App\Models\Equipo\Equipo;
use App\Models\Lote\Lote;
use App\Models\Lote\LoteCodigo;
use App\Models\Marca\Marca;
use App\Models\Modelo\Modelo;
use App\Models\TipoEquipo\TipoEquipo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Lotes de equipo nuevo. Los registra el rol Compras (permisos lotes.*).
 * Al registrar el lote se asigna el código contable de cada equipo (uno por equipo).
 */
class LoteController extends Controller
{
    public function index()
    {
        $lotes = Lote::with(['tipoEquipo', 'modelo.marca', 'registrador', 'codigos'])
            ->withCount('equipos')
            ->orderByDesc('fecha_compra')
            ->orderByDesc('id_lote')
            ->get();

        return view('Lote.index', compact('lotes'));
    }

    public function create()
    {
        return view('Lote.create', $this->datosFormulario(null));
    }

    public function store(Request $request)
    {
        $this->limpiarTextos($request);

        $validador = validator($request->all(), $this->reglas(), $this->mensajes());
        $validador->after(fn (Validator $v) => $this->validarCodigos($v, $request, null));
        $validador->validate();

        $lote = DB::transaction(function () use ($request) {
            // El número lo genera el sistema; se calcula dentro de la transacción para no repetirlo
            $lote = Lote::create([
                'numero_lote'    => Lote::siguienteNumero(),
                'registrado_por' => Auth::user()?->empleado_id_empleado,
                'creado_en'      => now(),
            ] + $request->only($this->camposLote()));

            foreach (LoteCodigo::parsear($request->codigos) as $codigo) {
                LoteCodigo::create(['lote_id_lote' => $lote->id_lote, 'codigo_contable' => $codigo]);
            }

            return $lote;
        });

        return redirect()->route('lotes.show', $lote->id_lote)
            ->with('success', 'Lote ' . $lote->numero_lote . ' registrado con sus ' . $lote->cantidad . ' códigos de equipo.');
    }

    public function show($id)
    {
        $lote = Lote::with(['tipoEquipo', 'modelo.marca', 'registrador', 'codigos'])->withCount('equipos')->findOrFail($id);

        // Equipos ya registrados de este lote (sin cargar sus fotografías)
        $equipos = $lote->equipos()
            ->select(['id_equipo', 'codigo_contable', 'st', 'estado_id_estado', 'lote_id_lote'])
            ->with('estado')
            ->orderBy('codigo_contable')
            ->get();

        // Estado de cada código asignado: ya es un equipo registrado o sigue pendiente
        $registrados = $equipos->keyBy(fn ($e) => strtoupper($e->codigo_contable));

        return view('Lote.show', compact('lote', 'equipos', 'registrados'));
    }

    // Hoja del lote con el código contable de cada equipo (firma quien registró el lote)
    public function imprimir($id)
    {
        $lote = Lote::with(['tipoEquipo', 'modelo.marca', 'registrador.puesto', 'codigos'])->withCount('equipos')->findOrFail($id);

        // Equipos ya registrados de este lote (sin cargar sus fotografías), para marcar cada código
        $registrados = $lote->equipos()
            ->select(['id_equipo', 'codigo_contable', 'st', 'estado_id_estado', 'lote_id_lote'])
            ->get()
            ->keyBy(fn ($e) => strtoupper($e->codigo_contable));

        return view('Lote.print', compact('lote', 'registrados'));
    }

    public function edit($id)
    {
        $lote = Lote::with('codigos')->withCount('equipos')->findOrFail($id);

        return view('Lote.edit', $this->datosFormulario($lote));
    }

    public function update(Request $request, $id)
    {
        $lote = Lote::with('codigos')->withCount('equipos')->findOrFail($id);

        $this->limpiarTextos($request);

        $validador = validator($request->all(), $this->reglas(), $this->mensajes());
        $validador->after(fn (Validator $v) => $this->validarCodigos($v, $request, $lote));
        $validador->validate();

        // La cantidad no puede quedar por debajo de los equipos que ya se registraron de este lote
        if ((int) $request->cantidad < $lote->equipos_count) {
            return back()->withInput()->withErrors([
                'cantidad' => 'Ya hay ' . $lote->equipos_count . ' equipos registrados de este lote: la cantidad no puede ser menor.',
            ]);
        }

        // Con equipos ya registrados, los datos que ellos tomaron del lote no se cambian
        if ($lote->equipos_count > 0) {
            $cambios = [];

            if ((int) $request->tipo_equipo_id_tipo_equipo !== (int) $lote->tipo_equipo_id_tipo_equipo) $cambios['tipo_equipo_id_tipo_equipo'] = 'El tipo de equipo no se puede cambiar: el lote ya tiene equipos registrados.';
            if ((int) $request->modelo_id_modelo !== (int) $lote->modelo_id_modelo) $cambios['modelo_id_modelo'] = 'El modelo no se puede cambiar: el lote ya tiene equipos registrados.';
            if ($request->fecha_compra !== $lote->fecha_compra->format('Y-m-d')) $cambios['fecha_compra'] = 'La fecha de compra no se puede cambiar: el lote ya tiene equipos registrados.';
            if (round((float) $request->precio_unitario, 2) !== round((float) $lote->precio_unitario, 2)) $cambios['precio_unitario'] = 'El precio no se puede cambiar: el lote ya tiene equipos registrados.';

            if ($cambios) {
                return back()->withInput()->withErrors($cambios);
            }
        }

        DB::transaction(function () use ($request, $lote) {
            $lote->update($request->only($this->camposLote()));

            // Los códigos se sincronizan: se quitan los que ya no están y se agregan los nuevos
            $nuevos = LoteCodigo::parsear($request->codigos);
            $lote->codigos()->whereNotIn('codigo_contable', $nuevos)->delete();
            $actuales = $lote->codigos()->pluck('codigo_contable')->all();

            foreach (array_diff($nuevos, $actuales) as $codigo) {
                LoteCodigo::create(['lote_id_lote' => $lote->id_lote, 'codigo_contable' => $codigo]);
            }
        });

        return redirect()->route('lotes.show', $lote->id_lote)->with('success', 'Lote actualizado exitosamente.');
    }

    // Solo se elimina un lote sin equipos registrados
    public function destroy($id)
    {
        $lote = Lote::withCount('equipos')->findOrFail($id);

        if ($lote->equipos_count > 0) {
            return redirect()->route('lotes.index')->with('error',
                'No se puede eliminar el lote ' . $lote->numero_lote . ': ya tiene ' . $lote->equipos_count .
                ($lote->equipos_count === 1 ? ' equipo registrado.' : ' equipos registrados.'));
        }

        $lote->delete(); // sus códigos se eliminan en cascada

        return redirect()->route('lotes.index')->with('success', 'Lote ' . $lote->numero_lote . ' eliminado exitosamente.');
    }

    /**
     * Reglas de los códigos contables del lote:
     *  - exactamente uno por equipo (tantos como la cantidad),
     *  - formato válido y sin repetirse,
     *  - que no existan ya como equipo ni estén asignados a otro lote,
     *  - al editar: los códigos de equipos ya registrados de este lote no se pueden quitar.
     */
    private function validarCodigos(Validator $v, Request $request, ?Lote $lote): void
    {
        $codigos = LoteCodigo::parsear($request->codigos);

        if (!$codigos) {
            $v->errors()->add('codigos', 'Escribe el código contable de cada equipo del lote (uno por línea).');
            return;
        }

        $cantidad = (int) $request->cantidad;

        if ($cantidad > 0 && count($codigos) !== $cantidad) {
            $v->errors()->add('codigos', 'La cantidad es ' . $cantidad . ' pero escribiste ' . count($codigos) . ' códigos: debe haber uno por cada equipo.');
        }

        $invalidos = array_values(array_filter($codigos, fn ($c) => !preg_match(LoteCodigo::PATRON, $c)));
        if ($invalidos) {
            $v->errors()->add('codigos', 'Códigos con formato no válido (solo letras, números y . _ - /, sin espacios, máximo 45 caracteres): ' . implode(', ', array_slice($invalidos, 0, 5)) . (count($invalidos) > 5 ? '...' : ''));
        }

        $repetidos = array_keys(array_filter(array_count_values($codigos), fn ($n) => $n > 1));
        if ($repetidos) {
            $v->errors()->add('codigos', 'Códigos repetidos en la lista: ' . implode(', ', $repetidos) . '.');
        }

        // Equipos del propio lote: sus códigos son válidos aunque ya existan como equipo
        $propios = $lote ? $lote->equipos()->pluck('codigo_contable')->map(fn ($c) => strtoupper($c))->all() : [];

        $yaEquipo = Equipo::whereIn('codigo_contable', $codigos)->pluck('codigo_contable')->map(fn ($c) => strtoupper($c))->diff($propios)->values()->all();
        if ($yaEquipo) {
            $v->errors()->add('codigos', 'Ya existe un equipo con estos códigos: ' . implode(', ', array_slice($yaEquipo, 0, 5)) . (count($yaEquipo) > 5 ? '...' : '') . '.');
        }

        $enOtroLote = LoteCodigo::whereIn('codigo_contable', $codigos)
            ->when($lote, fn ($q) => $q->where('lote_id_lote', '!=', $lote->id_lote))
            ->with('lote')->get();
        if ($enOtroLote->isNotEmpty()) {
            $v->errors()->add('codigos', 'Estos códigos ya están asignados a otro lote: ' . $enOtroLote->map(fn ($c) => $c->codigo_contable . ' (' . ($c->lote->numero_lote ?? 'otro lote') . ')')->take(5)->implode(', ') . '.');
        }

        // No se puede quitar el código de un equipo que ya se registró
        $faltan = array_values(array_diff($propios, $codigos));
        if ($faltan) {
            $v->errors()->add('codigos', 'No puedes quitar los códigos de equipos ya registrados de este lote: ' . implode(', ', $faltan) . '.');
        }
    }

    private function camposLote(): array
    {
        return ['proveedor', 'numero_factura', 'fecha_compra', 'tipo_equipo_id_tipo_equipo', 'modelo_id_modelo', 'cantidad', 'precio_unitario', 'notas'];
    }

    private function datosFormulario(?Lote $lote): array
    {
        return [
            'lote'        => $lote,
            'tipos'       => TipoEquipo::orderBy('nombre_tipo')->get(),
            'marcas'      => Marca::orderBy('nombre_marca')->get(),
            'modelos'     => Modelo::orderBy('nombre_modelo')->get(),
            'proveedores' => Lote::select('proveedor')->distinct()->orderBy('proveedor')->pluck('proveedor'),
            // Códigos ya guardados (uno por línea) para mostrarlos al editar
            'codigosActuales' => $lote ? $lote->codigos->pluck('codigo_contable')->implode("\n") : '',
            'codigosUsados'   => $lote ? $lote->equipos()->pluck('codigo_contable')->map(fn ($c) => strtoupper($c))->all() : [],
        ];
    }

    private function limpiarTextos(Request $request): void
    {
        foreach (['proveedor', 'numero_factura', 'notas'] as $campo) {
            $valor = $request->input($campo);
            $request->merge([$campo => is_string($valor) ? trim(preg_replace('/[ \t]+/', ' ', $valor)) : $valor]);
        }
    }

    private function reglas(): array
    {
        return [
            'proveedor'                  => ['required', 'string', 'max:100'],
            'numero_factura'             => ['nullable', 'string', 'max:45'],
            'fecha_compra'               => ['required', 'date', 'before_or_equal:today'],
            'tipo_equipo_id_tipo_equipo' => ['required', 'integer', Rule::exists('tipo_equipo', 'id_tipo_equipo')],
            // El modelo define la marca (un modelo pertenece a una sola marca)
            'modelo_id_modelo'           => ['required', 'integer', Rule::exists('modelo', 'id_modelo')],
            'cantidad'                   => ['required', 'integer', 'min:1', 'max:9999'],
            'precio_unitario'            => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'codigos'                    => ['required', 'string', 'max:100000'],
            'notas'                      => ['nullable', 'string', 'max:1000'],
        ];
    }

    private function mensajes(): array
    {
        return [
            'proveedor.required'                   => 'El proveedor es obligatorio.',
            'proveedor.max'                        => 'El proveedor no puede superar los 100 caracteres.',
            'numero_factura.max'                   => 'La factura u orden de compra no puede superar los 45 caracteres.',
            'fecha_compra.required'                => 'La fecha de compra es obligatoria.',
            'fecha_compra.date'                    => 'La fecha de compra no es válida.',
            'fecha_compra.before_or_equal'         => 'La fecha de compra no puede ser futura.',
            'tipo_equipo_id_tipo_equipo.required'  => 'Seleccione el tipo de equipo.',
            'tipo_equipo_id_tipo_equipo.exists'    => 'El tipo de equipo seleccionado no existe.',
            'modelo_id_modelo.required'            => 'Seleccione la marca y el modelo.',
            'modelo_id_modelo.exists'              => 'El modelo seleccionado no existe.',
            'cantidad.required'                    => 'La cantidad de equipos es obligatoria.',
            'cantidad.integer'                     => 'La cantidad debe ser un número entero.',
            'cantidad.min'                         => 'La cantidad debe ser al menos 1.',
            'cantidad.max'                         => 'La cantidad no puede superar 9999 equipos.',
            'precio_unitario.required'             => 'El precio por equipo es obligatorio.',
            'precio_unitario.numeric'              => 'El precio debe ser un número.',
            'precio_unitario.min'                  => 'El precio no puede ser negativo.',
            'precio_unitario.max'                  => 'El precio es demasiado grande.',
            'codigos.required'                     => 'Escribe el código contable de cada equipo del lote (uno por línea).',
            'codigos.max'                          => 'La lista de códigos es demasiado larga.',
            'notas.max'                            => 'Las notas no pueden superar los 1000 caracteres.',
        ];
    }
}
