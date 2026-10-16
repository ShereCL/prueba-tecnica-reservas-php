<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Config\Env;
use App\Database\Database;
use App\Http\ErrorHandler;
use App\Http\Request;
use App\Http\Router;
use App\Repository\EventoRepository;
use App\Repository\ReservaRepository;
use App\Service\ReservaService;
use App\Validation\ReservaValidator;
use App\View\TemplateRenderer;

ini_set('display_errors', '0');

set_error_handler(static function (int $no, string $msg, string $file, int $line): bool {
    throw new ErrorException($msg, 0, $no, $file, $line);
});

$errores = new ErrorHandler(__DIR__ . '/../var/log/app.log');

try {
    Env::load(__DIR__ . '/../.env');
    $pdo = Database::fromEnv()->pdo();

    $service = new ReservaService(
        $pdo,
        new ReservaRepository($pdo),
        new EventoRepository($pdo),
        new ReservaValidator(),
    );

    $router = new Router();
    (require __DIR__ . '/../src/routes.php')($router, $service, new TemplateRenderer(__DIR__ . '/../templates'));

    $respuesta = $router->dispatch(Request::fromGlobals());
} catch (Throwable $e) {
    $respuesta = $errores->handle($e);
}

try {
    $respuesta->send();
} catch (Throwable $e) {
    $errores->handle($e)->send();
}