<?php

declare(strict_types=1);

use App\Controller\PaginaController;
use App\Controller\ReservaController;
use App\Http\Router;
use App\Service\ReservaService;
use App\View\TemplateRenderer;

return function (Router $router, ReservaService $service, TemplateRenderer $vistas): void {
    $api = new ReservaController($service);
    $paginas = new PaginaController($service, $vistas);

    $router->add('GET', '/', [$paginas, 'listado']);
    $router->add('GET', '/reservas/nueva', [$paginas, 'nueva']);
    $router->add('GET', '/reservas/{id}', [$paginas, 'detalle']);
    $router->add('GET', '/api/reservas', [$api, 'index']);
    $router->add('GET', '/api/reservas/{id}', [$api, 'show']);
    $router->add('POST', '/api/reservas', [$api, 'store']);
    $router->add('PATCH', '/api/reservas/{id}/estado', [$api, 'cambiarEstado']);
};