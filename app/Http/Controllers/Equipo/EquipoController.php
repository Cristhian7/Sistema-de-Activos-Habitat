<?php

namespace App\Http\Controllers\Equipo;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Equipo\Equipo;
use App\Models\TipoEquipo\TipoEquipo;
use App\Models\Marca\Marca;
use App\Models\Modelo\Modelo;
use App\Models\Estado\Estado;
use App\Models\Lote\Lote;
use App\Models\Lote\LoteCodigo;
use Illuminate\Support\Facades\Validator;

class EquipoController extends Controller
{
    // Listado de equipos
    public function index()
    {
        // El listado no muestra fotos: no se cargan (cada una pesa cientos de KB)
        $equipos = Equipo::select(Equipo::columnasSinImagen())->with(['tipoEquipo', 'estado', 'modelo.marca', 'asignacionActual.empleado'])->get();
        return view('equipo.index', compact('equipos'));
    }

    // Formulario de creación
    public function create()
    {
        $tipos = TipoEquipo::all();
        $marcas = Marca::all();
        $modelos = Modelo::all();
        $estados = Estado::all();
        // Estado inicial de todo equipo nuevo, leído de la tabla estado
        $estadoActivo = Estado::findOrFail(Estado::idActivo());

        $lotes = $this->lotesDisponibles();

        return view('equipo.create', compact('tipos', 'marcas', 'modelos', 'estados', 'estadoActivo', 'lotes'));
    }

