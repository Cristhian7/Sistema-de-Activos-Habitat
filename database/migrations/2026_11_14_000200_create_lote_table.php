<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lotes de equipo nuevo que ingresa el rol Compras.
     * Cada equipo que se registra después puede ligarse a su lote (equipo.lote_id_lote);
     * así la fecha y el precio de compra salen del lote y se sabe cuántos equipos del lote faltan por registrar.
     */
    public function up(): void
    {
        if (!Schema::hasTable('lote')) {
            Schema::create('lote', function (Blueprint $table) {
                $table->increments('id_lote');
                $table->string('numero_lote', 20)->unique();          // LOTE-2026-0001 (lo genera el sistema)
                $table->string('proveedor', 100);
                $table->string('numero_factura', 45)->nullable();      // factura u orden de compra
                $table->date('fecha_compra');
                $table->integer('tipo_equipo_id_tipo_equipo');
                $table->integer('modelo_id_modelo');
                $table->unsignedInteger('cantidad');
                $table->decimal('precio_unitario', 10, 2);
                $table->string('notas', 1000)->nullable();
                $table->integer('registrado_por')->nullable();         // empleado que lo registró
                $table->dateTime('creado_en');

                $table->foreign('tipo_equipo_id_tipo_equipo', 'fk_lote_tipo_equipo')->references('id_tipo_equipo')->on('tipo_equipo');
                $table->foreign('modelo_id_modelo', 'fk_lote_modelo')->references('id_modelo')->on('modelo');
            });
        }

        if (!Schema::hasColumn('equipo', 'lote_id_lote')) {
            Schema::table('equipo', function (Blueprint $table) {
                $table->unsignedInteger('lote_id_lote')->nullable();
                $table->foreign('lote_id_lote', 'fk_equipo_lote')->references('id_lote')->on('lote');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('equipo', 'lote_id_lote')) {
            Schema::table('equipo', function (Blueprint $table) {
                $table->dropForeign('fk_equipo_lote');
                $table->dropColumn('lote_id_lote');
            });
        }

        Schema::dropIfExists('lote');
    }
};
