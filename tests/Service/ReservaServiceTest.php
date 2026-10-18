<?php

declare(strict_types=1);

namespace Tests\Service;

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

    public function testCrearGuardaLaReservaComoPendienteYRegistraSuEvento(): void
    {
        $reserva = $this->servicio->crear([
            'nombre_huesped' => 'Lucía Fernández',
            'email_huesped' => 'lucia@example.com',
            'nombre_alojamiento' => 'Hotel Plaza Mayor',
            'fecha_entrada' => '2026-08-10',
            'fecha_salida' => '2026-08-15',
            'importe' => '425.50',
        ]);

        $this->assertSame('pendiente', $reserva['estado']);
        $this->assertCount(1, $reserva['eventos']);
        $this->assertSame('creada', $reserva['eventos'][0]['tipo']);
    }
}