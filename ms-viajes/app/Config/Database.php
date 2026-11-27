<?php

namespace App\Config;

use Illuminate\Database\Capsule\Manager as Capsule;

class Database
{
    public static function init(): void
    {
        $capsule = new Capsule();

        $baseConfig = [
            'driver'    => 'mysql',
            'host'      => '127.0.0.1',
            'port'      => '3306',
            'username'  => 'root',
            'password'  => '',
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',
        ];

        $capsule->addConnection(array_merge($baseConfig, ['database' => 'db_ms_viajes']));
        $capsule->addConnection(array_merge($baseConfig, ['database' => 'db_ms_auth']), 'auth');
        $capsule->addConnection(array_merge($baseConfig, ['database' => 'db_ms_conductores']), 'conductores');
        $capsule->addConnection(array_merge($baseConfig, ['database' => 'db_ms_vehiculos']), 'vehiculos');
        $capsule->addConnection(array_merge($baseConfig, ['database' => 'db_ms_rutas']), 'rutas');

        $capsule->setAsGlobal();
        $capsule->bootEloquent();
    }
}
