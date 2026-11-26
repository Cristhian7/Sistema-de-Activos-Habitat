<?php

namespace App\Models\Lote;

use App\Models\Empleado\Empleado;
use App\Models\Equipo\Equipo;
use App\Models\Modelo\Modelo;
use App\Models\TipoEquipo\TipoEquipo;
use Illuminate\Database\Eloquent\Model;

/**
 * Lote de equipo nuevo comprado (lo registra el rol Compras).
 */
class Lote extends Model
{
    protected $table = 'lote';
    protected $primaryKey = 'id_lote';
    public $timestamps = false;

    protected $fillable = [
        'numero_lote',
        'proveedor',
        'numero_factura',
        'fecha_compra',
        'tipo_equipo_id_tipo_equipo',
        'modelo_id_modelo',
        'cantidad',
        'precio_unitario',
        'notas',
        'registrado_por',
        'creado_en',
    ];

    protected $casts = [
        'fecha_compra' => 'date',
        'creado_en'    => 'datetime',
    ];

    public function tipoEquipo()
    {
        return $this->belongsTo(TipoEquipo::class, 'tipo_equipo_id_tipo_equipo', 'id_tipo_equipo');
    }

    // La marca sale del modelo
    public function modelo()
    {
        return $this->belongsTo(Modelo::class, 'modelo_id_modelo', 'id_modelo');
    }

    public function registrador()
    {
        return $this->belongsTo(Empleado::class, 'registrado_por', 'id_empleado');
    }

    public function equipos()
    {
        return $this->hasMany(Equipo::class, 'lote_id_lote', 'id_lote');
    }

    // Costo total del lote
    public function getTotalAttribute(): float
    {
        return round((float) $this->precio_unitario * (int) $this->cantidad, 2);
    }

    // Equipos del lote que todavía no se registran en Equipos (usa equipos_count si se cargó con withCount)
    public function getPendientesAttribute(): int
    {
        $registrados = $this->equipos_count ?? $this->equipos()->count();

        return max((int) $this->cantidad - (int) $registrados, 0);
    }

    // Siguiente número de lote del año: LOTE-2026-0001, LOTE-2026-0002...
    public static function siguienteNumero(?int $anio = null): string
    {
        $anio ??= (int) now()->format('Y');
        $prefijo = "LOTE-$anio-";

        $ultimo = static::where('numero_lote', 'like', $prefijo . '%')->orderByDesc('numero_lote')->value('numero_lote');
        $secuencia = $ultimo ? ((int) substr($ultimo, strlen($prefijo))) + 1 : 1;

        return $prefijo . str_pad((string) $secuencia, 4, '0', STR_PAD_LEFT);
    }
}
