<?php

class CitaController
{
    public function __construct(private int $encargadoId) {}

    public function listar(string $rol): void
    {
        $modelo = new CitaModel();

        $citas = match ($rol) {
            'Cliente' => $modelo->listarPorCliente($this->encargadoId),
            'Encargado' => $modelo->listarPorEncargado($this->encargadoId),
            'Administrador' => $modelo->listarTodas(),
        };

        Response::json([
            'cantidad' => count($citas),
            'citas' => $citas,
        ]);
    }

    public function contextoReserva(): void
    {
        $modelo = new CitaModel();
        $contexto = $modelo->obtenerContextoEncargado($this->encargadoId);

        if ($contexto === null) {
            Response::json(['mensaje' => 'No se encontró un encargado con sucursal asignada.'], 404);
            return;
        }

        Response::json([
            'contexto' => $contexto,
            'clientes' => $modelo->listarClientesReserva(),
            'servicios' => $modelo->listarServiciosReserva(),
            'estado_inicial' => $modelo->obtenerEstadoInicialReserva(),
        ]);
    }

    public function contextoReservaCliente(): void
    {
        $modelo = new CitaModel();
        $sucursales = (new SucursalModel())->listar();

        Response::json([
            'sucursales' => array_map(
                static fn(array $sucursal): array => [
                    'id' => (int) $sucursal['id'],
                    'nombre' => $sucursal['nombre'],
                ],
                $sucursales
            ),
            'servicios' => $modelo->listarServiciosReserva(),
            'estado_inicial' => $modelo->obtenerEstadoInicialReserva(),
        ]);
    }

    private function validarRangoReserva(
        CitaModel $modelo,
        int $sucursalId,
        string $fecha,
        string $horaInicio,
        int $duracionMinutos,
        ?int $citaExcluidaId = null
    ): array {
        $zona = new DateTimeZone('America/Costa_Rica');
        $dia = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha, $zona);

        if ($dia === false || $dia->format('Y-m-d') !== $fecha) {
            throw new InvalidArgumentException('Selecciona una fecha válida.');
        }

        if ($dia < new DateTimeImmutable('today', $zona)) {
            throw new InvalidArgumentException('La fecha no puede ser anterior a hoy.');
        }

        if (!preg_match('/\A(?:[01]\d|2[0-3]):(?:00|30)\z/', $horaInicio)) {
            throw new InvalidArgumentException('Selecciona una hora en intervalos de 30 minutos.');
        }

        if ($duracionMinutos <= 0 || $duracionMinutos % 30 !== 0) {
            throw new InvalidArgumentException('La duración del servicio no es válida.');
        }

        [$hora, $minuto] = explode(':', $horaInicio);
        $inicio = $dia->setTime((int) $hora, (int) $minuto);
        $fin = $inicio->modify("+{$duracionMinutos} minutes");

        if ($fin->format('Y-m-d') !== $fecha) {
            throw new InvalidArgumentException('La reserva debe terminar el mismo día.');
        }

        $cabeEnHorario = false;

        foreach ($modelo->obtenerHorariosDelDia($sucursalId, $dia) as $horario) {
            if (
                $inicio->format('H:i:s') >= $horario['hora_inicio'] &&
                $fin->format('H:i:s') <= $horario['hora_fin']
            ) {
                $cabeEnHorario = true;
                break;
            }
        }

        if (!$cabeEnHorario) {
            throw new DomainException('La reserva completa debe caber en el horario de la sucursal.');
        }

        $inicioSql = $inicio->format('Y-m-d H:i:s');
        $finSql = $fin->format('Y-m-d H:i:s');

        if ($modelo->hayBloqueoEnRango($sucursalId, $inicioSql, $finSql)) {
            throw new DomainException('La reserva se cruza con un bloqueo de la sucursal.');
        }

        if ($modelo->hayCitaEnRango($sucursalId, $inicioSql, $finSql, $citaExcluidaId)) {
            throw new DomainException('El horario se cruza con otra reserva de la sucursal.');
        }

