<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Venta de un equipo al empleado que lo usa, cuando ya cumplió su vida útil (3 años desde la compra).
     * Un equipo se vende una sola vez (equipo_id_equipo es único). Se guardan los valores al momento de vender.
     */
    public function up(): void
    {
        if (Schema::hasTable('venta')) {
            return;
        }

        Schema::create('venta', function (Blueprint $table) {
            $table->increments('id_venta');
            $table->integer('equipo_id_equipo')->unique('uq_venta_equipo');
            $table->integer('empleado_id_empleado');                 // comprador = quien usaba el equipo
            $table->integer('traslado_id_traslado')->nullable();     // traslado que se cerró con la venta
            $table->date('fecha_venta');
            $table->decimal('precio_compra_original', 10, 2)->nullable();
            $table->decimal('valor_libros', 10, 2)->nullable();      // al momento de vender
            $table->decimal('precio_venta', 10, 2);
            $table->unsignedSmallInteger('meses_uso');
            $table->string('observaciones', 500)->nullable();
            $table->integer('tecnico_id_empleado')->nullable();      // quien registró la venta
            $table->dateTime('creado_en');

            $table->foreign('equipo_id_equipo', 'fk_venta_equipo')->references('id_equipo')->on('equipo');
            $table->foreign('empleado_id_empleado', 'fk_venta_empleado')->references('id_empleado')->on('empleado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venta');
    }
};
