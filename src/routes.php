<?php

declare(strict_types=1);

use App\Controller\ReservaController;
use App\Http\Router;
use App\Service\ReservaService;

return function (Router $router, ReservaService $service): void {
        $api = new ReservaController($service);

    $router->add('GET',   '/api/reservas',             [$api, 'index']);
    $router->add('GET',   '/api/reservas/{id}',        [$api, 'show']);
    $router->add('POST',  '/api/reservas',             [$api, 'store']);
    $router->add('PATCH', '/api/reservas/{id}/estado', [$api, 'cambiarEstado']);
};