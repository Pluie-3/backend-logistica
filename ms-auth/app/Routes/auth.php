<?php

use App\Controllers\AuthController;
use Slim\App;

return function (App $app): void {
    $controller = new AuthController();

    $app->post('/login', [$controller, 'login']);
    $app->post('/logout', [$controller, 'logout']);
    $app->get('/validar', [$controller, 'validar']);
};