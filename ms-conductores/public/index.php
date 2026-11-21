<?php

use App\Config\Database;
use App\Middleware\CorsMiddleware;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';

Database::init();

$app = AppFactory::create();
$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
$app->add(new CorsMiddleware());

$app->options('/{routes:.+}', fn(Request $req, Response $res) => $res);

$app->get('/', function (Request $request, Response $response) {
    $response->getBody()->write(json_encode([
        'servicio' => 'ms-conductores',
        'estado'   => 'activo'
    ]));
    return $response->withHeader('Content-Type', 'application/json');
});

$routes = require __DIR__ . '/../app/Routes/conductores.php';
$routes($app);

$app->run();