<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hasta ahora estos datos solo se protegían con validaciones del formulario. Con índices únicos
     * la base también impide los duplicados (por ejemplo, dos guardados al mismo tiempo).
     * Si ya hubiera duplicados, la migración se detiene y dice cuáles son (no borra ni cambia nada).
     */
    private array $indices = [
        ['equipo',   'codigo_contable', 'uq_equipo_codigo_contable'],
        ['login',    'usuario',         'uq_login_usuario'],
        ['empleado', 'cod_l4',          'uq_empleado_cod_l4'],
    ];

    public function up(): void
    {
        foreach ($this->indices as [$tabla, $columna, $nombre]) {
            $duplicados = DB::table($tabla)->whereNotNull($columna)->select($columna)
                ->groupBy($columna)->havingRaw('COUNT(*) > 1')->pluck($columna);

            if ($duplicados->isNotEmpty()) {
                throw new RuntimeException("No se puede proteger {$tabla}.{$columna}: hay valores repetidos (" . $duplicados->implode(', ') . '). Corrígelos y vuelve a ejecutar.');
            }
        }

        foreach ($this->indices as [$tabla, $columna, $nombre]) {
            $existe = collect(DB::select("SHOW INDEX FROM `{$tabla}` WHERE Key_name = ?", [$nombre]))->isNotEmpty();

            if (!$existe) {
                Schema::table($tabla, fn (Blueprint $t) => $t->unique($columna, $nombre));
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indices as [$tabla, $columna, $nombre]) {
            $existe = collect(DB::select("SHOW INDEX FROM `{$tabla}` WHERE Key_name = ?", [$nombre]))->isNotEmpty();

            if ($existe) {
                Schema::table($tabla, fn (Blueprint $t) => $t->dropUnique($nombre));
            }
        }
    }
};
