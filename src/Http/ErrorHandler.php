<?php

declare(strict_types=1);

namespace App\Http;

use App\Exception\ConflictException;
use App\Exception\HttpException;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\View\TemplateRenderer;
use Throwable;

final class ErrorHandler
{
    public function __construct(
        private readonly string $logFile,
        private readonly ?TemplateRenderer $vistas = null,
    ) {
    }

    public function handle(Throwable $e, bool $html = false): Response
    {
        [$status, $cuerpo, $headers] = $this->traducir($e);

        if ($html && $this->vistas !== null) {
            try {
                return Response::html(
                    $this->vistas->render('error.html.twig', [
                        'status' => $status,
                        'mensaje' => $cuerpo['error'],
                        'referencia' => $cuerpo['referencia'] ?? null,
                    ]),
                    $status,
                    $headers
                );
            } catch (Throwable) {
                //si fallase la plantilla de error, la respuesta se da en JSON
            }
        }

        return Response::json($cuerpo, $status, $headers);
    }

    /** @return array*/
    private function traducir(Throwable $e): array
    {
        return match (true) {
            $e instanceof ValidationException => [
                400,
                ['error' => 'Datos no válidos.', 'errores' => $e->errores()],
                [],
            ],
            $e instanceof NotFoundException => [404, ['error' => $e->getMessage()], []],
            $e instanceof ConflictException => [409, ['error' => $e->getMessage()], []],
            $e instanceof HttpException => [$e->status(), ['error' => $e->getMessage()], $e->headers()],
            default => $this->errorInterno($e),
        };
    }

    /** @return array*/
    private function errorInterno(Throwable $e): array
    {
        $referencia = bin2hex(random_bytes(4));

        $this->registrar($referencia, $e);

        return [500, ['error' => 'Error interno del servidor.', 'referencia' => $referencia], []];
    }

    private function registrar(string $referencia, Throwable $e): void
    {
        $entrada = sprintf(
            "[%s] ref=%s %s: %s in %s:%d\n%s\n\n",
            date('Y-m-d H:i:s'),
            $referencia,
                $e::class,
            str_replace(["\r", "\n"], ' ', $e->getMessage()),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString()
        );

        $directorio = dirname($this->logFile);

        if (!is_dir($directorio)) {
            @mkdir($directorio, 0775, true);
        }

        //si el log no se puede escribir, no se rompe la respuesta de error
        @file_put_contents($this->logFile, $entrada, FILE_APPEND | LOCK_EX);
    }
}