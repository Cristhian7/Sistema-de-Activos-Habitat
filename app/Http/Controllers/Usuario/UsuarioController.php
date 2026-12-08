<?php

namespace App\Http\Controllers\Usuario;

use App\Http\Controllers\Controller;
use App\Models\Empleado\Empleado;
use App\Models\Estado\Estado;
use App\Models\Login\Login;
use App\Models\Rol\Rol;
use App\Support\Permisos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Usuarios del sistema (tabla login). Cada usuario pertenece a un empleado y su rol es el del empleado.
 * Solo el Administrador: "usuarios.*" no está en el catálogo de permisos.
 */
class UsuarioController extends Controller
{
    public function index()
    {
        $usuarios = Login::with(['empleado.rol', 'empleado.puesto', 'empleado.afiliado', 'empleado.estado'])
            ->orderBy('usuario')
            ->get();

        return view('Usuario.index', compact('usuarios'));
    }

    public function create()
    {
        return view('Usuario.create', [
            'empleados' => $this->empleadosSinUsuario(),
            'roles'     => Rol::orderBy('nombre_rol')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['usuario' => trim((string) $request->input('usuario'))]);

        $request->validate([
            'empleado_id_empleado' => [
                'required', 'integer', Rule::exists('empleado', 'id_empleado'),
                Rule::unique('login', 'empleado_id_empleado'),
            ],
            'usuario'  => ['required', 'string', 'max:45', 'regex:/^[\pL\pN._-]+$/u', Rule::unique('login', 'usuario')],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
            'rol_id_rol' => ['required', 'integer', Rule::exists('rol', 'id_rol')],
        ], $this->mensajes());

        $empleado = Empleado::findOrFail($request->empleado_id_empleado);

        if (!Permisos::permisosDe((int) $request->rol_id_rol)) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['rol_id_rol' => 'Ese rol no tiene permisos: con él el usuario no podría usar el sistema. Elige otro rol (los empleados que solo reciben equipos no necesitan usuario).']);
        }

