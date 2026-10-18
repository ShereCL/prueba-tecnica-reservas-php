<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Config\Env;
use App\Database\Database;
use App\Repository\EventoRepository;
use App\Repository\ReservaRepository;
use App\Service\ReservaService;
use App\Validation\ReservaValidator;
use PDO;
use PHPUnit\Framework\TestCase;

abstract class BaseDatosTestCase extends TestCase
{
    protected PDO $pdo;

    protected function setUp(): void
    {
        $raiz = dirname(__DIR__, 2);

        if (!is_readable($raiz . '/.env')) {
            $this->markTestSkipped('No hay archivo .env.');
        }

        Env::load($raiz . '/.env');

        $nombre = Env::get('DB_TEST_NAME', '');

        if ($nombre === '') {
            $this->markTestSkipped('Define DB_TEST_NAME en .env para ejecutar los tests con base de datos.');
        }

        if (!str_ends_with($nombre, '_test')) {
            $this->fail('DB_TEST_NAME debe acabar en "_test": estos tests borran las tablas.');
        }

        $this->pdo = (new Database(
            Env::get('DB_HOST', '127.0.0.1'),
            (int) Env::get('DB_PORT', '3306'),
            $nombre,
            Env::get('DB_TEST_USER', ''),
            Env::get('DB_TEST_PASS', ''),
        ))->pdo();

        $this->recrearTablas($raiz . '/database/reservas.sql');
    }

    protected function crearServicio(): ReservaService
    {
        return new ReservaService(
            $this->pdo,
            new ReservaRepository($this->pdo),
            new EventoRepository($this->pdo),
            new ReservaValidator(),
        );
    }

    private function recrearTablas(string $ficheroSql): void
    {
        preg_match_all('/CREATE TABLE.*?;/s', (string) file_get_contents($ficheroSql), $coincidencias);

        if (count($coincidencias[0]) !== 2) {
            $this->fail('No se encontraron los dos CREATE TABLE en database/reservas.sql.');
        }

        $this->pdo->exec('DROP TABLE IF EXISTS reserva_evento');
        $this->pdo->exec('DROP TABLE IF EXISTS reserva');

        foreach ($coincidencias[0] as $sentencia) {
            $this->pdo->exec($sentencia);
        }
    }
}