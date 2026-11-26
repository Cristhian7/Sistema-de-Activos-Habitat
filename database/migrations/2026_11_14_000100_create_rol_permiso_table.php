<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Los permisos de cada rol pasan de config/permisos.php a la base de datos para poder
     * administrarlos desde la pantalla de Roles. Aquí se cargan los permisos que ya tenían
     * los roles existentes y se crea el rol Compras (para el módulo de Lotes).
     * "*" = acceso total (solo el Administrador).
     */
    private array $semilla = [
        'administrador' => ['*'],

        'analista' => [
            'dashboard.ver',
            'equipos.ver', 'equipos.crear',
            'empleados.ver', 'empleados.crear',
            'traslados.ver', 'traslados.crear',
            'mantenimientos.ver', 'mantenimientos.crear',
            'bajas.ver', 'bajas.crear',
            'bitacora.ver',
            'tarjetas.ver',
        ],

        'tecnico' => [
            'dashboard.ver',
            'equipos.ver',
            'empleados.ver',
            'traslados.ver',
            'bajas.ver',
            'tarjetas.ver',
            'notificaciones.ver', 'notificaciones.recibir',
        ],

        'compras' => ['lotes.ver', 'lotes.crear', 'lotes.editar'],
    ];

    public function up(): void
    {
        if (Schema::hasTable('rol_permiso')) {
            return;
        }

        Schema::create('rol_permiso', function (Blueprint $table) {
            $table->increments('id_rol_permiso');
            $table->integer('rol_id_rol');
            $table->string('permiso', 60);

            $table->unique(['rol_id_rol', 'permiso'], 'uq_rol_permiso');
            $table->foreign('rol_id_rol', 'fk_rol_permiso_rol')
                ->references('id_rol')->on('rol')
                ->cascadeOnDelete();
        });

        $roles = DB::table('rol')->get();

        foreach ($this->semilla as $clave => $permisos) {
            $rol = $roles->first(fn ($r) => Str::lower(Str::ascii(trim((string) $r->nombre_rol))) === $clave);

            if (!$rol) {
                // Solo Compras se crea; si faltara otro rol base, no se inventa
                if ($clave !== 'compras') {
                    continue;
                }
                $idRol = DB::table('rol')->insertGetId(['nombre_rol' => 'Compras']);
            } else {
                $idRol = $rol->id_rol;
            }

            foreach ($permisos as $permiso) {
                DB::table('rol_permiso')->insertOrIgnore(['rol_id_rol' => $idRol, 'permiso' => $permiso]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rol_permiso');
    }
};
