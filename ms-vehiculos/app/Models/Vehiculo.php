<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vehiculo extends Model
{
    protected $table = 'vehiculos';

    protected $fillable = [
        'placa',
        'marca',
        'modelo',
        'anio',
        'tipo',
        'capacidad_kg',
        'fecha_vencimiento_soat',
        'fecha_vencimiento_tecnomecanica',
        'estado'
    ];
}