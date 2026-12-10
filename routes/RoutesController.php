<?php

class RoutesController
{
    private function resolverSucursalGestion(array $usuario, mixed $sucursalSolicitada): int
    {
        if ($usuario['rol'] === 'Encargado') {
            $sucursalPropia = (int) ($usuario['sucursal_id'] ?? 0);

            if ($sucursalPropia <= 0) {
                throw new DomainException('No tienes una sucursal asignada.');
            }

            if (
                $sucursalSolicitada !== null &&
                (!is_scalar($sucursalSolicitada) ||
                    (string) $sucursalSolicitada !== (string) $sucursalPropia)
            ) {
                throw new DomainException('Solo puedes gestionar tu propia sucursal.');
            }

            return $sucursalPropia;
        }

        if ($usuario['rol'] !== 'Administrador') {
            throw new DomainException('Tu rol no permite gestionar sucursales.');
        }

        $sucursalId = filter_var(
            $sucursalSolicitada,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($sucursalId === false) {
            throw new InvalidArgumentException('Selecciona una sucursal válida.');
        }

        if ((new SucursalModel())->obtenerPorId($sucursalId) === null) {
            throw new OutOfBoundsException('La sucursal seleccionada no existe.');
        }

        return $sucursalId;
    }

    public function ejecutar(): void
    {
        $url = $_GET['url'] ?? '';

        if (!is_string($url)) {
            Response::json(
                ['mensaje' => 'Ruta inválida.'],
                400
            );

            return;
        }

        $ruta = trim($url, '/');

        $segmentos = $ruta === ''
            ? []
            : explode('/', $ruta);

        $recurso = $segmentos[0] ?? '';
        $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        if (
            in_array($recurso, ['producto', 'servicio'], true) &&
            in_array($metodo, ['POST', 'PUT', 'PATCH', 'DELETE'], true)
        ) {
            $usuario = (new AuthController())->usuarioActual();

            if ($usuario === null) {
                Response::json(['mensaje' => 'Inicia sesión para realizar esta acción.'], 401);
                return;
            }

            if ($usuario['rol'] !== 'Administrador') {
                Response::json(['mensaje' => 'Solo un administrador puede modificar el catálogo.'], 403);
                return;
            }
        }

        if ($segmentos === ['registro']) {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                header('Allow: POST');
                Response::json(['mensaje' => 'Método no permitido.'], 405);
                return;
            }

            (new AuthController())->registrar();
            return;
        }

        if ($segmentos === ['dashboard', 'ventas']) {
            if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                header('Allow: GET');
                Response::json(['mensaje' => 'Método no permitido.'], 405);
                return;
            }

            $usuario = (new AuthController())->usuarioActual();

            if ($usuario === null) {
                Response::json(['mensaje' => 'Inicia sesión para consultar el tablero.'], 401);
                return;
            }

            if ($usuario['rol'] !== 'Administrador') {
                Response::json(['mensaje' => 'Este tablero es exclusivo del administrador.'], 403);
                return;
            }

            Response::json((new FacturaModel())->resumenVentas());
            return;
        }

