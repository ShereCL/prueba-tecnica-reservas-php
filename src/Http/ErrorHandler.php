<?php

declare(strict_types=1);

namespace App\Http;

use App\Exception\ConflictException;
use App\Exception\HttpException;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use Throwable;

final class ErrorHandler
{
    public function __construct(private readonly string $logFile)
    {
    }

    public function handle(Throwable $e): Response
    {
        return match (true) {
            $e instanceof ValidationException => Response::json(
                ['error' => 'Datos no válidos.', 'errores' => $e->errores()],
                400
            ),
            $e instanceof NotFoundException => Response::json(['error' => $e->getMessage()], 404),
            $e instanceof ConflictException => Response::json(['error' => $e->getMessage()], 409),
            $e instanceof HttpException => Response::json(
                ['error' => $e->getMessage()],
                $e->status(),
                $e->headers()
            ),
            default => $this->errorInterno($e),
        };
    }

    private function errorInterno(Throwable $e): Response
    {
        $referencia = bin2hex(random_bytes(4));

        $this->registrar($referencia, $e);

        return Response::json(
            ['error' => 'Error interno del servidor.', 'referencia' => $referencia],
            500
        );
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

        //si el log no se puede escribir, no se rompe la respuesta de error.
        @file_put_contents($this->logFile, $entrada, FILE_APPEND | LOCK_EX);
    }
}