    // Guardar nuevo equipo
    public function store(Request $request)
{
    // Normaliza el código (sin espacios y en mayúsculas) para que no se cuelen duplicados como "ce-04728 "
    $request->merge([
        'codigo_contable' => strtoupper(trim((string) $request->input('codigo_contable'))),
    ]);

    $validator = Validator::make($request->all(), [
        'codigo_contable' => 'required|string|max:45|unique:equipo',
        'nombre_equipo' => 'required|string|max:45',
        'tipo_equipo_id_tipo_equipo' => 'required|integer',
        'marca_id_marca' => 'required|integer', // Asegúrate que coincida con el name de tu select (marca_id_marca o marca_id)
        'modelo_id_modelo' => 'required|integer',
        'procesador' => 'required|string|max:45',
        'ram' => 'required|string|max:45',
        'tipo_ram' => 'required|string|max:45',
        'ssd' => 'required|string|max:45',
        'st' => 'required|string|max:45',
        'ex' => 'required|string|max:45',
        'fecha_compra' => 'required|date',
        'precio_compra' => 'required|numeric|min:0',
        'lote_id_lote' => 'nullable|integer|exists:lote,id_lote',
        'estado_id_estado' => 'required|integer',
        'notas_adicionales' => 'required|string|max:1000',
        // Si ya hay una imagen temporal guardada, permitimos que el archivo sea opcional en este intento fallido
        'imagen_equipo' => 'required_without:temp_imagen_equipo|image|max:5120',
        'imagen_codigo' => 'required_without:temp_imagen_codigo|image|max:5120',
    ], [
        // Mensajes personalizados
        'codigo_contable.required' => 'El código contable es obligatorio.',
        'codigo_contable.unique' => 'El código contable ya existe. No se pueden registrar dos equipos con el mismo código.',
        'nombre_equipo.required' => 'El nombre del equipo es obligatorio.',
        'tipo_equipo_id_tipo_equipo.required' => 'Debe seleccionar un tipo de equipo.',
        'marca_id_marca.required' => 'Debe seleccionar una marca.',
        'modelo_id_modelo.required' => 'Debe seleccionar un modelo.',
        'procesador.required' => 'Debe ingresar el procesador del equipo.',
        'ram.required' => 'Debe ingresar la RAM del equipo.',
        'tipo_ram.required' => 'Debe ingresar el tipo de RAM del equipo.',
        'ssd.required' => 'Debe ingresar la capacidad de almacenamiento del disco del equipo.',
        'st.required' => 'Debe ingresar el service tag del equipo.',
        'ex.required' => 'Debe ingresar el express code del equipo.',
        'fecha_compra.required' => 'Debe ingresar la fecha de compra del equipo.',
        'precio_compra.required' => 'Debe ingresar el precio de compra del equipo.',
        'notas_adicionales.required' => 'Debe ingresar el motivo del cual se configuró este equipo.',
        'imagen_equipo.required' => 'Debe ingresar la fotografía del equipo completo',
        'imagen_equipo.required_without' => 'Debe ingresar la fotografía del equipo completo',
        'imagen_codigo.required' => 'Debe ingresar la fotografía del código contable del equipo',
        'imagen_codigo.required_without' => 'Debe ingresar la fotografía del código contable del equipo',
    ]);

    // Un equipo ligado a un lote: el lote debe tener cupo (no más equipos que su cantidad)
    $validator->after(function ($validator) use ($request) {
        // El código contable debe ser uno de los que Compras asignó al lote (y un código de lote no se usa sin su lote)
        if (!$validator->errors()->has('codigo_contable') && !$validator->errors()->has('lote_id_lote')) {
            if ($mensaje = $this->errorDeCodigoLote((string) $request->codigo_contable, $request->lote_id_lote)) {
                $validator->errors()->add('codigo_contable', $mensaje);
            }
        }

        if ($request->filled('lote_id_lote') && !$validator->errors()->has('lote_id_lote')) {
            $lote = Lote::withCount('equipos')->find($request->lote_id_lote);

            if ($lote && $lote->equipos_count >= $lote->cantidad) {
                $validator->errors()->add('lote_id_lote', 'El lote ' . $lote->numero_lote . ' ya tiene registrados todos sus equipos (' . $lote->cantidad . ').');
            }
        }
    });

    // Si la validación falla, retenemos las imágenes convirtiéndolas a Base64 temporalmente
    if ($validator->fails()) {
        $inputData = $request->all();

        if ($request->hasFile('imagen_equipo')) {
            $file = $request->file('imagen_equipo');
            $inputData['temp_imagen_equipo'] = base64_encode(file_get_contents($file->getRealPath()));
        }

        if ($request->hasFile('imagen_codigo')) {
            $file = $request->file('imagen_codigo');
            $inputData['temp_imagen_codigo'] = base64_encode(file_get_contents($file->getRealPath()));
        }

        return redirect()->back()
            ->withErrors($validator)
            ->withInput($inputData);
    }

    // El valor en libros no se captura: lo calcula el sistema (depreciación a 3 años desde la fecha de compra)
    $data = $request->except('valor_libros');
    // Todo equipo nuevo nace Activo (id leído de la tabla estado)
    $data['estado_id_estado'] = Estado::idActivo();

    // Con lote, la fecha, el precio, el tipo y el modelo salen del lote (una sola fuente de verdad)
    $data = $this->aplicarLote($data);

    // Procesar imagen del equipo (si se subió archivo nuevo o si se recupera del respaldo temporal)
    if ($request->hasFile('imagen_equipo')) {
        $data['imagen_equipo'] = file_get_contents($request->file('imagen_equipo')->getRealPath());
    } elseif ($request->filled('temp_imagen_equipo')) {
        $data['imagen_equipo'] = base64_decode($request->input('temp_imagen_equipo'));
    }

    // Procesar imagen del código (si se subió archivo nuevo o si se recupera del respaldo temporal)
    if ($request->hasFile('imagen_codigo')) {
        $data['imagen_codigo'] = file_get_contents($request->file('imagen_codigo')->getRealPath());
    } elseif ($request->filled('temp_imagen_codigo')) {
        $data['imagen_codigo'] = base64_decode($request->input('temp_imagen_codigo'));
    }

    // Limpiamos los campos temporales para que Eloquent no intente guardarlos en columnas que no existen en la tabla
    unset($data['temp_imagen_equipo'], $data['temp_imagen_codigo']);

    Equipo::create($data);

    return redirect()->route('equipos.index')->with('success', 'Equipo registrado exitosamente.');
}

