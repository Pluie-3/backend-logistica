<?php

namespace App\Controllers;

use App\Models\Viaje;
use Illuminate\Database\Capsule\Manager as Capsule;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ViajeController
{
    private const ESTADOS_VALIDOS = ['programado', 'en_transito', 'retrasado', 'finalizado', 'cancelado'];

    public function index(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $query = Viaje::query();

        if (!empty($params['codigo'])) {
            $query->where('codigo', 'LIKE', '%' . strtoupper(trim($params['codigo'])) . '%');
        }

        if (!empty($params['estado'])) {
            $query->where('estado', trim($params['estado']));
        }

        if (!empty($params['conductor_id'])) {
            $query->where('conductor_id', (int) $params['conductor_id']);
        }

        if (!empty($params['vehiculo_id'])) {
            $query->where('vehiculo_id', (int) $params['vehiculo_id']);
        }

        if (!empty($params['ruta_id'])) {
            $query->where('ruta_id', (int) $params['ruta_id']);
        }

        $viajes = $query->orderBy('id', 'desc')->get();

        return $this->json($response, [
            'success' => true,
            'data'    => $viajes
        ]);
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $viaje = Viaje::find($args['id']);

        if (!$viaje) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Viaje no encontrado'
            ], 404);
        }

        $seguimientos = Capsule::table('seguimientos_viajes')
            ->where('programacion_viaje_id', $viaje->id)
            ->orderBy('fecha', 'asc')
            ->orderBy('hora', 'asc')
            ->get();

        return $this->json($response, [
            'success'      => true,
            'data'         => $viaje,
            'seguimientos' => $seguimientos
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        $campos = [
            'codigo',
            'conductor_id',
            'vehiculo_id',
            'ruta_id',
            'fecha_salida',
            'fecha_llegada_estimada',
            'carga_descripcion',
            'peso_carga_kg'
        ];

        foreach ($campos as $campo) {
            if (empty(trim((string) ($data[$campo] ?? '')))) {
                return $this->json($response, [
                    'success' => false,
                    'message' => "El campo {$campo} es obligatorio"
                ], 400);
            }
        }

        $codigo      = strtoupper(trim($data['codigo']));
        $conductorId = (int) $data['conductor_id'];
        $vehiculoId  = (int) $data['vehiculo_id'];
        $rutaId      = (int) $data['ruta_id'];
        $pesoCarga   = (float) $data['peso_carga_kg'];
        $estado      = trim($data['estado'] ?? 'programado');

        if (!in_array($estado, self::ESTADOS_VALIDOS, true)) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Estado inválido. Use: programado, en_transito, retrasado, finalizado o cancelado'
            ], 400);
        }

        if ($pesoCarga <= 0) {
            return $this->json($response, [
                'success' => false,
                'message' => 'El peso de la carga debe ser mayor a 0'
            ], 400);
        }

        if (strtotime($data['fecha_llegada_estimada']) <= strtotime($data['fecha_salida'])) {
            return $this->json($response, [
                'success' => false,
                'message' => 'La fecha de llegada estimada debe ser posterior a la fecha de salida'
            ], 400);
        }

        if (Viaje::where('codigo', $codigo)->exists()) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Ya existe un viaje registrado con ese código'
            ], 409);
        }

        $conductor = Capsule::connection('conductores')->table('conductores')->where('id', $conductorId)->first();
        if (!$conductor || $conductor->estado !== 'disponible') {
            return $this->json($response, [
                'success' => false,
                'message' => 'El conductor seleccionado no existe o no está disponible'
            ], 400);
        }

        $vehiculo = Capsule::connection('vehiculos')->table('vehiculos')->where('id', $vehiculoId)->first();
        if (!$vehiculo || $vehiculo->estado !== 'disponible') {
            return $this->json($response, [
                'success' => false,
                'message' => 'El vehículo seleccionado no existe o no está disponible'
            ], 400);
        }

        $capacidadVehiculo = (float) ($vehiculo->capacidad_carga ?? $vehiculo->capacidad_kg ?? 0);
        if ($capacidadVehiculo > 0 && $pesoCarga > $capacidadVehiculo) {
            return $this->json($response, [
                'success' => false,
                'message' => "El peso de la carga ({$pesoCarga} kg) supera la capacidad del vehículo ({$capacidadVehiculo} kg)"
            ], 400);
        }

        $ruta = Capsule::connection('rutas')->table('rutas')->where('id', $rutaId)->first();
        if (!$ruta) {
            return $this->json($response, [
                'success' => false,
                'message' => 'La ruta seleccionada no existe'
            ], 400);
        }

        $viaje = Viaje::create([
            'codigo'                 => $codigo,
            'conductor_id'           => $conductorId,
            'vehiculo_id'            => $vehiculoId,
            'ruta_id'                => $rutaId,
            'fecha_salida'           => trim($data['fecha_salida']),
            'fecha_llegada_estimada' => trim($data['fecha_llegada_estimada']),
            'fecha_llegada_real'     => !empty($data['fecha_llegada_real']) ? trim($data['fecha_llegada_real']) : null,
            'carga_descripcion'      => trim($data['carga_descripcion']),
            'peso_carga_kg'          => $pesoCarga,
            'observaciones'          => trim($data['observaciones'] ?? ''),
            'estado'                 => $estado
        ]);

        Capsule::table('seguimientos_viajes')->insert([
            'programacion_viaje_id' => $viaje->id,
            'fecha'                 => date('Y-m-d'),
            'hora'                  => date('H:i:s'),
            'estado'                => $estado,
            'novedad'               => 'Viaje programado en el sistema',
            'created_at'            => date('Y-m-d H:i:s'),
            'updated_at'            => date('Y-m-d H:i:s')
        ]);

        return $this->json($response, [
            'success' => true,
            'message' => 'Viaje registrado correctamente',
            'data'    => $viaje
        ], 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $viaje = Viaje::find($args['id']);

        if (!$viaje) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Viaje no encontrado'
            ], 404);
        }

        $data = (array) $request->getParsedBody();

        $codigo      = strtoupper(trim($data['codigo'] ?? $viaje->codigo));
        $conductorId = isset($data['conductor_id']) ? (int) $data['conductor_id'] : (int) $viaje->conductor_id;
        $vehiculoId  = isset($data['vehiculo_id']) ? (int) $data['vehiculo_id'] : (int) $viaje->vehiculo_id;
        $rutaId      = isset($data['ruta_id']) ? (int) $data['ruta_id'] : (int) $viaje->ruta_id;
        $pesoCarga   = isset($data['peso_carga_kg']) ? (float) $data['peso_carga_kg'] : (float) $viaje->peso_carga_kg;
        $estado      = trim($data['estado'] ?? $viaje->estado);

        if (!in_array($estado, self::ESTADOS_VALIDOS, true)) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Estado inválido. Use: programado, en_transito, retrasado, finalizado o cancelado'
            ], 400);
        }

        if ($pesoCarga <= 0) {
            return $this->json($response, [
                'success' => false,
                'message' => 'El peso de la carga debe ser mayor a 0'
            ], 400);
        }

        if (Viaje::where('codigo', $codigo)->where('id', '!=', $viaje->id)->exists()) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Otro viaje ya tiene registrado ese código'
            ], 409);
        }

        $viaje->update([
            'codigo'                 => $codigo,
            'conductor_id'           => $conductorId,
            'vehiculo_id'            => $vehiculoId,
            'ruta_id'                => $rutaId,
            'fecha_salida'           => trim($data['fecha_salida'] ?? $viaje->fecha_salida),
            'fecha_llegada_estimada' => trim($data['fecha_llegada_estimada'] ?? $viaje->fecha_llegada_estimada),
            'fecha_llegada_real'     => array_key_exists('fecha_llegada_real', $data) ? $data['fecha_llegada_real'] : $viaje->fecha_llegada_real,
            'carga_descripcion'      => trim($data['carga_descripcion'] ?? $viaje->carga_descripcion),
            'peso_carga_kg'          => $pesoCarga,
            'observaciones'          => trim($data['observaciones'] ?? $viaje->observaciones),
            'estado'                 => $estado
        ]);

        return $this->json($response, [
            'success' => true,
            'message' => 'Viaje actualizado correctamente',
            'data'    => $viaje
        ]);
    }

    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $viaje = Viaje::find($args['id']);

        if (!$viaje) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Viaje no encontrado'
            ], 404);
        }

        $data = (array) $request->getParsedBody();
        $estado = trim($data['estado'] ?? '');
        $novedad = trim($data['novedad'] ?? "Cambio de estado a {$estado}");

        if (!in_array($estado, self::ESTADOS_VALIDOS, true)) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Estado inválido. Use: programado, en_transito, retrasado, finalizado o cancelado'
            ], 400);
        }

        if ($viaje->estado === 'cancelado' && $estado === 'en_transito') {
            return $this->json($response, [
                'success' => false,
                'message' => 'No se puede iniciar un viaje que ha sido cancelado'
            ], 400);
        }

        if ($estado === 'finalizado' && !in_array($viaje->estado, ['en_transito', 'retrasado'], true)) {
            return $this->json($response, [
                'success' => false,
                'message' => 'No se puede finalizar un viaje que aún no ha sido iniciado'
            ], 400);
        }

        $viaje->estado = $estado;

        if ($estado === 'finalizado' && empty($viaje->fecha_llegada_real)) {
            $viaje->fecha_llegada_real = date('Y-m-d H:i:s');
        }

        $viaje->save();

        Capsule::table('seguimientos_viajes')->insert([
            'programacion_viaje_id' => $viaje->id,
            'fecha'                 => date('Y-m-d'),
            'hora'                  => date('H:i:s'),
            'estado'                => $estado,
            'novedad'               => $novedad,
            'created_at'            => date('Y-m-d H:i:s'),
            'updated_at'            => date('Y-m-d H:i:s')
        ]);

        return $this->json($response, [
            'success' => true,
            'message' => 'Estado del viaje actualizado',
            'data'    => $viaje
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