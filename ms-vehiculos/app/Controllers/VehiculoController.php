<?php

namespace App\Controllers;

use App\Models\Vehiculo;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class VehiculoController
{
    private const ESTADOS_VALIDOS = ['disponible', 'en_ruta', 'mantenimiento', 'inactivo'];

    public function index(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $query = Vehiculo::query();

        if (!empty($params['placa'])) {
            $query->where('placa', 'LIKE', '%' . strtoupper(trim($params['placa'])) . '%');
        }

        if (!empty($params['tipo'])) {
            $query->where('tipo', 'LIKE', '%' . trim($params['tipo']) . '%');
        }

        if (!empty($params['estado'])) {
            $query->where('estado', trim($params['estado']));
        }

        $vehiculos = $query->orderBy('id', 'desc')->get();

        return $this->json($response, [
            'success' => true,
            'data'    => $vehiculos
        ]);
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $vehiculo = Vehiculo::find($args['id']);

        if (!$vehiculo) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Vehículo no encontrado'
            ], 404);
        }

        return $this->json($response, [
            'success' => true,
            'data'    => $vehiculo
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        $campos = [
            'placa', 'marca', 'modelo', 'anio', 'tipo',
            'capacidad_kg', 'fecha_vencimiento_soat', 'fecha_vencimiento_tecnomecanica'
        ];

        foreach ($campos as $campo) {
            if (empty(trim((string) ($data[$campo] ?? '')))) {
                return $this->json($response, [
                    'success' => false,
                    'message' => "El campo {$campo} es obligatorio"
                ], 400);
            }
        }

        $placa     = strtoupper(trim($data['placa']));
        $capacidad = (float) $data['capacidad_kg'];
        $soat      = trim($data['fecha_vencimiento_soat']);
        $tecno     = trim($data['fecha_vencimiento_tecnomecanica']);
        $estado    = trim($data['estado'] ?? 'disponible');

        if (!in_array($estado, self::ESTADOS_VALIDOS, true)) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Estado inválido. Use: disponible, en_ruta, mantenimiento o inactivo'
            ], 400);
        }

        if ($capacidad <= 0) {
            return $this->json($response, [
                'success' => false,
                'message' => 'La capacidad en kg debe ser mayor a 0'
            ], 400);
        }

        if ($soat < date('Y-m-d')) {
            return $this->json($response, [
                'success' => false,
                'message' => 'El SOAT del vehículo está vencido'
            ], 400);
        }

        if ($tecno < date('Y-m-d')) {
            return $this->json($response, [
                'success' => false,
                'message' => 'La revisión tecnomecánica está vencida'
            ], 400);
        }

        if (Vehiculo::where('placa', $placa)->exists()) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Ya existe un vehículo registrado con esa placa'
            ], 409);
        }

        $vehiculo = Vehiculo::create([
            'placa'                           => $placa,
            'marca'                           => trim($data['marca']),
            'modelo'                          => trim($data['modelo']),
            'anio'                            => (int) $data['anio'],
            'tipo'                            => trim($data['tipo']),
            'capacidad_kg'                    => $capacidad,
            'fecha_vencimiento_soat'          => $soat,
            'fecha_vencimiento_tecnomecanica' => $tecno,
            'estado'                          => $estado
        ]);

        return $this->json($response, [
            'success' => true,
            'message' => 'Vehículo registrado correctamente',
            'data'    => $vehiculo
        ], 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $vehiculo = Vehiculo::find($args['id']);

        if (!$vehiculo) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Vehículo no encontrado'
            ], 404);
        }

        $data = (array) $request->getParsedBody();

        $placa     = strtoupper(trim($data['placa'] ?? $vehiculo->placa));
        $capacidad = isset($data['capacidad_kg']) ? (float) $data['capacidad_kg'] : (float) $vehiculo->capacidad_kg;
        $soat      = trim($data['fecha_vencimiento_soat'] ?? $vehiculo->fecha_vencimiento_soat);
        $tecno     = trim($data['fecha_vencimiento_tecnomecanica'] ?? $vehiculo->fecha_vencimiento_tecnomecanica);
        $estado    = trim($data['estado'] ?? $vehiculo->estado);

        if (!in_array($estado, self::ESTADOS_VALIDOS, true)) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Estado inválido. Use: disponible, en_ruta, mantenimiento o inactivo'
            ], 400);
        }

        if ($capacidad <= 0) {
            return $this->json($response, [
                'success' => false,
                'message' => 'La capacidad en kg debe ser mayor a 0'
            ], 400);
        }

        if ($soat < date('Y-m-d')) {
            return $this->json($response, [
                'success' => false,
                'message' => 'La fecha de vencimiento del SOAT no puede estar vencida'
            ], 400);
        }

        if ($tecno < date('Y-m-d')) {
            return $this->json($response, [
                'success' => false,
                'message' => 'La fecha de la revisión tecnomecánica no puede estar vencida'
            ], 400);
        }

        if (Vehiculo::where('placa', $placa)->where('id', '!=', $vehiculo->id)->exists()) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Otro vehículo ya tiene registrada esa placa'
            ], 409);
        }

        $vehiculo->update([
            'placa'                           => $placa,
            'marca'                           => trim($data['marca'] ?? $vehiculo->marca),
            'modelo'                          => trim($data['modelo'] ?? $vehiculo->modelo),
            'anio'                            => isset($data['anio']) ? (int) $data['anio'] : $vehiculo->anio,
            'tipo'                            => trim($data['tipo'] ?? $vehiculo->tipo),
            'capacidad_kg'                    => $capacidad,
            'fecha_vencimiento_soat'          => $soat,
            'fecha_vencimiento_tecnomecanica' => $tecno,
            'estado'                          => $estado
        ]);

        return $this->json($response, [
            'success' => true,
            'message' => 'Vehículo actualizado correctamente',
            'data'    => $vehiculo
        ]);
    }

    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $vehiculo = Vehiculo::find($args['id']);

        if (!$vehiculo) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Vehículo no encontrado'
            ], 404);
        }

        $data = (array) $request->getParsedBody();
        $estado = trim($data['estado'] ?? '');

        if (!in_array($estado, self::ESTADOS_VALIDOS, true)) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Estado inválido. Use: disponible, en_ruta, mantenimiento o inactivo'
            ], 400);
        }

        $vehiculo->estado = $estado;
        $vehiculo->save();

        return $this->json($response, [
            'success' => true,
            'message' => 'Estado del vehículo actualizado',
            'data'    => $vehiculo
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