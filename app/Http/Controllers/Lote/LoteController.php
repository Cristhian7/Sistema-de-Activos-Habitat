<?php

namespace App\Http\Controllers\Lote;

use App\Http\Controllers\Controller;
use App\Models\Lote\Lote;
use App\Models\Marca\Marca;
use App\Models\Modelo\Modelo;
use App\Models\TipoEquipo\TipoEquipo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Lotes de equipo nuevo. Los registra el rol Compras (permisos lotes.*).
 */
class LoteController extends Controller
{
    public function index()
    {
        $lotes = Lote::with(['tipoEquipo', 'modelo.marca', 'registrador'])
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
        $request->validate($this->reglas(), $this->mensajes());

        $lote = DB::transaction(function () use ($request) {
            // El número lo genera el sistema; se calcula dentro de la transacción para no repetirlo
            return Lote::create([
                'numero_lote'    => Lote::siguienteNumero(),
                'registrado_por' => Auth::user()?->empleado_id_empleado,
                'creado_en'      => now(),
            ] + $request->only($this->camposLote()));
        });

        return redirect()->route('lotes.show', $lote->id_lote)
            ->with('success', 'Lote ' . $lote->numero_lote . ' registrado exitosamente.');
    }

    public function show($id)
    {
        $lote = Lote::with(['tipoEquipo', 'modelo.marca', 'registrador'])->withCount('equipos')->findOrFail($id);

        // Equipos ya registrados de este lote (sin cargar sus fotografías)
        $equipos = $lote->equipos()
            ->select(['id_equipo', 'codigo_contable', 'st', 'estado_id_estado', 'lote_id_lote'])
            ->with('estado')
            ->orderBy('codigo_contable')
            ->get();

        return view('Lote.show', compact('lote', 'equipos'));
    }

    public function edit($id)
    {
        $lote = Lote::withCount('equipos')->findOrFail($id);

        return view('Lote.edit', $this->datosFormulario($lote));
    }

    public function update(Request $request, $id)
    {
        $lote = Lote::withCount('equipos')->findOrFail($id);

        $this->limpiarTextos($request);
        $request->validate($this->reglas(), $this->mensajes());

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

        $lote->update($request->only($this->camposLote()));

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

        $lote->delete();

        return redirect()->route('lotes.index')->with('success', 'Lote ' . $lote->numero_lote . ' eliminado exitosamente.');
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
            'notas.max'                            => 'Las notas no pueden superar los 1000 caracteres.',
        ];
    }
}
