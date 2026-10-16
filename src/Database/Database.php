<?php

declare(strict_types=1);

namespace App\Database;

use App\Config\Env;
use PDO;

final class Database
{
    private ?PDO $pdo = null;

    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly string $name,
        private readonly string $user,
        private readonly string $pass,
    ) {
    }

    public static function fromEnv(): self
    {
        return new self(
            Env::get('DB_HOST', '127.0.0.1'),
            (int) Env::get('DB_PORT', '3306'),
            Env::get('DB_NAME', ''),
            Env::get('DB_USER', ''),
            Env::get('DB_PASS', ''),
        );
    }

    public function pdo(): PDO
    {
        if ($this->pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $this->host,
                $this->port,
                $this->name
            );

            $this->pdo = new PDO($dsn, $this->user, $this->pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }

        return $this->pdo;
    }
}