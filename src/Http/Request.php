<?php

declare(strict_types=1);

namespace App\Http;

use App\Exception\HttpException;
use JsonException;

final class Request
{
    private const MAX_BODY_BYTES = 1048576;

    /** @param array<string, mixed> $query */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query = [],
        private readonly string $rawBody = '',
        private readonly string $contentType = '',
    ) {
    }

    public static function fromGlobals(): self
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? $path : '/';

        if($path !== '/') {
            $path = rtrim($path, '/');
        }

        // se leen como maximo MAX + 1 bytes que es lo justo para que detecte que se pasa del límite
        $cuerpo = file_get_contents('php://input', false, null, 0, self::MAX_BODY_BYTES + 1);
        
        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            $path,
            $_GET,
            $cuerpo === false ? '' : $cuerpo,
            $_SERVER['CONTENT_TYPE'] ?? '',
        );
    }

    public function method(): string
    {
        return $this->method;
    }

        public function path(): string
    {
        return $this->path;
    }

    /** @return array<string, mixed> */
    public function query(): array
    {
        return $this->query;
    }

    /** @return array<string, mixed> */
    public function json(): array
    {
        $tipo = strtolower(trim(explode(';', $this->contentType)[0]));

        if ($tipo !== 'application/json') {
            throw new HttpException(415, 'El Content-Type debe ser application/json.');
        }

        if (strlen($this->rawBody) > self::MAX_BODY_BYTES) {
            throw new HttpException(413, 'El cuerpo de la petición es demasiado grande.');
        }

        if (trim($this->rawBody) === '') {
            throw new HttpException(400, 'El cuerpo de la petición está vacío.');
        }

        try {
            $datos = json_decode($this->rawBody, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new HttpException(400, 'El cuerpo no es un JSON válido.');
        }

        if (!is_array($datos) || ($datos !== [] && array_is_list($datos))) {
            throw new HttpException(400, 'El cuerpo debe ser un objeto JSON.');
        }

        return $datos;
    }
}