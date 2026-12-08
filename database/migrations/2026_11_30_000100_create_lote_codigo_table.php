<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Códigos contables que Compras asigna a los equipos de un lote en el momento de la compra.
     * Cada código es único en todo el sistema. Cuando el equipo se registra en Equipos con ese código,
     * el código pasa de "pendiente" a "registrado".
     */
    public function up(): void
    {
        if (Schema::hasTable('lote_codigo')) {
            return;
        }

        Schema::create('lote_codigo', function (Blueprint $table) {
            $table->increments('id_lote_codigo');
            $table->unsignedInteger('lote_id_lote');
            $table->string('codigo_contable', 45)->unique('uq_lote_codigo_codigo');

            $table->foreign('lote_id_lote', 'fk_lote_codigo_lote')
                ->references('id_lote')->on('lote')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lote_codigo');
    }
};
