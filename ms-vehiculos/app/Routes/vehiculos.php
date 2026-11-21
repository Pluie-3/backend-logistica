<?php

use App\Controllers\VehiculoController;
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app): void {
    $controller = new VehiculoController();

    $app->group('/vehiculos', function (RouteCollectorProxy $group) use ($controller) {
        $group->get('', [$controller, 'index']);
        $group->get('/{id}', [$controller, 'show']);
        $group->post('', [$controller, 'store']);
        $group->put('/{id}', [$controller, 'update']);
        $group->patch('/{id}/estado', [$controller, 'cambiarEstado']);
    })->add(new AuthMiddleware());
};