<?php

namespace App\Controllers;

use App\Models\Conductor;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ConductorController
{
    private const ESTADOS_VALIDOS = ['disponible', 'en_ruta', 'inactivo'];

    public function index(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $query = Conductor::query();

        if (!empty($params['documento'])) {
            $query->where('documento', 'LIKE', '%' . trim($params['documento']) . '%');
        }

        $licencia = $params['licencia'] ?? $params['numero_licencia'] ?? '';
        if (!empty($licencia)) {
            $query->where('numero_licencia', 'LIKE', '%' . trim($licencia) . '%');
        }

        if (!empty($params['estado'])) {
            $query->where('estado', trim($params['estado']));
        }

        $conductores = $query->orderBy('id', 'desc')->get();

        return $this->json($response, [
            'success' => true,
            'data'    => $conductores
        ]);
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $conductor = Conductor::find($args['id']);

        if (!$conductor) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Conductor no encontrado'
            ], 404);
        }

        return $this->json($response, [
            'success' => true,
            'data'    => $conductor
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        $campos = [
            'nombres', 'apellidos', 'documento', 'telefono',
            'correo', 'numero_licencia', 'categoria_licencia', 'fecha_vencimiento_licencia'
        ];

        foreach ($campos as $campo) {
            if (empty(trim((string) ($data[$campo] ?? '')))) {
                return $this->json($response, [
                    'success' => false,
                    'message' => "El campo {$campo} es obligatorio"
                ], 400);
            }
        }

        $documento = trim($data['documento']);
        $licencia  = trim($data['numero_licencia']);
        $correo    = trim($data['correo']);
        $vencimiento = trim($data['fecha_vencimiento_licencia']);
        $estado    = trim($data['estado'] ?? 'disponible');

        if (!in_array($estado, self::ESTADOS_VALIDOS, true)) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Estado inválido. Use: disponible, en_ruta o inactivo'
            ], 400);
        }

        if ($vencimiento < date('Y-m-d')) {
            return $this->json($response, [
                'success' => false,
                'message' => 'La licencia de conducción está vencida'
            ], 400);
        }

        if (Conductor::where('documento', $documento)->exists()) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Ya existe un conductor con ese documento'
            ], 409);
        }

        if (Conductor::where('numero_licencia', $licencia)->exists()) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Ya existe un conductor con ese número de licencia'
            ], 409);
        }

        if (Conductor::where('correo', $correo)->exists()) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Ya existe un conductor con ese correo electrónico'
            ], 409);
        }

        $conductor = Conductor::create([
            'nombres'                    => trim($data['nombres']),
            'apellidos'                  => trim($data['apellidos']),
            'documento'                  => $documento,
            'telefono'                   => trim($data['telefono']),
            'correo'                     => $correo,
            'numero_licencia'            => $licencia,
            'categoria_licencia'         => trim($data['categoria_licencia']),
            'fecha_vencimiento_licencia' => $vencimiento,
            'estado'                     => $estado
        ]);

        return $this->json($response, [
            'success' => true,
            'message' => 'Conductor registrado correctamente',
            'data'    => $conductor
        ], 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $conductor = Conductor::find($args['id']);

        if (!$conductor) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Conductor no encontrado'
            ], 404);
        }

        $data = (array) $request->getParsedBody();

        $documento   = trim($data['documento'] ?? $conductor->documento);
        $licencia    = trim($data['numero_licencia'] ?? $conductor->numero_licencia);
        $correo      = trim($data['correo'] ?? $conductor->correo);
        $vencimiento = trim($data['fecha_vencimiento_licencia'] ?? $conductor->fecha_vencimiento_licencia);
        $estado      = trim($data['estado'] ?? $conductor->estado);

        if (!in_array($estado, self::ESTADOS_VALIDOS, true)) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Estado inválido. Use: disponible, en_ruta o inactivo'
            ], 400);
        }

        if ($vencimiento < date('Y-m-d')) {
            return $this->json($response, [
                'success' => false,
                'message' => 'La fecha de vencimiento de la licencia no puede estar vencida'
            ], 400);
        }

        if (Conductor::where('documento', $documento)->where('id', '!=', $conductor->id)->exists()) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Otro conductor ya tiene registrado ese documento'
            ], 409);
        }

        if (Conductor::where('numero_licencia', $licencia)->where('id', '!=', $conductor->id)->exists()) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Otro conductor ya tiene registrada esa licencia'
            ], 409);
        }

        if (Conductor::where('correo', $correo)->where('id', '!=', $conductor->id)->exists()) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Otro conductor ya tiene registrado ese correo'
            ], 409);
        }

        $conductor->update([
            'nombres'                    => trim($data['nombres'] ?? $conductor->nombres),
            'apellidos'                  => trim($data['apellidos'] ?? $conductor->apellidos),
            'documento'                  => $documento,
            'telefono'                   => trim($data['telefono'] ?? $conductor->telefono),
            'correo'                     => $correo,
            'numero_licencia'            => $licencia,
            'categoria_licencia'         => trim($data['categoria_licencia'] ?? $conductor->categoria_licencia),
            'fecha_vencimiento_licencia' => $vencimiento,
            'estado'                     => $estado
        ]);

        return $this->json($response, [
            'success' => true,
            'message' => 'Conductor actualizado correctamente',
            'data'    => $conductor
        ]);
    }

    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $conductor = Conductor::find($args['id']);

        if (!$conductor) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Conductor no encontrado'
            ], 404);
        }

        $data = (array) $request->getParsedBody();
        $estado = trim($data['estado'] ?? '');

        if (!in_array($estado, self::ESTADOS_VALIDOS, true)) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Estado inválido. Use: disponible, en_ruta o inactivo'
            ], 400);
        }

        $conductor->estado = $estado;
        $conductor->save();

        return $this->json($response, [
            'success' => true,
            'message' => 'Estado del conductor actualizado',
            'data'    => $conductor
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