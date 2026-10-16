<?php

declare(strict_types=1);

namespace App\Http;

final class Response
{
    /**
     * @param array<mixed>|null    $body
     * @param array<string, string> $headers
     */
    public function __construct(
        private readonly int $status,
        private readonly ?array $body = null,
        private readonly array $headers = [],
        private readonly ?string $html = null,
    ) {
    }

    /**
     * @param array<mixed>          $datos
     * @param array<string, string> $headers
     */
    public static function json(array $datos, int $status = 200, array $headers = []): self
    {
        return new self($status, $datos, $headers);
    }

    public function status(): int
    {
        return $this->status;
    }

    /** @return array<mixed>|null */
    public function body(): ?array
    {
        return $this->body;
    }

    public function send(): void
    {
        $json = $this->body !== null
            ? json_encode($this->body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)
            : null;

        http_response_code($this->status);
        header('Content-Type: ' . ($this->html !== null ? 'text/html' : 'application/json') . '; charset=utf-8');
        header('X-Content-Type-Options: nosniff');

        foreach ($this->headers as $nombre => $valor) {
            header($nombre . ': ' . $valor);
        }

        if ($this->html !== null) {
            echo $this->html;
        } elseif ($json !== null) {
            echo $json;
        }
    }

    /** @param array<string, string> $headers */
    public static function html(string $contenido, int $status = 200, array $headers = [])
    {
        $seguridad = [
            'Content-Security-Policy' => "default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'",
            'Referrer-Policy' => 'same-origin',
        ];
        return new self($status, null, $headers + $seguridad, $contenido);
    }
}