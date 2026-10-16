<?php
declare(strict_types=1);

namespace App\Service;

use App\Exception\ConflictException;
use App\Exception\NotFoundException;
use App\Repository\EventoRepository;
use App\Repository\ReservaRepository;
use App\Validation\ReservaValidator;
use PDO;
use Throwable;

final class ReservaService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly ReservaRepository $reservas,
        private readonly EventoRepository $eventos,
        private readonly ReservaValidator $validador,
    ) {  
    }

    /**
     * @param array<string, mixed> $query
     * @return list<array<string, mixed>>
     */
    public function listar(array $query): array
    {
        $filtros = $this->validador->validarFiltros($query);
        
        return $this->reservas->buscar($filtros);
    }

    /** @return array<string, mixed> */
    public function detalle(int $id): array
    {
        $reserva = $this-> reservas->buscarPorId($id);

        if($reserva === null) {
            throw new NotFoundException('Reserva no encontrada.');
        }

        $reserva['eventos'] = $this->eventos->listarPorReserva($id);

        return $reserva;
    }

        /**
     * @param array<string, mixed> $entrada
     * @return array<string, mixed>
     */
    public function crear(array $entrada): array
    {

        $datos = $this->validador->validarCreacion($entrada);

        $id = $this->enTransaccion(function () use ($datos): int {
            $id = $this->reservas->crear($datos);
            $this->eventos->crear($id, 'creada', 'Reserva creada');

            return $id;
        });

        return $this->detalle($id);
    }

    /** @return array<string, mixed> */
    public function cambiarEstado(int $id, mixed $estadoSolicitado): array
    {
        $nuevoEstado = $this->validador->validarEstadoDestino($estadoSolicitado);

        $this->enTransaccion(function () use ($id, $nuevoEstado): void {
            $reserva = $this->reservas->buscarPorId($id, true);

            if($reserva === null) {
                throw new NotFoundException('Reserva no encontrada.');
            }

            $this->comprobarTransicion($reserva['estado'], $nuevoEstado);

            $this->reservas->actualizarEstado($id, $nuevoEstado);
            $this->eventos->crear($id, $nuevoEstado, 'Reserva ' . $nuevoEstado);
            });

            return $this->detalle($id);
        }

        private function comprobarTransicion(string $actual, string $nuevo): void
    {
        if ($actual === 'cancelada') {
            throw new ConflictException('La reserva está cancelada y no admite más cambios.');
        }

        if ($actual === $nuevo) {
            throw new ConflictException("La reserva ya está $nuevo.");
        }
    }

    /**
     * @template T
     * @param callable(): T $operacion
     * @return T
     */
    private function enTransaccion(callable $operacion): mixed
    {
        $this->pdo->beginTransaction();

        try {
            $resultado = $operacion();
            $this->pdo->commit();

            return $resultado;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }
}