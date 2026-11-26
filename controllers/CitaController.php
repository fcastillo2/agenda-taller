<?php

class CitaController
{
    //Variable para simular el id del encargado de la sucursal, en un escenario real este valor vendría de la sesión del usuario logueado.
    //10 - Alajuela, 11 - San Jose, 12 - Heredia
    private int $encargadoId = 10;

    public function listar(): void
    {
        $modelo = new CitaModel();

        $citas = $modelo->listarPorEncargado(
            $this->encargadoId
        );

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

    private function validarRangoReserva(
        CitaModel $modelo,
        int $sucursalId,
        string $fecha,
        string $horaInicio,
        int $duracionMinutos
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

        return ['inicio' => $inicioSql, 'fin' => $finSql];
    }

    public function disponibilidad(): void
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
        $contexto = $modelo->obtenerContextoEncargado($this->encargadoId);

        if ($contexto === null) {
            Response::json(['mensaje' => 'El encargado no tiene una sucursal asignada.'], 404);
            return;
        }

        $duracion = $modelo->obtenerDuracionServicio($servicioId);

        if ($duracion === null) {
            Response::json(['mensaje' => 'El servicio seleccionado no existe.'], 404);
            return;
        }

        try {
            $rango = $this->validarRangoReserva(
                $modelo,
                (int) $contexto['sucursal_id'],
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

    public function registrarReserva(): void
    {
        $datos = json_decode(file_get_contents('php://input'));

        if (!$datos instanceof stdClass) {
            Response::json(['mensaje' => 'Se esperaba un objeto JSON.'], 400);
            return;
        }

        $opcionesId = ['options' => ['min_range' => 1]];
        $clienteId = filter_var(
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
        $contexto = $modelo->obtenerContextoEncargado($this->encargadoId);

        if ($contexto === null) {
            Response::json(['mensaje' => 'El encargado no tiene una sucursal asignada.'], 404);
            return;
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

        $sucursalId = (int) $contexto['sucursal_id'];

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
            $this->encargadoId,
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


    public function detalle(string $identificador): void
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

        $cita = $modelo->obtenerPorId(
            $id,
            $this->encargadoId
        );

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
