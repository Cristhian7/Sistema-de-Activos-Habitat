<?php

namespace App\Http\Controllers\Rol;

use App\Http\Controllers\Controller;
use App\Models\Rol\Rol;
use App\Support\Permisos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Roles y sus permisos. Solo el Administrador (acceso total): "roles.*" no está en el catálogo,
 * así que ningún otro rol puede recibirlo.
 */
class RolController extends Controller
{
    public function index()
    {
        $roles = Rol::withCount('empleados')->orderBy('id_rol')->get()->each(function (Rol $rol) {
            $rol->total = Permisos::esTotal($rol->id_rol);
            $rol->cantidad_permisos = count(Permisos::permisosDe($rol->id_rol));
        });

        return view('Rol.index', compact('roles'));
    }

    public function create()
    {
        return view('Rol.create', $this->datosFormulario(null));
    }

    public function store(Request $request)
    {
        $request->merge(['nombre_rol' => $this->limpiar($request->input('nombre_rol'))]);

        $request->validate($this->reglas(), $this->mensajes());

        DB::transaction(function () use ($request) {
            $rol = Rol::create(['nombre_rol' => $request->nombre_rol]);
            $this->guardarPermisos($rol->id_rol, $request->input('permisos', []));
        });

        return redirect()->route('roles.index')->with('success', 'Rol "' . $request->nombre_rol . '" creado exitosamente.');
    }

    public function edit($id)
    {
        $rol = Rol::withCount('empleados')->findOrFail($id);

        if (Permisos::esTotal($rol->id_rol)) {
            return redirect()->route('roles.index')->with('error', 'El rol "' . $rol->nombre_rol . '" tiene acceso total y no se puede modificar.');
        }

        return view('Rol.edit', $this->datosFormulario($rol));
    }

    public function update(Request $request, $id)
    {
        $rol = Rol::findOrFail($id);

        if (Permisos::esTotal($rol->id_rol)) {
            return redirect()->route('roles.index')->with('error', 'El rol "' . $rol->nombre_rol . '" tiene acceso total y no se puede modificar.');
        }

        $request->merge(['nombre_rol' => $this->limpiar($request->input('nombre_rol'))]);

        $request->validate($this->reglas($rol->id_rol), $this->mensajes());

        DB::transaction(function () use ($request, $rol) {
            $rol->update(['nombre_rol' => $request->nombre_rol]);
            $this->guardarPermisos($rol->id_rol, $request->input('permisos', []));
        });

        return redirect()->route('roles.index')->with('success', 'Rol actualizado. Los cambios aplican la próxima vez que cada usuario cargue una pantalla.');
    }

    // Solo se elimina un rol sin empleados y sin acceso total
    public function destroy($id)
    {
        $rol = Rol::withCount('empleados')->findOrFail($id);

        if (Permisos::esTotal($rol->id_rol)) {
            return redirect()->route('roles.index')->with('error', 'El rol "' . $rol->nombre_rol . '" tiene acceso total y no se puede eliminar.');
        }

        if ($rol->empleados_count > 0) {
            return redirect()->route('roles.index')->with('error',
                'No se puede eliminar el rol "' . $rol->nombre_rol . '": lo tienen ' . $rol->empleados_count .
                ($rol->empleados_count === 1 ? ' empleado.' : ' empleados.') . ' Cámbiales el rol primero.');
        }

        $rol->delete(); // sus permisos se eliminan en cascada
        Permisos::olvidar();

        return redirect()->route('roles.index')->with('success', 'Rol "' . $rol->nombre_rol . '" eliminado exitosamente.');
    }

    private function datosFormulario(?Rol $rol): array
    {
        return [
            'rol'      => $rol,
            'catalogo' => config('permisos.catalogo'),
            'acciones' => config('permisos.acciones'),
            'actuales' => $rol ? Permisos::permisosDe($rol->id_rol) : [],
        ];
    }

    private function reglas(?int $ignorarId = null): array
    {
        return [
            'nombre_rol'  => ['required', 'string', 'max:45', Rule::unique('rol', 'nombre_rol')->ignore($ignorarId, 'id_rol')],
            'permisos'    => ['nullable', 'array'],
            'permisos.*'  => ['string', Rule::in(Permisos::catalogoPlano())],
        ];
    }

    private function mensajes(): array
    {
        return [
            'nombre_rol.required' => 'El nombre del rol es obligatorio.',
            'nombre_rol.max'      => 'El nombre del rol no puede superar los 45 caracteres.',
            'nombre_rol.unique'   => 'Ya existe un rol con ese nombre.',
            'permisos.*.in'       => 'Uno de los permisos seleccionados no es válido.',
        ];
    }

    /**
     * Reemplaza los permisos del rol. Si se marca cualquier acción de un módulo se agrega "Ver"
     * de ese módulo, porque sin poder entrar al listado las demás acciones no se pueden usar.
     */
    private function guardarPermisos(int $rolId, array $marcados): void
    {
        $permisos = collect($marcados)->unique()->values();

        foreach ($permisos->map(fn ($p) => explode('.', $p)[0])->unique() as $modulo) {
            $acciones = config("permisos.catalogo.$modulo.1", []);

            if (in_array('ver', $acciones, true)) {
                $permisos->push("$modulo.ver");
            }
        }

        DB::table('rol_permiso')->where('rol_id_rol', $rolId)->delete();

        foreach ($permisos->unique() as $permiso) {
            DB::table('rol_permiso')->insert(['rol_id_rol' => $rolId, 'permiso' => $permiso]);
        }

        Permisos::olvidar();
    }

    // Sin espacios de más (inicio, fin y repetidos)
    private function limpiar($valor): ?string
    {
        return is_string($valor) ? trim(preg_replace('/\s+/', ' ', $valor)) : null;
    }
}
