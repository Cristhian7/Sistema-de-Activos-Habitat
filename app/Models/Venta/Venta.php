<?php

namespace App\Models\Venta;

use App\Models\Empleado\Empleado;
use App\Models\Equipo\Equipo;
use App\Models\Traslado\Traslado;
use Illuminate\Database\Eloquent\Model;

/**
 * Venta de un equipo (que ya cumplió su vida útil) al empleado que lo usa.
 */
class Venta extends Model
{
    protected $table = 'venta';
    protected $primaryKey = 'id_venta';
    public $timestamps = false;

    protected $fillable = [
        'equipo_id_equipo',
        'empleado_id_empleado',
        'traslado_id_traslado',
        'fecha_venta',
        'precio_compra_original',
        'valor_libros',
        'precio_venta',
        'meses_uso',
        'observaciones',
        'tecnico_id_empleado',
        'creado_en',
    ];

    protected $casts = [
        'fecha_venta' => 'date',
        'creado_en'   => 'datetime',
    ];

    public function equipo()
    {
        return $this->belongsTo(Equipo::class, 'equipo_id_equipo', 'id_equipo');
    }

    // Empleado que compra el equipo
    public function comprador()
    {
        return $this->belongsTo(Empleado::class, 'empleado_id_empleado', 'id_empleado');
    }

    // Quien registró la venta
    public function tecnico()
    {
        return $this->belongsTo(Empleado::class, 'tecnico_id_empleado', 'id_empleado');
    }

    public function traslado()
    {
        return $this->belongsTo(Traslado::class, 'traslado_id_traslado', 'id_traslado');
    }

    // "3 años y 2 meses"
    public function getTiempoUsoAttribute(): string
    {
        $anos = intdiv((int) $this->meses_uso, 12);
        $meses = (int) $this->meses_uso % 12;
        $texto = $anos . ($anos === 1 ? ' año' : ' años');

        return $meses > 0 ? $texto . ' y ' . $meses . ($meses === 1 ? ' mes' : ' meses') : $texto;
    }
}
