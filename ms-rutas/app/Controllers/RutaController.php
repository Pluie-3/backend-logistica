<?php

namespace App\Controllers;

use App\Models\Ruta;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class RutaController
{
    public function index(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $query = Ruta::query();

        if (!empty($params['ciudad_origen'])) {
            $query->where('ciudad_origen', 'LIKE', '%' . trim($params['ciudad_origen']) . '%');
        }

        if (!empty($params['ciudad_destino'])) {
            $query->where('ciudad_destino', 'LIKE', '%' . trim($params['ciudad_destino']) . '%');
        }

        $rutas = $query->orderBy('id', 'desc')->get();

        return $this->json($response, [
            'success' => true,
            'data'    => $rutas
        ]);
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $ruta = Ruta::find($args['id']);

        if (!$ruta) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Ruta no encontrada'
            ], 404);
        }

        return $this->json($response, [
            'success' => true,
            'data'    => $ruta
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        $campos = ['ciudad_origen', 'ciudad_destino', 'distancia', 'tiempo_estimado'];

        foreach ($campos as $campo) {
            if (empty(trim((string) ($data[$campo] ?? '')))) {
                return $this->json($response, [
                    'success' => false,
                    'message' => "El campo {$campo} es obligatorio"
                ], 400);
            }
        }

        $origen    = trim($data['ciudad_origen']);
        $destino   = trim($data['ciudad_destino']);
        $distancia = (float) $data['distancia'];
        $tiempo    = trim($data['tiempo_estimado']);

        if (strcasecmp($origen, $destino) === 0) {
            return $this->json($response, [
                'success' => false,
                'message' => 'La ciudad de origen y destino no pueden ser iguales'
            ], 400);
        }

        if ($distancia <= 0) {
            return $this->json($response, [
                'success' => false,
                'message' => 'La distancia debe ser mayor a 0'
            ], 400);
        }

        $duplicada = Ruta::whereRaw('LOWER(ciudad_origen) = ?', [strtolower($origen)])
            ->whereRaw('LOWER(ciudad_destino) = ?', [strtolower($destino)])
            ->exists();

        if ($duplicada) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Ya existe una ruta registrada con ese mismo origen y destino'
            ], 409);
        }

        $ruta = Ruta::create([
            'ciudad_origen'   => $origen,
            'ciudad_destino'  => $destino,
            'distancia'       => $distancia,
            'tiempo_estimado' => $tiempo,
            'observaciones'   => trim($data['observaciones'] ?? '')
        ]);

        return $this->json($response, [
            'success' => true,
            'message' => 'Ruta registrada correctamente',
            'data'    => $ruta
        ], 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $ruta = Ruta::find($args['id']);

        if (!$ruta) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Ruta no encontrada'
            ], 404);
        }

        $data = (array) $request->getParsedBody();

        $origen    = trim($data['ciudad_origen'] ?? $ruta->ciudad_origen);
        $destino   = trim($data['ciudad_destino'] ?? $ruta->ciudad_destino);
        $distancia = isset($data['distancia']) ? (float) $data['distancia'] : (float) $ruta->distancia;
        $tiempo    = trim($data['tiempo_estimado'] ?? $ruta->tiempo_estimado);

        if (strcasecmp($origen, $destino) === 0) {
            return $this->json($response, [
                'success' => false,
                'message' => 'La ciudad de origen y destino no pueden ser iguales'
            ], 400);
        }

        if ($distancia <= 0) {
            return $this->json($response, [
                'success' => false,
                'message' => 'La distancia debe ser mayor a 0'
            ], 400);
        }

        $ruta->update([
            'ciudad_origen'   => $origen,
            'ciudad_destino'  => $destino,
            'distancia'       => $distancia,
            'tiempo_estimado' => $tiempo,
            'observaciones'   => trim($data['observaciones'] ?? $ruta->observaciones)
        ]);

        return $this->json($response, [
            'success' => true,
            'message' => 'Ruta actualizada correctamente',
            'data'    => $ruta
        ]);
    }

    public function destroy(Request $request, Response $response, array $args): Response
    {
        $ruta = Ruta::find($args['id']);

        if (!$ruta) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Ruta no encontrada'
            ], 404);
        }

        $ruta->delete();

        return $this->json($response, [
            'success' => true,
            'message' => 'Ruta eliminada correctamente'
        ]);
    }

    private function json(Response $response, array $payload, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json');
    }
}