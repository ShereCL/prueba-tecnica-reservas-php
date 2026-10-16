<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class ReservaRepository
{
    private const COLUMNAS = 'id, nombre_huesped, email_huesped, nombre_alojamiento, '
        . 'fecha_entrada, fecha_salida, estado, importe, notas, fecha_creacion';

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array{estado?: string, desde?: string, hasta?: string, huesped?: string} $filtros
     * @return list<array<string, mixed>>
     */
    public function buscar(array $filtros, int $limite = 50, int $desplazamiento = 0): array
    {
        [$where, $params] = $this->construirWhere($filtros);

        $sql = 'SELECT ' . self::COLUMNAS . ' FROM reserva' . $where
            . ' ORDER BY fecha_creacion DESC, id DESC LIMIT :limite OFFSET :desplazamiento';

        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $nombre => $valor) {
            $stmt->bindValue($nombre, $valor);
        }
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':desplazamiento', $desplazamiento, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function buscarPorId(int $id, bool $bloquear = false): ?array
    {
        $sql = 'SELECT ' . self::COLUMNAS . ' FROM reserva WHERE id = :id'
            . ($bloquear ? ' FOR UPDATE' : '');

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);

        $fila = $stmt->fetch();

        return $fila === false ? null : $fila;
    }

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO reserva
                (nombre_huesped, email_huesped, nombre_alojamiento, fecha_entrada, fecha_salida, importe, notas)
             VALUES
                (:nombre_huesped, :email_huesped, :nombre_alojamiento, :fecha_entrada, :fecha_salida, :importe, :notas)'
        );

        $stmt->execute([
            ':nombre_huesped'     => $datos['nombre_huesped'],
            ':email_huesped'      => $datos['email_huesped'],
            ':nombre_alojamiento' => $datos['nombre_alojamiento'],
            ':fecha_entrada'      => $datos['fecha_entrada'],
            ':fecha_salida'       => $datos['fecha_salida'],
            ':importe'            => $datos['importe'],
            ':notas'              => $datos['notas'] ?? null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function actualizarEstado(int $id, string $estado): void
    {
        $stmt = $this->pdo->prepare('UPDATE reserva SET estado = :estado WHERE id = :id');
        $stmt->execute([':estado' => $estado, ':id' => $id]);
    }

    /**
     * @param array{estado?: string, desde?: string, hasta?: string, huesped?: string} $filtros
     * @return array{0: string, 1: array<string, string>}
     */
    private function construirWhere(array $filtros): array
    {
        $condiciones = [];
        $params = [];

        if (!empty($filtros['estado'])) {
            $condiciones[] = 'estado = :estado';
            $params[':estado'] = $filtros['estado'];
        }

        if (!empty($filtros['desde'])) {
            $condiciones[] = 'fecha_entrada >= :desde';
            $params[':desde'] = $filtros['desde'];
        }

        if (!empty($filtros['hasta'])) {
            $condiciones[] = 'fecha_entrada <= :hasta';
            $params[':hasta'] = $filtros['hasta'];
        }

        if (!empty($filtros['huesped'])) {
            $escapado = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filtros['huesped']);
            $condiciones[] = 'nombre_huesped LIKE :huesped';
            $params[':huesped'] = '%' . $escapado . '%';
        }

        $where = $condiciones === [] ? '' : ' WHERE ' . implode(' AND ', $condiciones);

        return [$where, $params];
    }
}