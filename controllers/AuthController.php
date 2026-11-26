<?php

class AuthController
{
    public function login(): void
    {
        $datos = json_decode(file_get_contents('php://input'));

        if (!$datos instanceof stdClass) {
            Response::json(['mensaje' => 'Se esperaba un objeto JSON.'], 400);
            return;
        }

        $correo = $datos->correo ?? null;
        $contrasena = $datos->contrasena ?? null;

        if (
            !is_string($correo) ||
            !filter_var(trim($correo), FILTER_VALIDATE_EMAIL) ||
            !is_string($contrasena) ||
            $contrasena === ''
        ) {
            Response::json(['mensaje' => 'Ingresa un correo y una contraseña válidos.'], 422);
            return;
        }

        $usuario = (new UsuarioModel())->buscarParaLogin(trim($correo));

        if ($usuario === null || !password_verify($contrasena, $usuario['contrasena_hash'])) {
            Response::json(['mensaje' => 'Correo o contraseña incorrectos.'], 401);
            return;
        }

        $this->iniciarSesion();
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = (int) $usuario['id'];
        session_write_close();

        Response::json([
            'usuario' => [
                'id' => (int) $usuario['id'],
                'nombre' => $usuario['nombre'],
                'rol' => $usuario['rol'],
                'sucursal_id' => $usuario['sucursal_id'] === null
                    ? null
                    : (int) $usuario['sucursal_id'],
            ],
        ]);
    }

    private function iniciarSesion(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start([
                'use_strict_mode' => 1,
                'use_only_cookies' => 1,
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            ]);
        }
    }

    public function sesion(): void
    {
        $usuario = $this->usuarioActual();
        if ($usuario === null) {
            Response::json(['mensaje' => 'No hay una sesión activa.'], 401);
            return;
        }

        Response::json(['usuario' => [
            'id' => (int) $usuario['id'],
            'nombre' => $usuario['nombre'],
            'rol' => $usuario['rol'],
            'sucursal_id' => $usuario['sucursal_id'] === null
                ? null
                : (int) $usuario['sucursal_id'],
        ]]);
    }

    public function logout(): void
    {
        $this->iniciarSesion();
        $_SESSION = [];

        $cookie = session_get_cookie_params();

        session_destroy();

        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'],
        ]);

        Response::json(['mensaje' => 'Sesión cerrada.']);
    }

    public function usuarioActual(): ?array
    {
        $this->iniciarSesion();
        $usuarioId = (int) ($_SESSION['usuario_id'] ?? 0);
        session_write_close();

        return $usuarioId > 0
            ? (new UsuarioModel())->buscarParaSesion($usuarioId)
            : null;
    }
}
