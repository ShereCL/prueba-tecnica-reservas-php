<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class EventoRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function listarPorReserva(int $reservaId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, reserva_id, tipo, descripcion, fecha_creacion
               FROM reserva_evento
              WHERE reserva_id = :reserva_id
              ORDER BY fecha_creacion ASC, id ASC'
        );
        $stmt->execute([':reserva_id' => $reservaId]);

        return $stmt->fetchAll();
    }

    public function crear(int $reservaId, string $tipo, string $descripcion): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO reserva_evento (reserva_id, tipo, descripcion)
             VALUES (:reserva_id, :tipo, :descripcion)'
        );
        $stmt->execute([
            ':reserva_id'  => $reservaId,
            ':tipo'        => $tipo,
            ':descripcion' => $descripcion,
        ]);
    }
}