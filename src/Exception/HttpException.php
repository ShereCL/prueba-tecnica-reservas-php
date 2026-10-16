<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

final class HttpException extends RuntimeException
{
        /** @param array<string, string> $headers cabeceras extra*/
        public function __construct(
            private readonly int $status,
            string $message,
            private readonly array $headers = [],
        ) {
            parent::__construct($message);
        }

        public function status(): int
        {
            return $this->status;
        }

        /** @return array<string, string> */
        public function headers(): array
        {
            return $this->headers;
        }
}