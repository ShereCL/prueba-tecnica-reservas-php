<?php

declare(strict_types=1);

namespace App\Http;

use App\Exception\HttpException;

final class Router
{
    /** @var list<array{method: string, regex: string, handler: callable}> */
    private array $routes = [];

    /** @param callable(Request, array<string, string>): Response $handler */
    public function add(string $method, string $pattern, callable $handler): void
    {
        $this->routes[] = [
            'method'  => strtoupper($method),
            'regex'   => $this->compilar($pattern),
            'handler' => $handler,
        ];
    }

    public function dispatch(Request $request): Response
    {
        $permitidos = [];

        foreach ($this->routes as $ruta) {
            if (preg_match($ruta['regex'], $request->path(), $coincidencias) !== 1) {
                continue;
            }

            if ($ruta['method'] !== $request->method()) {
                $permitidos[] = $ruta['method'];
                continue;
            }

            $params = array_filter($coincidencias, 'is_string', ARRAY_FILTER_USE_KEY);

            return ($ruta['handler'])($request, $params);
        }

        if ($permitidos !== []) {
            throw new HttpException(
                405,
                'Método no permitido.',
                ['Allow' => implode(', ', array_unique($permitidos))]
            );
        }

        throw new HttpException(404, 'Ruta no encontrada.');
    }

    private function compilar(string $pattern): string
    {
        $partes = preg_split(
            '/(\{[a-z_]+\})/',
            $pattern,
            -1,
            PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY
        );

        $regex = '';

        foreach ($partes as $parte) {
            if (preg_match('/^\{([a-z_]+)\}$/', $parte, $m) === 1) {
                $regex .= '(?P<' . $m[1] . '>[^/]+)';
            } else {
                $regex .= preg_quote($parte, '#');
            }
        }

        return '#^' . $regex . '$#';
    }
}