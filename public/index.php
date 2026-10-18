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
header_remove('X-Powered-By');

set_error_handler(static function (int $no, string $msg, string $file, int $line): bool {
    //los avisos silenciados con @ o fuera de error_reporting, PHP sigue su curso normal.
    if ((error_reporting() & $no) === 0) {
        return false;
    }
    if ($no === E_DEPRECATED || $no === E_USER_DEPRECATED) {
        return false;
    }

    throw new ErrorException($msg, 0, $no, $file, $line);
});

$vistas = new TemplateRenderer(__DIR__ . '/../templates');
$errores = new ErrorHandler(__DIR__ . '/../var/log/app.log', $vistas);

$request = Request::fromGlobals();
$esApi = $request->path() === '/api' || str_starts_with($request->path(), '/api/');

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
    (require __DIR__ . '/../src/routes.php')($router, $service, $vistas);

    $respuesta = $router->dispatch($request);
} catch (Throwable $e) {
    $respuesta = $errores->handle($e, !$esApi);
}

try {
    $respuesta->send();
} catch (Throwable $e) {
    $errores->handle($e, !$esApi)->send();
}