<?php

namespace App\Models\Rol;

use Illuminate\Database\Eloquent\Model;

class Rol extends Model
{
    protected $table = 'rol';
    protected $primaryKey = 'id_rol';
    // La tabla rol no tiene created_at / updated_at
    public $timestamps = false;
    protected $fillable = ['nombre_rol'];

    // Empleados que tienen este rol
    public function empleados()
    {
        return $this->hasMany(\App\Models\Empleado\Empleado::class, 'rol_id_rol', 'id_rol');
    }
}
