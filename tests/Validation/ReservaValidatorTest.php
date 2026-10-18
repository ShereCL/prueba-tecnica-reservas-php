<?php

declare(strict_types=1);

namespace Tests\Validation;

use App\Exception\ValidationException;
use App\Validation\ReservaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReservaValidatorTest extends TestCase
{
    private ReservaValidator $validador;

    protected function setUp(): void
    {
        $this->validador = new ReservaValidator();
    }

    /**
     * @param array<string, mixed> $cambios
     * @return array<string, mixed>
     */
    private function entradaValida(array $cambios = []): array
    {
        return array_merge([
            'nombre_huesped' => 'Lucía Fernández',
            'email_huesped' => 'lucia@example.com',
            'nombre_alojamiento' => 'Hotel Plaza Mayor',
            'fecha_entrada' => '2026-08-10',
            'fecha_salida' => '2026-08-15',
            'importe' => '425.5',
        ], $cambios);
    }

    /**
     * @param array<string, mixed> $entrada
     * @return array<string, string>
     */
    private function erroresAlCrear(array $entrada): array
    {
        try {
            $this->validador->validarCreacion($entrada);
        } catch (ValidationException $e) {
            return $e->errores();
        }

        $this->fail('Se esperaba una ValidationException y no se lanzó.');
    }

    public function testUnaReservaValidaSeNormaliza(): void
    {
        $datos = $this->validador->validarCreacion($this->entradaValida());

        $this->assertSame('425.50', $datos['importe']);
        $this->assertSame('2026-08-10', $datos['fecha_entrada']);
        $this->assertNull($datos['notas']);
    }

    public function testLaSalidaNoPuedeSerIgualOAnteriorALaEntrada(): void
    {
        $errores = $this->erroresAlCrear(
            $this->entradaValida(['fecha_salida' => '2026-08-10'])
        );

        $this->assertArrayHasKey('fecha_salida', $errores);
    }

    public function testRechazaUnEmailNoValido(): void
    {
        $errores = $this->erroresAlCrear(
            $this->entradaValida(['email_huesped' => 'lucia@'])
        );

        $this->assertArrayHasKey('email_huesped', $errores);
    }

    public function testSinDatosFaltanTodosLosCamposObligatorios(): void
    {
        $errores = $this->erroresAlCrear([]);

        $this->assertEqualsCanonicalizing(
            [
                'nombre_huesped',
                'email_huesped',
                'nombre_alojamiento',
                'importe',
                'fecha_entrada',
                'fecha_salida',
            ],
            array_keys($errores)
        );
    }

    public function testRechazaUnTipoInesperadoEnUnCampoDeTexto(): void
    {
        $errores = $this->erroresAlCrear(
            $this->entradaValida(['nombre_huesped' => ['no', 'soy', 'texto']])
        );

        $this->assertSame('Debe ser un texto.', $errores['nombre_huesped']);
    }

    public function testRechazaUnaFechaQueNoExiste(): void
    {
        $errores = $this->erroresAlCrear(
            $this->entradaValida(['fecha_entrada' => '2026-02-30'])
        );

        $this->assertArrayHasKey('fecha_entrada', $errores);
    }

    #[DataProvider('importesNoValidos')]
    public function testRechazaImportesNoValidos(string $importe): void
    {
        $errores = $this->erroresAlCrear(
            $this->entradaValida(['importe' => $importe])
        );

        $this->assertArrayHasKey('importe', $errores);
    }

    /** @return array<string, array{string}> */
    public static function importesNoValidos(): array
    {
        return [
            'negativo' => ['-5'],
            'texto' => ['abc'],
            'coma decimal' => ['10,50'],
            'tres decimales' => ['1.234'],
            'vacío' => [''],
            'demasiados dígitos' => ['123456789'],
        ];
    }
    public function testRechazaUnRangoDeFechasInvertido(): void
    {
        $this->expectException(ValidationException::class);

        $this->validador->validarFiltros([
            'desde' => '2026-09-10',
            'hasta' => '2026-09-01',
        ]);
    }

    public function testIgnoraLosFiltrosVacios(): void
    {
        // El formulario HTML envía todos los campos aunque estén en blanco.
        $filtros = $this->validador->validarFiltros([
            'estado' => '',
            'desde' => '',
            'hasta' => '',
            'huesped' => '   ',
        ]);

        $this->assertSame([], $filtros);
    }

    public function testAceptaConfirmarYCancelarComoEstadoDestino(): void
    {
        $this->assertSame('confirmada', $this->validador->validarEstadoDestino('confirmada'));
        $this->assertSame('cancelada', $this->validador->validarEstadoDestino('cancelada'));
    }

    #[DataProvider('estadosDestinoNoValidos')]
    public function testRechazaEstadosDestinoNoValidos(mixed $estado): void
    {
        $this->expectException(ValidationException::class);

        $this->validador->validarEstadoDestino($estado);
    }

    /** @return array<string, array{mixed}> */
    public static function estadosDestinoNoValidos(): array
    {
        return [
            'pendiente' => ['pendiente'],
            'estado inventado' => ['archivada'],
            'vacío' => [''],
            'número' => [1],
            'nulo' => [null],
            'lista' => [['cancelada']],
        ];
    }
}