        if (
            ($segmentos[0] ?? null) === 'usuarios'
            && (
                $segmentos === ['usuarios', 'encargados']
                || (count($segmentos) === 3 && $segmentos[2] === 'rol')
            )
        ) {
            $esCrearEncargado = $segmentos === ['usuarios', 'encargados'];
            $metodo = $esCrearEncargado ? 'POST' : 'PATCH';

            if ($_SERVER['REQUEST_METHOD'] !== $metodo) {
                header('Allow: ' . $metodo);
                Response::json(['mensaje' => 'Método no permitido.'], 405);
                return;
            }

            $auth = new AuthController();
            $usuario = $auth->usuarioActual();

            if ($usuario === null) {
                Response::json(['mensaje' => 'Inicia sesión para continuar.'], 401);
                return;
            }

            if ($usuario['rol'] !== 'Administrador') {
                Response::json(['mensaje' => 'No tienes permiso para gestionar usuarios.'], 403);
                return;
            }

            if ($esCrearEncargado) {
                $auth->registrar('Encargado');
                return;
            }

            $usuarioId = filter_var(
                $segmentos[1],
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            $datos = json_decode(file_get_contents('php://input'));

            if (!$datos instanceof stdClass) {
                Response::json(['mensaje' => 'Se esperaba un objeto JSON.'], 400);
                return;
            }

            $rol = $datos->rol ?? null;

            if ($usuarioId === false || !in_array($rol, ['Cliente', 'Encargado'], true)) {
                Response::json(['mensaje' => 'Indica un usuario y un rol válidos.'], 422);
                return;
            }

            if (!(new UsuarioModel())->cambiarRolAdministrado($usuarioId, $rol)) {
                Response::json(['mensaje' => 'No se pudo cambiar el rol. Revisa el usuario y su rol actual.'], 409);
                return;
            }

            Response::json(['mensaje' => 'Rol actualizado.']);
            return;
        }


        $esDashboardCitas = $segmentos === ['dashboard', 'citas'];
        $esListadoUsuarios = $segmentos === ['usuarios'];

        if ($esDashboardCitas || $esListadoUsuarios) {
            if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                header('Allow: GET');
                Response::json(['mensaje' => 'Método no permitido.'], 405);
                return;
            }

            $usuario = (new AuthController())->usuarioActual();

            if ($usuario === null) {
                Response::json(['mensaje' => 'Inicia sesión para continuar.'], 401);
                return;
            }

            $rol = $usuario['rol'];

            if ($esListadoUsuarios) {
                if ($rol !== 'Administrador') {
                    Response::json(['mensaje' => 'No tienes permiso para consultar usuarios.'], 403);
                    return;
                }

                Response::json([
                    'usuarios' => (new UsuarioModel())->listarParaAdministracion(),
                ]);
                return;
            }

            if ($rol === 'Administrador') {
                $zona = new DateTimeZone('America/Costa_Rica');
                $hoy = new DateTimeImmutable('today', $zona);

                $filas = (new CitaModel())->contarHoyPorSucursal(
                    $hoy->format('Y-m-d H:i:s'),
                    $hoy->modify('+1 day')->format('Y-m-d H:i:s')
                );
            } elseif ($rol === 'Encargado' && !empty($usuario['sucursal_id'])) {
                $filas = (new CitaModel())->contarPorEstadoEnSucursal(
                    (int) $usuario['sucursal_id']
                );
            } else {
                Response::json(['mensaje' => 'No tienes permiso para consultar el tablero.'], 403);
                return;
            }

            $indicadores = array_map(static function (array $fila): array {
                $fila['cantidad'] = (int) $fila['cantidad'];
                return $fila;
            }, $filas);

            Response::json(['indicadores' => $indicadores]);
            return;
        }


        if (
            count($segmentos) === 1 &&
            $segmentos[0] === 'login' &&
            $_SERVER['REQUEST_METHOD'] === 'POST'
        ) {
            (new AuthController())->login();
            return;
        }


        if (
            count($segmentos) === 1 &&
            $segmentos[0] === 'sesion' &&
            $_SERVER['REQUEST_METHOD'] === 'GET'
        ) {
            (new AuthController())->sesion();
            return;
        }

        if (
            count($segmentos) === 1 &&
            $segmentos[0] === 'logout' &&
            $_SERVER['REQUEST_METHOD'] === 'POST'
        ) {
            (new AuthController())->logout();
            return;
        }

        if (($segmentos[0] ?? null) === 'agenda') {
            $cantidad = count($segmentos);

            $usuario = (new AuthController())->usuarioActual();

            if ($usuario === null) {
                Response::json(['mensaje' => 'Inicia sesión para acceder a la agenda.'], 401);
                return;
            }

            $rol = $usuario['rol'];

            if (!in_array($rol, ['Encargado', 'Administrador'], true)) {
                Response::json(['mensaje' => 'Tu rol no tiene acceso a la agenda.'], 403);
                return;
            }

            if ($cantidad === 2 && $segmentos[1] === 'sucursales') {
                if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                    header('Allow: GET');
                    Response::json(['mensaje' => 'Método no permitido.'], 405);
                    return;
                }

                $modelo = new SucursalModel();

                if ($rol === 'Administrador') {
                    $sedes = $modelo->listar();
                } else {
                    $sede = $modelo->obtenerPorId((int) ($usuario['sucursal_id'] ?? 0));
                    $sedes = $sede === null ? [] : [$sede];
                }

                Response::json([
                    'sucursales' => array_map(
                        static fn(array $sede): array => [
                            'id' => $sede['id'],
                            'nombre' => $sede['nombre'],
                        ],
                        $sedes
                    ),
                ]);
                return;
            }

