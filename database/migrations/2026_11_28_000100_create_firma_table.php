<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Firma de cada empleado (imagen). Se guarda aparte de la tabla empleado para que las listas
     * de empleados no carguen imágenes. Los documentos que se firman (traslado, baja, mantenimiento,
     * tarjeta de responsabilidad y venta) la toman de aquí para la persona que los emite.
     */
    public function up(): void
    {
        if (Schema::hasTable('firma')) {
            return;
        }

        Schema::create('firma', function (Blueprint $table) {
            $table->integer('empleado_id_empleado')->primary();
            $table->string('mime', 30);
            $table->dateTime('actualizado_en');

            $table->foreign('empleado_id_empleado', 'fk_firma_empleado')
                ->references('id_empleado')->on('empleado')
                ->cascadeOnDelete();
        });

        DB::statement('ALTER TABLE firma ADD COLUMN imagen LONGBLOB NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('firma');
    }
};