    /**
     * Compras asigna el código contable de cada equipo al registrar el lote. Aquí se cuida que:
     *  - un equipo de un lote use uno de los códigos de ese lote (si el lote tiene códigos asignados),
     *  - un código asignado a un lote no se use sin elegir ese lote.
     * Devuelve el mensaje de error o null si todo está bien.
     */
    private function errorDeCodigoLote(string $codigo, $loteId): ?string
    {
        $codigo = strtoupper(trim($codigo));

        if ($codigo === '') {
            return null;
        }

        if ($loteId) {
            $lote = Lote::with('codigos')->find($loteId);

            if ($lote && $lote->codigos->isNotEmpty() && !$lote->codigos->pluck('codigo_contable')->contains($codigo)) {
                $pendientes = $lote->codigosPendientes();

                return 'El código ' . $codigo . ' no es de este lote (' . $lote->numero_lote . ').'
                    . ($pendientes ? ' Códigos pendientes: ' . implode(', ', array_slice($pendientes, 0, 8)) . (count($pendientes) > 8 ? '...' : '') . '.' : '');
            }

            return null;
        }

        $reservado = LoteCodigo::with('lote')->where('codigo_contable', $codigo)->first();

        return $reservado
            ? 'El código ' . $codigo . ' está asignado al lote ' . ($reservado->lote->numero_lote ?? '') . ': elige ese lote en el campo "Lote de compra".'
            : null;
    }
    // Lotes a los que todavía se les pueden ligar equipos (más el actual del equipo al editar)
    private function lotesDisponibles($actual = null)
    {
        return Lote::with(['tipoEquipo', 'modelo.marca', 'codigos'])->withCount('equipos')
            ->orderByDesc('fecha_compra')->orderByDesc('id_lote')
            ->get()
            ->filter(fn ($l) => $l->equipos_count < $l->cantidad || (int) $l->id_lote === (int) $actual)
            ->values();
    }

    // Copia del lote la fecha y el precio de compra, el tipo y el modelo
    private function aplicarLote(array $data): array
    {
        $lote = Lote::find($data['lote_id_lote'] ?? null);

        if ($lote) {
            $data['fecha_compra'] = $lote->fecha_compra->format('Y-m-d');
            $data['precio_compra'] = $lote->precio_unitario;
            $data['tipo_equipo_id_tipo_equipo'] = $lote->tipo_equipo_id_tipo_equipo;
            $data['modelo_id_modelo'] = $lote->modelo_id_modelo;
        }

        return $data;
    }

