<?php

namespace App\Controllers;

use App\Models\Ruta;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class RutaController
{
    private const ESTADOS_VALIDOS = ['activa', 'inactiva', 'en_mantenimiento'];

    public function index(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $query = Ruta::query();

        if (!empty($params['codigo'])) {
            $query->where('codigo', 'LIKE', '%' . strtoupper(trim($params['codigo'])) . '%');
        }

        if (!empty($params['origen'])) {
            $query->where('origen', 'LIKE', '%' . trim($params['origen']) . '%');
        }

        if (!empty($params['destino'])) {
            $query->where('destino', 'LIKE', '%' . trim($params['destino']) . '%');
        }

        if (!empty($params['estado'])) {
            $query->where('estado', trim($params['estado']));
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

        $campos = ['codigo', 'nombre', 'origen', 'destino', 'distancia_km', 'tiempo_estimado_horas'];

        foreach ($campos as $campo) {
            if (empty(trim((string) ($data[$campo] ?? '')))) {
                return $this->json($response, [
                    'success' => false,
                    'message' => "El campo {$campo} es obligatorio"
                ], 400);
            }
        }

        $codigo    = strtoupper(trim($data['codigo']));
        $origen    = trim($data['origen']);
        $destino   = trim($data['destino']);
        $distancia = (float) $data['distancia_km'];
        $tiempo    = (float) $data['tiempo_estimado_horas'];
        $estado    = trim($data['estado'] ?? 'activa');

        if (!in_array($estado, self::ESTADOS_VALIDOS, true)) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Estado inválido. Use: activa, inactiva o en_mantenimiento'
            ], 400);
        }

        if (strcasecmp($origen, $destino) === 0) {
            return $this->json($response, [
                'success' => false,
                'message' => 'El origen y el destino no pueden ser iguales'
            ], 400);
        }

        if ($distancia <= 0 || $tiempo <= 0) {
            return $this->json($response, [
                'success' => false,
                'message' => 'La distancia y el tiempo estimado deben ser mayores a 0'
            ], 400);
        }

        if (Ruta::where('codigo', $codigo)->exists()) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Ya existe una ruta registrada con ese código'
            ], 409);
        }

        $ruta = Ruta::create([
            'codigo'                => $codigo,
            'nombre'                => trim($data['nombre']),
            'origen'                => $origen,
            'destino'               => $destino,
            'distancia_km'          => $distancia,
            'tiempo_estimado_horas' => $tiempo,
            'descripcion'           => trim($data['descripcion'] ?? ''),
            'estado'                => $estado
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

        $codigo    = strtoupper(trim($data['codigo'] ?? $ruta->codigo));
        $origen    = trim($data['origen'] ?? $ruta->origen);
        $destino   = trim($data['destino'] ?? $ruta->destino);
        $distancia = isset($data['distancia_km']) ? (float) $data['distancia_km'] : (float) $ruta->distancia_km;
        $tiempo    = isset($data['tiempo_estimado_horas']) ? (float) $data['tiempo_estimado_horas'] : (float) $ruta->tiempo_estimado_horas;
        $estado    = trim($data['estado'] ?? $ruta->estado);

        if (!in_array($estado, self::ESTADOS_VALIDOS, true)) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Estado inválido. Use: activa, inactiva o en_mantenimiento'
            ], 400);
        }

        if (strcasecmp($origen, $destino) === 0) {
            return $this->json($response, [
                'success' => false,
                'message' => 'El origen y el destino no pueden ser iguales'
            ], 400);
        }

        if ($distancia <= 0 || $tiempo <= 0) {
            return $this->json($response, [
                'success' => false,
                'message' => 'La distancia y el tiempo estimado deben ser mayores a 0'
            ], 400);
        }

        if (Ruta::where('codigo', $codigo)->where('id', '!=', $ruta->id)->exists()) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Otra ruta ya tiene registrado ese código'
            ], 409);
        }

        $ruta->update([
            'codigo'                => $codigo,
            'nombre'                => trim($data['nombre'] ?? $ruta->nombre),
            'origen'                => $origen,
            'destino'               => $destino,
            'distancia_km'          => $distancia,
            'tiempo_estimado_horas' => $tiempo,
            'descripcion'           => trim($data['descripcion'] ?? $ruta->descripcion),
            'estado'                => $estado
        ]);

        return $this->json($response, [
            'success' => true,
            'message' => 'Ruta actualizada correctamente',
            'data'    => $ruta
        ]);
    }

    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $ruta = Ruta::find($args['id']);

        if (!$ruta) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Ruta no encontrada'
            ], 404);
        }

        $data = (array) $request->getParsedBody();
        $estado = trim($data['estado'] ?? '');

        if (!in_array($estado, self::ESTADOS_VALIDOS, true)) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Estado inválido. Use: activa, inactiva o en_mantenimiento'
            ], 400);
        }

        $ruta->estado = $estado;
        $ruta->save();

        return $this->json($response, [
            'success' => true,
            'message' => 'Estado de la ruta actualizado',
            'data'    => $ruta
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