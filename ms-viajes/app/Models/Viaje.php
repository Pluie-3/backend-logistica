<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Viaje extends Model
{
    protected $table = 'programacion_viajes';

    protected $fillable = [
        'codigo',
        'conductor_id',
        'vehiculo_id',
        'ruta_id',
        'fecha_salida',
        'fecha_llegada_estimada',
        'fecha_llegada_real',
        'carga_descripcion',
        'peso_carga_kg',
        'observaciones',
        'estado'
    ];
}