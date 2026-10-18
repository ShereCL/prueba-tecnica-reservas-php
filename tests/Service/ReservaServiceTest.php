<?php

declare(strict_types=1);

namespace Tests\Service;

use App\Exception\ConflictException;
use App\Exception\NotFoundException;
use App\Service\ReservaService;
use Tests\Support\BaseDatosTestCase;

final class ReservaServiceTest extends BaseDatosTestCase
{
    private ReservaService $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->servicio = $this->crearServicio();
    }

    /** @return array<string, mixed> */
    private function crearReservaPendiente(): array
    {
        return $this->servicio->crear([
            'nombre_huesped' => 'Lucía Fernández',
            'email_huesped' => 'lucia@example.com',
            'nombre_alojamiento' => 'Hotel Plaza Mayor',
            'fecha_entrada' => '2026-08-10',
            'fecha_salida' => '2026-08-15',
            'importe' => '425.50',
        ]);
    }

    public function testCrearGuardaLaReservaComoPendienteYRegistraSuEvento(): void
    {
        $reserva = $this->crearReservaPendiente();

        $this->assertSame('pendiente', $reserva['estado']);
        $this->assertCount(1, $reserva['eventos']);
        $this->assertSame('creada', $reserva['eventos'][0]['tipo']);
    }

    public function testConfirmarUnaReservaCambiaSuEstadoYAnadeUnEvento(): void
    {
        $id = (int) $this->crearReservaPendiente()['id'];

        $reserva = $this->servicio->cambiarEstado($id, 'confirmada');

        $this->assertSame('confirmada', $reserva['estado']);
        $this->assertSame(['creada', 'confirmada'], array_column($reserva['eventos'], 'tipo'));
    }

    public function testCancelarUnaReservaCambiaSuEstadoYAnadeUnEvento(): void
    {
        $id = (int) $this->crearReservaPendiente()['id'];

        $reserva = $this->servicio->cambiarEstado($id, 'cancelada');

        $this->assertSame('cancelada', $reserva['estado']);
        $this->assertSame(['creada', 'cancelada'], array_column($reserva['eventos'], 'tipo'));
    }

    public function testUnaReservaCanceladaNoAdmiteMasCambios(): void
    {
        $id = (int) $this->crearReservaPendiente()['id'];
        $this->servicio->cambiarEstado($id, 'cancelada');

        try {
            $this->servicio->cambiarEstado($id, 'confirmada');
            $this->fail('Se esperaba una ConflictException.');
        } catch (ConflictException) {
            // Es lo esperado: el intento se rechaza.
        }

        // Y el intento rechazado no debe haber dejado rastro.
        $reserva = $this->servicio->detalle($id);
        $this->assertSame('cancelada', $reserva['estado']);
        $this->assertCount(2, $reserva['eventos']);
    }

    public function testNoSePuedeConfirmarDosVeces(): void
    {
        $id = (int) $this->crearReservaPendiente()['id'];
        $this->servicio->cambiarEstado($id, 'confirmada');

        $this->expectException(ConflictException::class);

        $this->servicio->cambiarEstado($id, 'confirmada');
    }

    public function testCambiarElEstadoDeUnaReservaInexistenteDaNotFound(): void
    {
        $this->expectException(NotFoundException::class);

        $this->servicio->cambiarEstado(999999, 'cancelada');
    }
}