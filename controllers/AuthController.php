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


    public function registrar(string $rol = 'Cliente'): void
    {
        $entrada = json_decode(file_get_contents('php://input'));

        if (!$entrada instanceof stdClass) {
            Response::json(['mensaje' => 'Se esperaba un objeto JSON.'], 400);
            return;
        }

        $datos = [];
        foreach (['nombre', 'telefono', 'correo', 'direccion_exacta', 'fecha_nacimiento'] as $campo) {
            $valor = $entrada->{$campo} ?? null;

            if (!is_string($valor) || trim($valor) === '') {
                Response::json(['mensaje' => "Completa el campo: $campo."], 422);
                return;
            }

            $datos[$campo] = trim($valor);
        }

        $clave = $entrada->contrasena ?? null;
        $zona = new DateTimeZone('America/Costa_Rica');
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $datos['fecha_nacimiento'], $zona);

        if (
            mb_strlen($datos['nombre']) > 150 ||
            !preg_match('/^[0-9+() -]{8,25}$/', $datos['telefono']) ||
            !filter_var($datos['correo'], FILTER_VALIDATE_EMAIL) ||
            strlen($datos['correo']) > 254 ||
            !$fecha ||
            $fecha->format('Y-m-d') !== $datos['fecha_nacimiento'] ||
            $fecha > new DateTimeImmutable('today', $zona)
        ) {
            Response::json(['mensaje' => 'Revisa el nombre, teléfono, correo y fecha de nacimiento.'], 422);
            return;
        }

        if (!is_string($clave) || mb_strlen($clave) < 8 || strlen($clave) > 72) {
            Response::json(['mensaje' => 'La contraseña debe tener al menos 8 caracteres y no superar 72 bytes.'], 422);
            return;
        }

        $modelo = new UsuarioModel();

        if ($modelo->buscarParaLogin($datos['correo']) !== null) {
            Response::json(['mensaje' => 'Ya existe un usuario con ese correo.'], 409);
            return;
        }

        try {
            $modelo->registrarUsuario(
                $datos,
                password_hash($clave, PASSWORD_DEFAULT),
                $rol
            );
        } catch (mysqli_sql_exception $error) {
            if ((int) $error->getCode() !== 1062) {
                throw $error;
            }

            Response::json(['mensaje' => 'Ya existe un usuario con esos datos.'], 409);
            return;
        }

        Response::json(['mensaje' => 'Cuenta creada. Ya puedes iniciar sesión.'], 201);
    }

    
}
