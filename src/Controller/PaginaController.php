<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\NotFoundException;
use App\Http\Request;
use App\Http\Response;
use App\Service\ReservaService;
use App\View\TemplateRenderer;

final class PaginaController
{
    public function __construct(
        private readonly ReservaService $service,
        private readonly TemplateRenderer $vistas,
    ) {
    }

    /**
     * Muestra el listado de reservas, con filtros opcionales por query string
     *
     * @param array<string, string> $params
     */
    public function listado(Request $req, array $params): Response
    {
        $filtros = $req->query();
        $reservas = $this->service->listar($filtros);

        return Response::html(
            $this->vistas->render('reservas/listado.html.twig', [
                'reservas' => $reservas,
                'filtros' => $filtros,
            ])
        );
    }

    /**
     * Muestra el formulario para crear una reserva
     *
     * @param array<string, string> $params
     */
    public function nueva(Request $req, array $params): Response
    {
        return Response::html($this->vistas->render('reservas/nueva.html.twig'));
    }

    /**
     * Muestra el detalle de una reserva
     *
     * @param array<string, string> $params
     */
    public function detalle(Request $req, array $params): Response
    {
        $id = filter_var(
            $params['id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($id === false) {
            throw new NotFoundException('Reserva no encontrada.');
        }

        $reserva = $this->service->detalle($id);

        return Response::html(
            $this->vistas->render('reservas/detalle.html.twig', [
                'reserva' => $reserva,
            ])
        );
    }
}