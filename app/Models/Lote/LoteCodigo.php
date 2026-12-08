<?php

namespace App\Models\Lote;

use Illuminate\Database\Eloquent\Model;

/**
 * Código contable asignado a un equipo de un lote (al momento de la compra).
 */
class LoteCodigo extends Model
{
    protected $table = 'lote_codigo';
    protected $primaryKey = 'id_lote_codigo';
    public $timestamps = false;

    protected $fillable = ['lote_id_lote', 'codigo_contable'];

    public function lote()
    {
        return $this->belongsTo(Lote::class, 'lote_id_lote', 'id_lote');
    }

    // Formato permitido: letras, números y . _ - / (sin espacios), hasta 45 caracteres. Se guarda en mayúsculas.
    public const PATRON = '/^[A-Z0-9][A-Z0-9._\/-]{0,44}$/';

    /**
     * Convierte el texto que escribe Compras (un código por línea; también se aceptan comas
     * o punto y coma) en una lista de códigos limpios, en mayúsculas y sin vacíos.
     */
    public static function parsear(?string $texto): array
    {
        $partes = preg_split('/[\r\n,;]+/', (string) $texto) ?: [];

        return array_values(array_filter(array_map(fn ($c) => strtoupper(trim($c)), $partes), fn ($c) => $c !== ''));
    }
}