        return ['inicio' => $inicioSql, 'fin' => $finSql];
    }

    public function disponibilidad(string $rol = 'Encargado'): void
    {


        $fecha = $_GET['fecha'] ?? '';
        $horaInicio = $_GET['hora_inicio'] ?? '';
        $servicioId = filter_var(
            $_GET['servicio_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (
            !is_string($fecha) ||
            !preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $fecha) ||
            !is_string($horaInicio) ||
            $servicioId === false
        ) {
            Response::json(['mensaje' => 'Indica una fecha, una hora y un servicio válidos.'], 422);
            return;
        }

        $modelo = new CitaModel();

        if ($rol === 'Cliente') {
            $sucursalId = filter_var(
                $_GET['sucursal_id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($sucursalId === false) {
                Response::json(['mensaje' => 'Selecciona una sucursal válida.'], 422);
                return;
            }

            if ((new SucursalModel())->obtenerPorId($sucursalId) === null) {
                Response::json(['mensaje' => 'La sucursal seleccionada no existe.'], 404);
                return;
            }
        } else {
            $contexto = $modelo->obtenerContextoEncargado($this->encargadoId);

            if ($contexto === null) {
                Response::json(['mensaje' => 'El encargado no tiene una sucursal asignada.'], 404);
                return;
            }

            $sucursalId = (int) $contexto['sucursal_id'];
        }

        $duracion = $modelo->obtenerDuracionServicio($servicioId);

        if ($duracion === null) {
            Response::json(['mensaje' => 'El servicio seleccionado no existe.'], 404);
            return;
        }

        try {
            $rango = $this->validarRangoReserva(
                $modelo,
                $sucursalId,
                $fecha,
                $horaInicio,
                $duracion
            );

            Response::json(['disponible' => true, 'rango' => $rango]);
        } catch (InvalidArgumentException $error) {
            Response::json(['mensaje' => $error->getMessage()], 422);
        } catch (DomainException $error) {
            Response::json([
                'disponible' => false,
                'mensaje' => $error->getMessage(),
            ], 409);
        }
    }

    public function registrarReserva(string $rol = 'Encargado'): void
    {
        $datos = json_decode(file_get_contents('php://input'));

        if (!$datos instanceof stdClass) {
            Response::json(['mensaje' => 'Se esperaba un objeto JSON.'], 400);
            return;
        }

        $opcionesId = ['options' => ['min_range' => 1]];
        $esCliente = $rol === 'Cliente';
        $usuarioId = $this->encargadoId;

        $clienteId = $esCliente
            ? $usuarioId
            : filter_var(
                $datos->cliente_id ?? null,
                FILTER_VALIDATE_INT,
                $opcionesId
            );
        $servicioId = filter_var(
            $datos->servicio_id ?? null,
            FILTER_VALIDATE_INT,
            $opcionesId
        );
        $fecha = $datos->fecha ?? null;
        $horaInicio = $datos->hora_inicio ?? null;

        if (
            $clienteId === false ||
            $servicioId === false ||
            !is_string($fecha) ||
            !preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $fecha) ||
            !is_string($horaInicio)
        ) {
            Response::json(['mensaje' => 'Revisa el cliente, el servicio, la fecha y la hora.'], 422);
            return;
        }

        $respuestas = [];

        foreach (['descripcion_trabajo', 'material_pieza', 'uso_pieza'] as $campo) {
            $valor = $datos->{$campo} ?? null;

            if (!is_string($valor) || trim($valor) === '') {
                Response::json(['mensaje' => 'Completa las tres preguntas de la reserva.'], 422);
                return;
            }

            $respuestas[$campo] = trim($valor);
        }

        $modelo = new CitaModel();
        if ($esCliente) {
            $sucursalId = filter_var(
                $datos->sucursal_id ?? null,
                FILTER_VALIDATE_INT,
                $opcionesId
            );

            if ($sucursalId === false) {
                Response::json(['mensaje' => 'Selecciona una sucursal válida.'], 422);
                return;
            }

            if ((new SucursalModel())->obtenerPorId($sucursalId) === null) {
                Response::json(['mensaje' => 'La sucursal seleccionada no existe.'], 404);
                return;
            }
        } else {
            $contexto = $modelo->obtenerContextoEncargado($usuarioId);

            if ($contexto === null) {
                Response::json(['mensaje' => 'El encargado no tiene una sucursal asignada.'], 404);
                return;
            }

            $sucursalId = (int) $contexto['sucursal_id'];
        }

        $duracion = $modelo->obtenerDuracionServicio($servicioId);

        if (!$modelo->esCliente($clienteId) || $duracion === null) {
            Response::json(['mensaje' => 'El cliente o el servicio seleccionado no es válido.'], 422);
            return;
        }

        $estadoId = $modelo->obtenerIdEstadoCita('Pendiente');

        if ($estadoId === null) {
            Response::json(['mensaje' => 'No está configurado el estado inicial de la cita.'], 500);
            return;
        }

        try {
            $rango = $this->validarRangoReserva(
                $modelo,
                $sucursalId,
                $fecha,
                $horaInicio,
                $duracion
            );
        } catch (InvalidArgumentException $error) {
            Response::json(['mensaje' => $error->getMessage()], 422);
            return;
        } catch (DomainException $error) {
            Response::json(['mensaje' => $error->getMessage()], 409);
            return;
        }

        $registro = $modelo->insertarReservaConProforma(
            $clienteId,
            $sucursalId,
            $servicioId,
            $usuarioId,
            $estadoId,
            $rango,
            $respuestas
        );

        Response::json([
            'mensaje' => 'Reserva y proforma registradas.',
            'cita_id' => $registro['cita_id'],
            'proforma_id' => $registro['proforma_id'],
        ], 201);
    }

    public function confirmar(string $identificador): void
    {
        $citaId = filter_var(
            $identificador,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($citaId === false) {
            Response::json(['mensaje' => 'El ID de la reserva no es válido.'], 422);
            return;
        }

        $modelo = new CitaModel();
        $pendienteId = $modelo->obtenerIdEstadoCita('Pendiente');
        $confirmadaId = $modelo->obtenerIdEstadoCita('Confirmada');

        if ($pendienteId === null || $confirmadaId === null) {
            Response::json(['mensaje' => 'Los estados de la reserva no están configurados.'], 500);
            return;
        }

        $inicioMinimo = (new DateTimeImmutable('now', new DateTimeZone('America/Costa_Rica')))
            ->modify('+1 second')
            ->format('Y-m-d H:i:s');

        $actualizada = $modelo->cambiarEstado(
            $citaId,
            $pendienteId,
            $confirmadaId,
            'Cliente',
            $this->encargadoId,
            $inicioMinimo
        );

        if (!$actualizada) {
            Response::json([
                'mensaje' => 'No se pudo confirmar la reserva. Debe ser propia, estar pendiente y no haber comenzado.',
            ], 409);
            return;
        }

        Response::json([
            'mensaje' => 'Asistencia confirmada.',
            'estado' => 'Confirmada',
        ]);
    }

    public function cancelar(string $identificador, array $usuario): void
    {
        $citaId = filter_var(
            $identificador,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($citaId === false) {
            Response::json(['mensaje' => 'El ID de la reserva no es válido.'], 422);
            return;
        }

        $rol = $usuario['rol'];

        if ($rol === 'Cliente') {
            $alcanceId = (int) $usuario['id'];
            $plazo = '+24 hours';
        } elseif ($rol === 'Encargado' && !empty($usuario['sucursal_id'])) {
            $alcanceId = (int) $usuario['sucursal_id'];
            $plazo = '+10 minutes';
        } else {
            Response::json(['mensaje' => 'No tienes permiso para cancelar reservas.'], 403);
            return;
        }

        $inicioMinimo = (new DateTimeImmutable('now', new DateTimeZone('America/Costa_Rica')))
            ->modify($plazo)
            ->format('Y-m-d H:i:s');

        $modelo = new CitaModel();
        $canceladaId = $modelo->obtenerIdEstadoCita('Cancelada');

        if ($canceladaId === null) {
            Response::json(['mensaje' => 'El estado Cancelada no está configurado.'], 500);
            return;
        }

        foreach (['Pendiente', 'Confirmada', 'Reprogramada'] as $estado) {
            $estadoActualId = $modelo->obtenerIdEstadoCita($estado);

            if (
                $estadoActualId !== null
                && $modelo->cambiarEstado(
                    $citaId,
                    $estadoActualId,
                    $canceladaId,
                    $rol,
                    $alcanceId,
                    $inicioMinimo
                )
            ) {
                Response::json([
                    'mensaje' => 'Reserva cancelada.',
                    'estado' => 'Cancelada',
                ]);
                return;
            }
        }

        Response::json([
            'mensaje' => 'No se pudo cancelar la reserva. Revisa si tienes acceso, su estado y el plazo de cancelación.',
        ], 409);
    }

    public function completar(string $identificador, array $usuario): void
    {
        if ($usuario['rol'] !== 'Encargado' || empty($usuario['sucursal_id'])) {
            Response::json(['mensaje' => 'Solo el encargado de la sucursal puede completar reservas.'], 403);
            return;
        }

        $citaId = filter_var(
            $identificador,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($citaId === false) {
            Response::json(['mensaje' => 'El ID de la reserva no es válido.'], 422);
            return;
        }

        $ahora = (new DateTimeImmutable('now', new DateTimeZone('America/Costa_Rica')))
            ->format('Y-m-d H:i:s');

        $modelo = new CitaModel();
        $completadaId = $modelo->obtenerIdEstadoCita('Completada');

        if ($completadaId === null) {
            Response::json(['mensaje' => 'El estado Completada no está configurado.'], 500);
            return;
        }

        foreach (['Confirmada', 'Reprogramada'] as $estado) {
            $estadoActualId = $modelo->obtenerIdEstadoCita($estado);

            if (
                $estadoActualId !== null
                && $modelo->cambiarEstado(
                    $citaId,
                    $estadoActualId,
                    $completadaId,
                    'Encargado',
                    (int) $usuario['sucursal_id'],
                    null,
                    $ahora
                )
            ) {
                Response::json([
                    'mensaje' => 'Reserva completada.',
                    'estado' => 'Completada',
                ]);
                return;
            }
        }

        Response::json([
            'mensaje' => 'No se pudo completar la reserva. Revisa la sucursal, el estado y la hora de fin.',
        ], 409);
    }

    public function reprogramar(string $identificador, array $usuario): void
    {
        if ($usuario['rol'] !== 'Encargado' || empty($usuario['sucursal_id'])) {
            Response::json(['mensaje' => 'Solo un encargado con sucursal puede reprogramar reservas.'], 403);
            return;
        }

        $citaId = filter_var(
            $identificador,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $datos = json_decode(file_get_contents('php://input'));

        if (!$datos instanceof stdClass) {
            Response::json(['mensaje' => 'Se esperaba un objeto JSON.'], 400);
            return;
        }

        $fecha = $datos->fecha ?? null;
        $horaInicio = $datos->hora_inicio ?? null;

        if ($citaId === false || !is_string($fecha) || !is_string($horaInicio)) {
            Response::json(['mensaje' => 'Indica una cita, una fecha y una hora válidas.'], 422);
            return;
        }

        $modelo = new CitaModel();
        $sucursalId = (int) $usuario['sucursal_id'];
        $cita = $modelo->obtenerPorId($citaId, (int) $usuario['id']);

        if ($cita === null) {
            Response::json(['mensaje' => 'No se encontró la reserva en tu sucursal.'], 404);
            return;
        }

        if (!in_array($cita['estado'], ['Pendiente', 'Confirmada', 'Reprogramada'], true)) {
            Response::json(['mensaje' => 'El estado actual no permite reprogramar la reserva.'], 409);
            return;
        }

        $servicioActualId = (int) $cita['servicio_id'];
        $servicioNuevoId = $servicioActualId;

        if (property_exists($datos, 'servicio_id')) {
            $servicioNuevoId = filter_var(
                $datos->servicio_id,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($servicioNuevoId === false) {
                Response::json(['mensaje' => 'Selecciona un servicio válido.'], 422);
                return;
            }
        }

        $duracion = $modelo->obtenerDuracionServicio($servicioNuevoId);

        if ($duracion === null) {
            Response::json(['mensaje' => 'El servicio seleccionado no existe.'], 422);
            return;
        }
        $estadoActualId = $modelo->obtenerIdEstadoCita($cita['estado']);
        $reprogramadaId = $modelo->obtenerIdEstadoCita('Reprogramada');

        if ($duracion === null || $estadoActualId === null || $reprogramadaId === null) {
            Response::json(['mensaje' => 'No se pudo recuperar el servicio o los estados de la reserva.'], 500);
            return;
        }

        try {
            $rango = $this->validarRangoReserva(
                $modelo,
                $sucursalId,
                $fecha,
                $horaInicio,
                $duracion,
                $citaId
            );
        } catch (InvalidArgumentException $error) {
            Response::json(['mensaje' => $error->getMessage()], 422);
            return;
        } catch (DomainException $error) {
            Response::json(['mensaje' => $error->getMessage()], 409);
            return;
        }

        $ahora = (new DateTimeImmutable('now', new DateTimeZone('America/Costa_Rica')))
            ->format('Y-m-d H:i:s');

        if ($rango['inicio'] <= $ahora || $rango['inicio'] === $cita['inicio']) {
            if ($rango['inicio'] <= $ahora) {
                Response::json(['mensaje' => 'Selecciona una fecha y hora futuras.'], 422);
                return;
            }

            if ($rango['inicio'] === $cita['inicio'] && $servicioNuevoId === $servicioActualId) {
                Response::json(['mensaje' => 'Cambia la fecha, la hora o el servicio.'], 422);
                return;
            }
        }


        try {
            if ($servicioNuevoId !== $servicioActualId) {
                $modelo->reprogramarConServicio(
                    $cita,
                    $sucursalId,
                    $estadoActualId,
                    $reprogramadaId,
                    $servicioNuevoId,
                    $rango
                );
            } else {
                $actualizada = $modelo->reprogramarHorario(
                    $citaId,
                    $sucursalId,
                    $estadoActualId,
                    $reprogramadaId,
                    $cita['inicio'],
                    $cita['fin'],
                    $rango
                );

                if (!$actualizada) {
                    throw new DomainException('La reserva cambió mientras la editabas. Vuelve a abrir el detalle.');
                }
            }
        } catch (DomainException $error) {
            Response::json(['mensaje' => $error->getMessage()], 409);
            return;
        }

        Response::json([
            'mensaje' => 'Reserva reprogramada.',
            'estado' => 'Reprogramada',
        ]);
    }


    public function detalle(string $identificador, string $rol): void
    {
        $id = filter_var(
            $identificador,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        if ($id === false) {
            Response::json(
                [
                    'mensaje' => 'Debe indicar un identificador entero mayor que cero.',
                ],
                400
            );

            return;
        }

        $modelo = new CitaModel();

        $cita = match ($rol) {
            'Cliente' => $modelo->obtenerPorIdParaCliente($id, $this->encargadoId),
            'Encargado' => $modelo->obtenerPorId($id, $this->encargadoId),
            'Administrador' => $modelo->obtenerPorIdParaAdministrador($id),
        };

        if ($cita === null) {
            Response::json(
                ['mensaje' => 'Reserva no encontrada para la sucursal.'],
                404
            );

            return;
        }

        Response::json([
            'cita' => $cita,
        ]);
    }
}
