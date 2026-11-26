<?php

namespace App\Models\Puesto;

use Illuminate\Database\Eloquent\Model;

class Puesto extends Model
{
    protected $table = 'puesto';
    protected $primaryKey = 'id_puesto';
    // La tabla puesto no tiene created_at / updated_at
    public $timestamps = false;
    protected $fillable = ['nombre_puesto'];

    // Empleados que tienen este puesto
    public function empleados()
    {
        return $this->hasMany(\App\Models\Empleado\Empleado::class, 'puesto_id_puesto', 'id_puesto');
    }
}