            $sucursalSolicitada = filter_var(
                $segmentos[1] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($sucursalSolicitada === false) {
                Response::json(['mensaje' => 'Indica una sucursal válida.'], 400);
                return;
            }

            if (
                $rol === 'Encargado' &&
                $sucursalSolicitada !== (int) ($usuario['sucursal_id'] ?? 0)
            ) {
                Response::json([
                    'mensaje' => 'Solo puedes acceder a la agenda de tu sucursal.',
                ], 403);
                return;
            }



            if (
                $cantidad === 3 &&
                in_array($segmentos[2], ['horario', 'bloqueo'], true)
            ) {
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                    header('Allow: POST');
                    Response::json(['mensaje' => 'Método no permitido.'], 405);
                    return;
                }

                (new AgendaController())->crear(
                    $segmentos[1],
                    $segmentos[2],
                    (int) $usuario['id']
                );
                return;
            }

            $esListado = $cantidad === 2;
            $esDetalle = $cantidad === 4
                && in_array($segmentos[2], ['horario', 'bloqueo'], true);

            if (!$esListado && !$esDetalle) {
                Response::json(['mensaje' => 'Ruta de agenda no encontrada.'], 404);
                return;
            }

            if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                header('Allow: GET');
                Response::json(['mensaje' => 'Método no permitido.'], 405);
                return;
            }

            (new AgendaController())->consultar(
                $segmentos[1],
                $segmentos[2] ?? null,
                $segmentos[3] ?? null
            );
            return;
        }

        if (
            ($segmentos[0] ?? null) === 'servicio' &&
            count($segmentos) <= 2
        ) {
            $metodo = $_SERVER['REQUEST_METHOD'];
            $id = $segmentos[1] ?? null;
            $permitidos = $id === null
                ? ['GET', 'POST']
                : ['GET', 'PUT', 'POST'];

            if (!in_array($metodo, $permitidos, true)) {
                header('Allow: ' . implode(', ', $permitidos));
                Response::json(['mensaje' => 'Método no permitido.'], 405);
                return;
            }

            $controlador = new ServicioController();

            if ($metodo === 'POST' && $id === null) {
                $controlador->crear();
            } elseif ($metodo === 'PUT' || $metodo === 'POST') {
                $controlador->actualizar($id);
            } elseif ($id === null) {
                $controlador->listar();
            } else {
                $controlador->detalle($id);
            }

            return;
        }


        $esProducto =
            count($segmentos) >= 1 &&
            count($segmentos) <= 2 &&
            $segmentos[0] === 'producto';

        if (
            count($segmentos) === 3
            && $segmentos[0] === 'factura'
            && $segmentos[2] === 'correo'
        ) {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                header('Allow: POST');
                Response::json(['mensaje' => 'Método no permitido.'], 405);
                return;
            }

            $usuario = (new AuthController())->usuarioActual();

            if ($usuario === null) {
                Response::json(['mensaje' => 'Inicia sesión para enviar la factura.'], 401);
                return;
            }

            try {
                $sucursalId = $this->resolverSucursalGestion(
                    $usuario,
                    $_GET['sucursal_id'] ?? null
                );
            } catch (InvalidArgumentException $error) {
                Response::json(['mensaje' => $error->getMessage()], 422);
                return;
            } catch (DomainException $error) {
                Response::json(['mensaje' => $error->getMessage()], 403);
                return;
            }

            $id = filter_var(
                $segmentos[1],
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($id === false) {
                Response::json(['mensaje' => 'El ID de la factura no es válido.'], 422);
                return;
            }

            $factura = (new FacturaModel())->obtenerPorId($id, $sucursalId);

            if ($factura === null) {
                Response::json(['mensaje' => 'Factura no encontrada.'], 404);
                return;
            }

            if ($factura['estado'] !== 'Completada') {
                Response::json(['mensaje' => 'Solo se pueden enviar facturas completadas.'], 409);
                return;
            }

            if (!filter_var($factura['cliente_correo'] ?? null, FILTER_VALIDATE_EMAIL)) {
                Response::json(['mensaje' => 'El cliente no tiene un correo válido.'], 422);
                return;
            }

            try {
                FacturaCorreo::enviar($factura);
            } catch (Throwable $error) {
                error_log('Error enviando factura: ' . $error->getMessage());
                Response::json(['mensaje' => 'No se pudo enviar la factura.'], 502);
                return;
            }

            Response::json(['mensaje' => 'Factura enviada al correo del cliente.']);
            return;
        }

        $esFactura =
            count($segmentos) >= 1 &&
            count($segmentos) <= 2 &&
            $segmentos[0] === 'factura';

        if (
            count($segmentos) === 3
            && $segmentos[0] === 'cita'
            && $segmentos[2] === 'confirmar'
        ) {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                header('Allow: POST');
                Response::json(['mensaje' => 'Método no permitido.'], 405);
                return;
            }

            $usuario = (new AuthController())->usuarioActual();

            if ($usuario === null) {
                Response::json(['mensaje' => 'Inicia sesión para confirmar la reserva.'], 401);
                return;
            }

            if ($usuario['rol'] !== 'Cliente') {
                Response::json(['mensaje' => 'Solo el cliente puede confirmar su asistencia.'], 403);
                return;
            }

            (new CitaController((int) $usuario['id']))->confirmar($segmentos[1]);
            return;
        }

        if (
            count($segmentos) === 3
            && $segmentos[0] === 'cita'
            && $segmentos[2] === 'cancelar'
        ) {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                header('Allow: POST');
                Response::json(['mensaje' => 'Método no permitido.'], 405);
                return;
            }

            $usuario = (new AuthController())->usuarioActual();

            if ($usuario === null) {
                Response::json(['mensaje' => 'Inicia sesión para cancelar la reserva.'], 401);
                return;
            }

            (new CitaController((int) $usuario['id']))->cancelar(
                $segmentos[1],
                $usuario
            );
            return;
        }

        if (
            count($segmentos) === 3
            && $segmentos[0] === 'cita'
            && $segmentos[2] === 'completar'
        ) {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                header('Allow: POST');
                Response::json(['mensaje' => 'Método no permitido.'], 405);
                return;
            }

            $usuario = (new AuthController())->usuarioActual();

            if ($usuario === null) {
                Response::json(['mensaje' => 'Inicia sesión para completar la reserva.'], 401);
                return;
            }

            (new CitaController((int) $usuario['id']))->completar(
                $segmentos[1],
                $usuario
            );
            return;
        }

        if (
            count($segmentos) === 3
            && $segmentos[0] === 'cita'
            && $segmentos[2] === 'reprogramar'
        ) {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                header('Allow: POST');
                Response::json(['mensaje' => 'Método no permitido.'], 405);
                return;
            }

            $usuario = (new AuthController())->usuarioActual();

            if ($usuario === null) {
                Response::json(['mensaje' => 'Inicia sesión para reprogramar la reserva'], 401);
                return;
            }

            (new CitaController((int) $usuario['id']))->reprogramar(
                $segmentos[1],
                $usuario
            );
            return;
        }

        $esCita =
            count($segmentos) >= 1 &&
            count($segmentos) <= 2 &&
            $segmentos[0] === 'cita';

        $controladorCita = null;

        if ($esCita) {
            $usuario = (new AuthController())->usuarioActual();

            if ($usuario === null) {
                Response::json(['mensaje' => 'Inicia sesión para acceder a citas.'], 401);
                return;
            }

            $esListadoCita = count($segmentos) === 1;
            $esDetalleCita = count($segmentos) === 2
                && !in_array($segmentos[1], ['contexto', 'disponibilidad'], true);

            if (
                $_SERVER['REQUEST_METHOD'] === 'GET'
                && ($esListadoCita || $esDetalleCita)
            ) {
                $rol = $usuario['rol'];

                if (
                    !in_array($rol, ['Cliente', 'Encargado', 'Administrador'], true)
                    || ($rol === 'Encargado' && empty($usuario['sucursal_id']))
                ) {
                    Response::json(['mensaje' => 'No tienes permiso para consultar reservas.'], 403);
                    return;
                }

                $controladorConsulta = new CitaController((int) $usuario['id']);

                if ($esListadoCita) {
                    $controladorConsulta->listar($rol);
                } else {
                    $controladorConsulta->detalle($segmentos[1], $rol);
                }

                return;
            }

            if (
                $_SERVER['REQUEST_METHOD'] === 'GET'
                && ($segmentos[1] ?? null) === 'contexto'
                && $usuario['rol'] === 'Cliente'
            ) {
                $controladorCliente = new CitaController((int) $usuario['id']);
                $controladorCliente->contextoReservaCliente();
                return;
            }

            if (
                $_SERVER['REQUEST_METHOD'] === 'GET'
                && ($segmentos[1] ?? null) === 'disponibilidad'
                && $usuario['rol'] === 'Cliente'
            ) {
                (new CitaController((int) $usuario['id']))->disponibilidad('Cliente');
                return;
            }

            if (
                $_SERVER['REQUEST_METHOD'] === 'POST'
                && count($segmentos) === 1
                && $usuario['rol'] === 'Cliente'
            ) {
                (new CitaController((int) $usuario['id']))->registrarReserva('Cliente');
                return;
            }

            if ($usuario['rol'] !== 'Encargado' || empty($usuario['sucursal_id'])) {
                Response::json([
                    'mensaje' => 'Solo un encargado con sucursal asignada puede acceder a citas.',
                ], 403);
                return;
            }

            $controladorCita = new CitaController((int) $usuario['id']);
        }

        $esRegistroFactura =
            $esFactura &&
            count($segmentos) === 1 &&
            $_SERVER['REQUEST_METHOD'] === 'POST';

        $esConsultaFactura =
            $esFactura &&
            $_SERVER['REQUEST_METHOD'] === 'GET';

        if ($esRegistroFactura || $esConsultaFactura) {
            $usuario = (new AuthController())->usuarioActual();

            if ($usuario === null) {
                Response::json(['mensaje' => 'Inicia sesión para acceder a facturas.'], 401);
                return;
            }

            if ($usuario['rol'] === 'Cliente') {
                $esListado = $esConsultaFactura && count($segmentos) === 1;
                $esDetalle = $esConsultaFactura
                    && count($segmentos) === 2
                    && ctype_digit($segmentos[1])
                    && (int) $segmentos[1] > 0;

                if (!$esListado && !$esDetalle) {
                    Response::json(['mensaje' => 'Solo puedes consultar tus documentos.'], 403);
                    return;
                }

                $modelo = new FacturaModel();
                $clienteId = (int) $usuario['id'];

                if ($esListado) {
                    Response::json(['facturas' => $modelo->listarPorCliente($clienteId)]);
                    return;
                }

                $factura = $modelo->obtenerPorId((int) $segmentos[1], $clienteId, true);

                if ($factura === null) {
                    Response::json(['mensaje' => 'Documento no encontrado.'], 404);
                    return;
                }

                if (($_GET['formato'] ?? null) === 'pdf') {
                    FacturaPdf::descargar($factura);
                    return;
                }

                Response::json(['factura' => $factura]);
                return;
            }

            try {
                $sucursalId = $this->resolverSucursalGestion(
                    $usuario,
                    $_GET['sucursal_id'] ?? null
                );
            } catch (InvalidArgumentException $error) {
                Response::json(['mensaje' => $error->getMessage()], 400);
                return;
            } catch (DomainException $error) {
                Response::json(['mensaje' => $error->getMessage()], 403);
                return;
            } catch (OutOfBoundsException $error) {
                Response::json(['mensaje' => $error->getMessage()], 404);
                return;
            }

            $controlador = new FacturaController((int) $usuario['id']);

            if ($esRegistroFactura) {
                $controlador->registrarFactura($sucursalId);
                return;
            }

            if (($segmentos[1] ?? null) === 'contexto') {
                $controlador->contextoRegistro($usuario, $sucursalId);
                return;
            }

            if (count($segmentos) === 1) {
                $controlador->listar($sucursalId);
            } else {
                $controlador->detalle($segmentos[1], $sucursalId);
            }

            return;
        }

        $controladorFactura = null;

        if ($esFactura) {
            $usuario = (new AuthController())->usuarioActual();

            if ($usuario === null) {
                Response::json(['mensaje' => 'Inicia sesión para acceder a facturas.'], 401);
                return;
            }

            if ($usuario['rol'] !== 'Encargado' || empty($usuario['sucursal_id'])) {
                Response::json(['mensaje' => 'Solo un encargado con sucursal asignada puede acceder a facturas.'], 403);
                return;
            }

            $controladorFactura = new FacturaController((int) $usuario['id']);
        }


        if ($esProducto) {
            $metodo = $_SERVER['REQUEST_METHOD'];
            $id = $segmentos[1] ?? null;

            if ($metodo === 'POST' && $id === null) {
                (new ProductoController())->guardar();
                return;
            }

            if (
                in_array($metodo, ['PUT', 'POST'], true) &&
                $id !== null &&
                $id !== 'categorias'
            ) {
                (new ProductoController())->guardar($id);
                return;
            }
        }

        if (($segmentos[0] ?? null) === 'sucursal') {
            $usuario = (new AuthController())->usuarioActual();

            if ($usuario === null) {
                Response::json(['mensaje' => 'Inicia sesión para acceder a sucursales.'], 401);
                return;
            }

            if ($usuario['rol'] !== 'Administrador') {
                Response::json(['mensaje' => 'Solo un administrador puede acceder a sucursales.'], 403);
                return;
            }
        }

        if (
            ($segmentos[0] ?? null) === 'sucursal' &&
            ($segmentos[1] ?? null) === 'encargados-disponibles' &&
            count($segmentos) <= 3
        ) {
            if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                header('Allow: GET');
                Response::json(['mensaje' => 'Método no permitido.'], 405);
                return;
            }

            (new SucursalController())->encargadosDisponibles($segmentos[2] ?? null);
            return;
        }

        if (
            ($segmentos[0] ?? null) === 'sucursal' &&
            count($segmentos) <= 2
        ) {
            $metodo = $_SERVER['REQUEST_METHOD'];
            $id = $segmentos[1] ?? null;
            $permitidos = $id === null ? ['GET', 'POST'] : ['GET', 'PUT'];

            if (!in_array($metodo, $permitidos, true)) {
                header('Allow: ' . implode(', ', $permitidos));
                Response::json(['mensaje' => 'Método no permitido.'], 405);
                return;
            }

            $controlador = new SucursalController();

            if ($metodo === 'POST') {
                $controlador->guardar();
            } elseif ($metodo === 'PUT') {
                $controlador->guardar($id);
            } elseif ($id === null) {
                $controlador->listar();
            } else {
                $controlador->detalle($id);
            }

            return;
        }

        if (
            $controladorCita !== null &&
            count($segmentos) === 1 &&
            $_SERVER['REQUEST_METHOD'] === 'POST'
        ) {
            $controladorCita->registrarReserva();
            return;
        }

        if (!$esProducto && !$esFactura && !$esCita) {
            Response::json(
                ['mensaje' => 'Ruta no encontrada.'],
                404
            );

            return;
        }

        if (
            $esFactura &&
            count($segmentos) === 2 &&
            $_SERVER['REQUEST_METHOD'] === 'PUT'
        ) {
            $controladorFactura->completar($segmentos[1]);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            header('Allow: GET');

            Response::json(
                ['mensaje' => 'Método no permitido.'],
                405
            );

            return;
        }

        if ($esProducto) {
            $controlador = new ProductoController();

            if (($segmentos[1] ?? null) === 'categorias') {
                $controlador->categorias();
                return;
            }

            if (count($segmentos) === 1) {
                $controlador->listar();
            } else {
                $controlador->detalle($segmentos[1]);
            }

            return;
        }

        if ($esCita) {
            if ($controladorCita !== null) {
                $controlador = $controladorCita;
            }

            if (($segmentos[1] ?? null) === 'contexto') {
                $controlador->contextoReserva();
                return;
            }

            if (($segmentos[1] ?? null) === 'disponibilidad') {
                $controlador->disponibilidad();
                return;
            }
        }
    }
}
