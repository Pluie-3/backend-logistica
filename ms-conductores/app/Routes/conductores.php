<?php

use App\Controllers\ConductorController;
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app): void {
    $controller = new ConductorController();

    $app->group('/conductores', function (RouteCollectorProxy $group) use ($controller) {
        $group->get('', [$controller, 'index']);
        $group->get('/{id}', [$controller, 'show']);
        $group->post('', [$controller, 'store']);
        $group->put('/{id}', [$controller, 'update']);
        $group->patch('/{id}/estado', [$controller, 'cambiarEstado']);
    })->add(new AuthMiddleware());
};