    // Fotografía de un equipo ("equipo" = equipo completo, "codigo" = código contable).
    // Se entrega por aquí y no dentro de la página, para no cargar las vistas con binarios.
    public function imagen($id, $tipo)
    {
        abort_unless(in_array($tipo, ['equipo', 'codigo'], true), 404);

        $columna = $tipo === 'codigo' ? 'imagen_codigo' : 'imagen_equipo';
        $binario = Equipo::where('id_equipo', $id)->value($columna);

        abort_if($binario === null || $binario === '', 404);

        // El tipo se detecta por el contenido real: si no es una imagen conocida, no se entrega
        $info = @getimagesizefromstring($binario);
        $mime = $info['mime'] ?? null;
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true), 404);

        return response($binario, 200, [
            'Content-Type'           => $mime,
            'Content-Disposition'    => 'inline; filename="equipo-' . (int) $id . '-' . $tipo . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, max-age=3600',
        ]);
    }
    // Formulario de edición
    public function edit($id)
    {
        $equipo = Equipo::with('modelo.marca')->findOrFail($id);
        $tipos = TipoEquipo::all();
        $marcas = Marca::all();
        $modelos = Modelo::all();
        $estados = Estado::all();

        $lotes = $this->lotesDisponibles($equipo->lote_id_lote);

        return view('equipo.edit', compact('equipo', 'tipos', 'marcas', 'modelos', 'estados', 'lotes'));
    }

    // Actualizar equipo
    public function update(Request $request, $id)
{
   // dd($request->all());

    $request->merge([
        'codigo_contable' => strtoupper(trim((string) $request->input('codigo_contable'))),
    ]);

    $request->validate([
        'codigo_contable'            => 'required|string|max:45|unique:equipo,codigo_contable,' . $id . ',id_equipo',
        'nombre_equipo'              => 'required|string|max:45',
        'tipo_equipo_id_tipo_equipo' => 'required|integer',
        'marca_id_marca'             => 'required|integer', // <--- ¡Incluido y validado correctamente![cite: 11]
        'modelo_id_modelo'           => 'required|integer',
        'estado_id_estado'           => 'required|integer',
        'fecha_compra'               => 'nullable|date',
        'precio_compra'              => 'nullable|numeric|min:0',
        'imagen_equipo'              => 'nullable|image|max:2048',
        'imagen_codigo'              => 'nullable|image|max:2048',
    ], [
        // Mensajes personalizados en español
        'codigo_contable.required'            => 'El código contable es obligatorio.',
        'codigo_contable.unique'              => 'El código contable ya existe. No se pueden registrar dos equipos con el mismo código.',
        'nombre_equipo.required'              => 'El nombre del equipo es obligatorio.',
        'tipo_equipo_id_tipo_equipo.required' => 'Debe seleccionar un tipo de equipo.',
        'marca_id.required'                   => 'Debe seleccionar una marca.',
        'modelo_id_modelo.required'           => 'Debe seleccionar un modelo.',
        'imagen_equipo.image'                 => 'La fotografía del equipo debe ser un archivo de imagen válido.',
        'imagen_equipo.max'                   => 'La fotografía del equipo no debe superar los 2MB.',
        'imagen_codigo.image'                 => 'La fotografía del código contable debe ser un archivo de imagen válido.',
        'imagen_codigo.max'                   => 'La fotografía del código contable no debe superar los 2MB.',
    ]);


    $equipo = Equipo::findOrFail($id);
    // El valor en libros lo calcula el sistema; nunca se toma del formulario
    $data = $request->except(['_token', '_method', 'valor_libros']);

    // Ligar o cambiar de lote: el lote debe existir y tener cupo (si ya es su lote actual, no cuenta de nuevo)
    if ($request->filled('lote_id_lote')) {
        $lote = Lote::withCount('equipos')->find($request->lote_id_lote);

        if (!$lote) {
            return back()->withInput()->withErrors(['lote_id_lote' => 'El lote seleccionado no existe.']);
        }

        if ((int) $equipo->lote_id_lote !== (int) $lote->id_lote && $lote->equipos_count >= $lote->cantidad) {
            return back()->withInput()->withErrors(['lote_id_lote' => 'El lote ' . $lote->numero_lote . ' ya tiene registrados todos sus equipos (' . $lote->cantidad . ').']);
        }

        // La fecha, el precio, el tipo y el modelo salen del lote
        $data = $this->aplicarLote($data);
    } else {
        $data['lote_id_lote'] = null;
    }

    // El código debe ser del lote elegido; un código asignado a un lote no se usa sin él
    if ($mensaje = $this->errorDeCodigoLote((string) $request->codigo_contable, $request->lote_id_lote)) {
        return back()->withInput()->withErrors(['codigo_contable' => $mensaje]);
    }

    // Manejo de la imagen del equipo
    if ($request->hasFile('imagen_equipo')) {
        $data['imagen_equipo'] = file_get_contents($request->file('imagen_equipo')->getRealPath());
    } else {
        unset($data['imagen_equipo']);
    }

    // Manejo de la imagen del código contable
    if ($request->hasFile('imagen_codigo')) {
        $data['imagen_codigo'] = file_get_contents($request->file('imagen_codigo')->getRealPath());
    } else {
        unset($data['imagen_codigo']);
    }

    $equipo->update($data);

    return redirect()->route('equipos.index')->with('success', 'Equipo actualizado exitosamente.');
}

    // Eliminar equipo
    public function destroy($id)
    {
        $equipo = Equipo::findOrFail($id);
        //$equipo->delete();

        $equipo->update([ 'estado_id_estado' => Estado::idBaja() ]); // Estado "Baja" leído de la tabla estado

        return redirect()->route('equipos.index')->with('success', 'Equipo dado de baja exitosamente.');
    }
}