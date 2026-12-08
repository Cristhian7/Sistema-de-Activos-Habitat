<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Rol "Colaborador": para empleados que no usan el sistema y solo existen para darle
     * seguimiento a los equipos que tienen asignados. No lleva ningún permiso (no puede entrar).
     */
    public function up(): void
    {
        $existe = DB::table('rol')->whereRaw('LOWER(nombre_rol) = ?', ['colaborador'])->exists();

        if (!$existe) {
            DB::table('rol')->insert(['nombre_rol' => 'Colaborador']);
        }
    }

    public function down(): void
    {
        // Solo se elimina si nadie lo tiene
        $id = DB::table('rol')->where('nombre_rol', 'Colaborador')->value('id_rol');

        if ($id && !DB::table('empleado')->where('rol_id_rol', $id)->exists()) {
            DB::table('rol')->where('id_rol', $id)->delete();
        }
    }
};
