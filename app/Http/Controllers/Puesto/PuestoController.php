<?php

namespace App\Http\Controllers\Puesto;

use App\Http\Controllers\Controller;
use App\Models\Puesto\Puesto;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Catálogo de puestos de los empleados. Solo el Administrador (permisos puestos.*).
 */
class PuestoController extends Controller
{
    public function index()
    {
        $puestos = Puesto::withCount('empleados')->orderBy('nombre_puesto')->get();

        return view('Puesto.index', compact('puestos'));
    }

    public function create()
    {
        return view('Puesto.create');
    }

    public function store(Request $request)
    {
        $request->merge(['nombre_puesto' => $this->limpiar($request->input('nombre_puesto'))]);

        $request->validate([
            'nombre_puesto' => ['required', 'string', 'max:45', Rule::unique('puesto', 'nombre_puesto')],
        ], $this->mensajes());

        Puesto::create(['nombre_puesto' => $request->nombre_puesto]);

        return redirect()->route('puestos.index')->with('success', 'Puesto "' . $request->nombre_puesto . '" creado exitosamente.');
    }

    public function edit($id)
    {
        $puesto = Puesto::withCount('empleados')->findOrFail($id);

        return view('Puesto.edit', compact('puesto'));
    }

    public function update(Request $request, $id)
    {
        $puesto = Puesto::findOrFail($id);

        $request->merge(['nombre_puesto' => $this->limpiar($request->input('nombre_puesto'))]);

        $request->validate([
            'nombre_puesto' => ['required', 'string', 'max:45', Rule::unique('puesto', 'nombre_puesto')->ignore($puesto->id_puesto, 'id_puesto')],
        ], $this->mensajes());

        $puesto->update(['nombre_puesto' => $request->nombre_puesto]);

        return redirect()->route('puestos.index')->with('success', 'Puesto actualizado exitosamente.');
    }

    // Un puesto solo se elimina si ningún empleado lo tiene
    public function destroy($id)
    {
        $puesto = Puesto::withCount('empleados')->findOrFail($id);

        if ($puesto->empleados_count > 0) {
            return redirect()->route('puestos.index')->with('error',
                'No se puede eliminar el puesto "' . $puesto->nombre_puesto . '": lo tienen ' . $puesto->empleados_count .
                ($puesto->empleados_count === 1 ? ' empleado.' : ' empleados.'));
        }

        $puesto->delete();

        return redirect()->route('puestos.index')->with('success', 'Puesto "' . $puesto->nombre_puesto . '" eliminado exitosamente.');
    }

    // Sin espacios de más (inicio, fin y repetidos)
    private function limpiar($valor): ?string
    {
        return is_string($valor) ? trim(preg_replace('/\s+/', ' ', $valor)) : null;
    }

    private function mensajes(): array
    {
        return [
            'nombre_puesto.required' => 'El nombre del puesto es obligatorio.',
            'nombre_puesto.max'      => 'El nombre del puesto no puede superar los 45 caracteres.',
            'nombre_puesto.unique'   => 'Ya existe un puesto con ese nombre.',
        ];
    }
}
