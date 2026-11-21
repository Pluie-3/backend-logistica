<?php

namespace App\Controllers;

use App\Models\Usuario;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AuthController
{
    public function login(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();
        $identificador = trim($data['usuario'] ?? $data['correo'] ?? '');
        $contrasena    = trim($data['contrasena'] ?? '');

        if ($identificador === '' || $contrasena === '') {
            return $this->json($response, [
                'success' => false,
                'message' => 'Debe ingresar usuario/correo y contraseña'
            ], 400);
        }

        $user = Usuario::where('usuario', $identificador)
            ->orWhere('correo', $identificador)
            ->first();

        if (!$user || ($user->contrasena !== $contrasena && !password_verify($contrasena, $user->contrasena))) {
            return $this->json($response, [
                'success' => false,
                'message' => 'Credenciales incorrectas'
            ], 401);
        }

        if ($user->estado !== 'activo') {
            return $this->json($response, [
                'success' => false,
                'message' => 'El usuario se encuentra inactivo'
            ], 403);
        }

        $token = bin2hex(random_bytes(32));
        $user->token = $token;
        $user->sesion_activa = true;
        $user->save();

        return $this->json($response, [
            'success' => true,
            'message' => 'Inicio de sesión exitoso',
            'token'   => $token,
            'usuario' => [
                'id'      => $user->id,
                'nombre'  => $user->nombre,
                'correo'  => $user->correo,
                'usuario' => $user->usuario,
                'rol'     => $user->rol
            ]
        ]);
    }

    public function logout(Request $request, Response $response): Response
    {
        $token = $this->extraerToken($request);

        if ($token === '') {
            return $this->json($response, [
                'success' => false,
                'message' => 'Token no proporcionado'
            ], 400);
        }

        $user = Usuario::where('token', $token)->first();

        if ($user) {
            $user->token = null;
            $user->sesion_activa = false;
            $user->save();
        }

        return $this->json($response, [
            'success' => true,
            'message' => 'Sesión cerrada correctamente'
        ]);
    }

    public function validar(Request $request, Response $response): Response
    {
        $token = $this->extraerToken($request);

        if ($token === '') {
            return $this->json($response, [
                'valid'   => false,
                'message' => 'Token requerido'
            ], 401);
        }

        $user = Usuario::where('token', $token)
            ->where('sesion_activa', true)
            ->where('estado', 'activo')
            ->first();

        if (!$user) {
            return $this->json($response, [
                'valid'   => false,
                'message' => 'Sesión inválida o expirada'
            ], 401);
        }

        return $this->json($response, [
            'valid'   => true,
            'usuario' => [
                'id'      => $user->id,
                'nombre'  => $user->nombre,
                'usuario' => $user->usuario,
                'rol'     => $user->rol
            ]
        ]);
    }

    private function extraerToken(Request $request): string
    {
        $header = $request->getHeaderLine('Authorization');
        if (str_starts_with($header, 'Bearer ')) {
            return trim(substr($header, 7));
        }
        $body = (array) $request->getParsedBody();
        return trim($body['token'] ?? '');
    }

    private function json(Response $response, array $payload, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json');
    }
}