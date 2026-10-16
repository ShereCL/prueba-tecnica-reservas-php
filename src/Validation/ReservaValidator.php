<?php

declare(strict_types=1);

namespace App\Validation;

use App\Exception\ValidationException;
use DateTimeImmutable;

final class ReservaValidator
{
    public const ESTADOS = ['pendiente', 'confirmada', 'cancelada'];
    public const ESTADOS_DESTINO = ['confirmada', 'cancelada'];

    private const MSG_FECHA = 'Fecha no válida. Usa el formato AAAA-MM-DD.';

    /**
     * @param array<string, mixed> $entrada
     * @return array<string, mixed>
     */
    public function validarCreacion(array $entrada): array
    {
        $errores = [];

        $datos = [
            'nombre_huesped'     => $this->texto($entrada, 'nombre_huesped', 150, true, $errores),
            'email_huesped'      => $this->email($entrada, $errores),
            'nombre_alojamiento' => $this->texto($entrada, 'nombre_alojamiento', 150, true, $errores),
            'importe'            => $this->importe($entrada, $errores),
            'notas'              => $this->texto($entrada, 'notas', 1000, false, $errores),
        ];

        $entrada_ = $this->fechaObligatoria($entrada, 'fecha_entrada', $errores);
        $salida = $this->fechaObligatoria($entrada, 'fecha_salida', $errores);

        if ($entrada_ !== null && $salida !== null && $salida <= $entrada_) {
            $errores['fecha_salida'] = 'La fecha de salida debe ser posterior a la de entrada.';
        }

        $datos['fecha_entrada'] = $entrada_?->format('Y-m-d');
        $datos['fecha_salida'] = $salida?->format('Y-m-d');

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        return $datos;
    }

    /**
     * @param array<string, mixed> $query
     * @return array{estado?: string, desde?: string, hasta?: string, huesped?: string}
     */
    public function validarFiltros(array $query): array
    {
        $errores = [];
        $filtros = [];

        $estado = $this->cadenaOpcional($query, 'estado', $errores);
        if ($estado !== null) {
            if (in_array($estado, self::ESTADOS, true)) {
                $filtros['estado'] = $estado;
            } else {
                $errores['estado'] = 'Estado no válido. Valores permitidos: ' . implode(', ', self::ESTADOS) . '.';
            }
        }

        $fechas = [];
        foreach (['desde', 'hasta'] as $campo) {
            $texto = $this->cadenaOpcional($query, $campo, $errores);
            if ($texto === null) {
                continue;
            }
            $fecha = $this->parseFecha($texto);
            if ($fecha === null) {
                $errores[$campo] = self::MSG_FECHA;
                continue;
            }
            $fechas[$campo] = $fecha;
            $filtros[$campo] = $fecha->format('Y-m-d');
        }

        if (isset($fechas['desde'], $fechas['hasta']) && $fechas['desde'] > $fechas['hasta']) {
            $errores['hasta'] = 'La fecha "hasta" no puede ser anterior a "desde".';
        }

        $huesped = $this->cadenaOpcional($query, 'huesped', $errores);
        if ($huesped !== null) {
            if (mb_strlen($huesped, 'UTF-8') > 100) {
                $errores['huesped'] = 'La búsqueda no puede superar los 100 caracteres.';
            } else {
                $filtros['huesped'] = $huesped;
            }
        }

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        return $filtros;
    }

    public function validarEstadoDestino(mixed $estado): string
    {
        if (!is_string($estado) || !in_array($estado, self::ESTADOS_DESTINO, true)) {
            throw new ValidationException([
                'estado' => 'El estado debe ser: ' . implode(' o ', self::ESTADOS_DESTINO) . '.',
            ]);
        }

        return $estado;
    }

    /** @param array<string, string> $errores */
    private function texto(array $entrada, string $campo, int $max, bool $obligatorio, array &$errores): ?string
    {
        $valor = $entrada[$campo] ?? null;

        if ($valor === null || (is_string($valor) && trim($valor) === '')) {
            if ($obligatorio) {
                $errores[$campo] = 'Este campo es obligatorio.';
            }
            return null;
        }

        if (!is_string($valor)) {
            $errores[$campo] = 'Debe ser un texto.';
            return null;
        }

        $valor = trim($valor);

        if (mb_strlen($valor, 'UTF-8') > $max) {
            $errores[$campo] = "No puede superar los $max caracteres.";
            return null;
        }

        return $valor;
    }

    /** @param array<string, string> $errores */
    private function email(array $entrada, array &$errores): ?string
    {
        $valor = $entrada['email_huesped'] ?? null;

        if (!is_string($valor) || trim($valor) === '') {
            $errores['email_huesped'] = 'Este campo es obligatorio.';
            return null;
        }

        $valor = trim($valor);

        if (mb_strlen($valor, 'UTF-8') > 255 || filter_var($valor, FILTER_VALIDATE_EMAIL) === false) {
            $errores['email_huesped'] = 'El email no tiene un formato válido.';
            return null;
        }

        return $valor;
    }

    /** @param array<string, string> $errores */
    private function importe(array $entrada, array &$errores): ?string
    {
        $valor = $entrada['importe'] ?? null;

        if ($valor === null || $valor === '') {
            $errores['importe'] = 'Este campo es obligatorio.';
            return null;
        }

        if (is_int($valor) || is_float($valor)) {
            $valor = (string) $valor;
        }

        if (!is_string($valor) || preg_match('/^\d{1,8}(\.\d{1,2})?$/', trim($valor)) !== 1) {
            $errores['importe'] = 'Debe ser un número positivo con hasta 2 decimales y punto decimal (máximo 99999999.99).';
            return null;
        }

        return number_format((float) trim($valor), 2, '.', '');
    }

    /** @param array<string, string> $errores */
    private function fechaObligatoria(array $entrada, string $campo, array &$errores): ?DateTimeImmutable
    {
        $valor = $entrada[$campo] ?? null;

        if ($valor === null || $valor === '') {
            $errores[$campo] = 'Este campo es obligatorio.';
            return null;
        }

        $fecha = $this->parseFecha($valor);

        if ($fecha === null) {
            $errores[$campo] = self::MSG_FECHA;
        }

        return $fecha;
    }

    private function parseFecha(mixed $valor): ?DateTimeImmutable
    {
        if (!is_string($valor)) {
            return null;
        }

        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        return $fecha !== false && $fecha->format('Y-m-d') === $valor ? $fecha : null;
    }

    /** @param array<string, string> $errores */
    private function cadenaOpcional(array $query, string $campo, array &$errores): ?string
    {
        $valor = $query[$campo] ?? null;

        if ($valor === null) {
            return null;
        }

        if (!is_string($valor)) {
            $errores[$campo] = 'Valor no válido.';
            return null;
        }

        $valor = trim($valor);

        return $valor === '' ? null : $valor;
    }
}