        if (Estado::esBaja($empleado->estado_id_estado)) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['empleado_id_empleado' => 'No se puede crear un usuario para un empleado dado de baja.']);
        }

        DB::transaction(function () use ($request, $empleado) {
            Login::create([
                'usuario'              => $request->usuario,
                'password'             => Hash::make($request->password),
                'empleado_id_empleado' => $empleado->id_empleado,
            ]);

            // El rol del usuario es el del empleado
            $empleado->update(['rol_id_rol' => $request->rol_id_rol]);
        });

        return redirect()->route('usuarios.index')->with('success', 'Usuario "' . $request->usuario . '" creado exitosamente.');
    }

    public function edit($id)
    {
        $usuario = Login::with('empleado.rol')->findOrFail($id);

        return view('Usuario.edit', [
            'usuario' => $usuario,
            'roles'   => Rol::orderBy('nombre_rol')->get(),
            'esPropio' => $this->esPropio($usuario),
        ]);
    }

    public function update(Request $request, $id)
    {
        $usuario = Login::with('empleado')->findOrFail($id);
        $esPropio = $this->esPropio($usuario);

        $request->merge(['usuario' => trim((string) $request->input('usuario'))]);

        $request->validate([
            'usuario'    => ['required', 'string', 'max:45', 'regex:/^[\pL\pN._-]+$/u', Rule::unique('login', 'usuario')->ignore($usuario->id_login, 'id_login')],
            'password'   => ['nullable', 'string', 'min:8', 'max:100', 'confirmed'],
            'rol_id_rol' => ['required', 'integer', Rule::exists('rol', 'id_rol')],
        ], $this->mensajes());

        $rolNuevo = (int) $request->rol_id_rol;
        $rolActual = (int) $usuario->empleado->rol_id_rol;

        if ($rolNuevo !== $rolActual && !Permisos::permisosDe($rolNuevo)) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['rol_id_rol' => 'Ese rol no tiene permisos: con él el usuario no podría usar el sistema.']);
        }

        if ($rolNuevo !== $rolActual) {
            // Nadie se quita a sí mismo el acceso: dejaría el sistema sin quien lo administre desde esa cuenta
            if ($esPropio) {
                return back()->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors(['rol_id_rol' => 'No puedes cambiar tu propio rol.']);
            }

            // Tampoco se deja el sistema sin ningún administrador con usuario
            if (Permisos::esTotal($rolActual) && !Permisos::esTotal($rolNuevo) && $this->administradoresConUsuario() <= 1) {
                return back()->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors(['rol_id_rol' => 'Este es el único usuario Administrador: no se le puede quitar el rol.']);
            }
        }

        DB::transaction(function () use ($request, $usuario, $rolNuevo) {
            $datos = ['usuario' => $request->usuario];

            if ($request->filled('password')) {
                $datos['password'] = Hash::make($request->password);
            }

            $usuario->update($datos);
            $usuario->empleado->update(['rol_id_rol' => $rolNuevo]);
        });

        return redirect()->route('usuarios.index')->with('success', 'Usuario actualizado exitosamente.');
    }

    public function destroy($id)
    {
        $usuario = Login::with('empleado')->findOrFail($id);

        if ($this->esPropio($usuario)) {
            return redirect()->route('usuarios.index')->with('error', 'No puedes eliminar tu propio usuario.');
        }

        if (Permisos::esTotal((int) $usuario->empleado->rol_id_rol) && $this->administradoresConUsuario() <= 1) {
            return redirect()->route('usuarios.index')->with('error', 'Este es el único usuario Administrador: no se puede eliminar.');
        }

        // Solo se borra el acceso: el empleado y su historial siguen existiendo
        $usuario->delete();

        return redirect()->route('usuarios.index')->with('success', 'Usuario "' . $usuario->usuario . '" eliminado. El empleado no se modificó.');
    }

    // Empleados activos que todavía no tienen usuario
    private function empleadosSinUsuario()
    {
        return Empleado::with(['puesto', 'afiliado'])
            ->where('estado_id_estado', Estado::idActivo())
            ->whereNotIn('id_empleado', Login::select('empleado_id_empleado'))
            ->orderBy('nombre_empleado')
            ->get();
    }

    private function esPropio(Login $usuario): bool
    {
        return (int) Auth::id() === (int) $usuario->id_login;
    }

    // Cuántos usuarios tienen un rol con acceso total
    private function administradoresConUsuario(): int
    {
        $roles = DB::table('rol_permiso')->where('permiso', '*')->pluck('rol_id_rol');

        return Login::whereHas('empleado', fn ($q) => $q->whereIn('rol_id_rol', $roles))->count();
    }

    private function mensajes(): array
    {
        return [
            'empleado_id_empleado.required' => 'Seleccione el empleado del usuario.',
            'empleado_id_empleado.exists'   => 'El empleado seleccionado no existe.',
            'empleado_id_empleado.unique'   => 'Ese empleado ya tiene un usuario.',
            'usuario.required'              => 'El nombre de usuario es obligatorio.',
            'usuario.max'                   => 'El usuario no puede superar los 45 caracteres.',
            'usuario.regex'                 => 'El usuario solo puede llevar letras, números, punto, guion y guion bajo (sin espacios).',
            'usuario.unique'                => 'Ya existe un usuario con ese nombre.',
            'password.required'             => 'La contraseña es obligatoria.',
            'password.min'                  => 'La contraseña debe tener al menos 8 caracteres.',
            'password.max'                  => 'La contraseña no puede superar los 100 caracteres.',
            'password.confirmed'            => 'La confirmación de la contraseña no coincide.',
            'rol_id_rol.required'           => 'Seleccione el rol del usuario.',
            'rol_id_rol.exists'             => 'El rol seleccionado no existe.',
        ];
    }
}
