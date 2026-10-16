<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\NotFoundException;
use App\Http\Request;
use App\Http\Response;
use App\Service\ReservaService;

final class ReservaController
{
    public function __construct(private readonly ReservaService $service)
    {
    }
    
    /** @param array<string, string> $params */
    public function index(Request $req, array $params) : Response
    {
        return Response::json(['data'=> $this->service->listar($req->query())]);
    }

    /** @param array<string, string> $params */
    public function show(Request $req, array $params): Response
    {
        return Response::json(['data' => $this->service->detalle($this->id($params))]);
    }

    /** @param array<string, string> $params */
    public function store(Request $req, array $params): Response
    {
        $reserva = $this->service->crear($req->json());

        return Response::json(['data' => $reserva], 201, [
            'Location' => '/api/reservas/' . $reserva['id'],
        ]);
    }

        /** @param array<string, string> $params */
    public function cambiarEstado(Request $req, array $params): Response
    {
        $estado = $req->json()['estado'] ?? null;

        return Response::json([
            'data' => $this->service->cambiarEstado($this->id($params), $estado),
        ]);
    }

    /** @param array<string, string> $params */
    private function id(array $params): int
    {
        $id = $params['id'] ?? '';

        if (!ctype_digit($id) || (int) $id < 1) {
            throw new NotFoundException('Reserva no encontrada.');
        }

        return (int) $id;
    }
}

