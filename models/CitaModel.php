<?php

class CitaModel
{
    private MySqlConnect $enlace;

    public function __construct()
    {
        $this->enlace = new MySqlConnect();
    }

    public function listarPorEncargado(int $encargadoId): array
    {
        $sql = "
            SELECT
                c.id,
                c.inicio,
                c.fin,
                cliente.nombre AS cliente,
                servicio.nombre AS servicio,
                estado.nombre AS estado,
                estado.color AS estado_color

            FROM cita AS c

            INNER JOIN usuario AS cliente
                ON cliente.id = c.cliente_id

            INNER JOIN servicio
                ON servicio.id = c.servicio_id

            INNER JOIN estado_cita AS estado
                ON estado.id = c.estado_id

            INNER JOIN usuario AS encargado
                ON encargado.sucursal_id = c.sucursal_id

            INNER JOIN rol AS r
                ON r.id = encargado.rol_id

            WHERE encargado.id = ?
              AND r.nombre = 'Encargado'

            ORDER BY c.inicio DESC, c.id DESC
        ";

        return $this->enlace->executeSQL(
            $sql,
            [$encargadoId],
            'i'
        );
    }

    public function listarPorCliente(int $clienteId): array
    {
        $sql = "
            SELECT
                c.id,
                c.inicio,
                c.fin,
                cliente.nombre AS cliente,
                servicio.nombre AS servicio,
                estado.nombre AS estado,
                estado.color AS estado_color

            FROM cita AS c

            INNER JOIN usuario AS cliente
                ON cliente.id = c.cliente_id

            INNER JOIN servicio
                ON servicio.id = c.servicio_id

            INNER JOIN estado_cita AS estado
                ON estado.id = c.estado_id

            WHERE c.cliente_id = ?
            ORDER BY c.inicio DESC, c.id DESC
        ";

        return $this->enlace->executeSQL(
            $sql,
            [$clienteId],
            'i'
        );
    }

    public function listarTodas(): array
    {
        $sql = "
            SELECT
                c.id,
                c.inicio,
                c.fin,
                cliente.nombre AS cliente,
                servicio.nombre AS servicio,
                estado.nombre AS estado,
                estado.color AS estado_color

            FROM cita AS c

            INNER JOIN usuario AS cliente
                ON cliente.id = c.cliente_id

            INNER JOIN servicio
                ON servicio.id = c.servicio_id

            INNER JOIN estado_cita AS estado
                ON estado.id = c.estado_id

            ORDER BY c.inicio DESC, c.id DESC
        ";

        return $this->enlace->executeSQL($sql);
    }

    public function obtenerPorId(
        int $citaId,
        int $encargadoId
    ): ?array {
        $sql = "
        SELECT
            c.id,
            c.servicio_id,
            c.fecha_creacion,
            c.inicio,
            c.fin,

            cliente.identificacion AS cliente_identificacion,
            cliente.nombre AS cliente_nombre,

            sucursal.nombre AS sucursal_nombre,
            servicio.nombre AS servicio_nombre,

            estado.nombre AS estado,
            estado.color AS estado_color,

            c.descripcion_trabajo,
            c.material_pieza,
            c.uso_pieza

        FROM cita AS c

        INNER JOIN usuario AS cliente
            ON cliente.id = c.cliente_id

        INNER JOIN sucursal
            ON sucursal.id = c.sucursal_id

        INNER JOIN servicio
            ON servicio.id = c.servicio_id

        INNER JOIN estado_cita AS estado
            ON estado.id = c.estado_id

        INNER JOIN usuario AS encargado
            ON encargado.sucursal_id = c.sucursal_id

        INNER JOIN rol AS r
            ON r.id = encargado.rol_id

        WHERE c.id = ?
          AND encargado.id = ?
          AND r.nombre = 'Encargado'
    ";

        $filas = $this->enlace->executeSQL(
            $sql,
            [$citaId, $encargadoId],
            'ii'
        );

        return $filas[0] ?? null;
    }

    public function obtenerPorIdParaCliente(int $citaId, int $clienteId): ?array
    {
        $sql = "
        SELECT
            c.id,
            c.fecha_creacion,
            c.inicio,
            c.fin,

            cliente.identificacion AS cliente_identificacion,
            cliente.nombre AS cliente_nombre,

            sucursal.nombre AS sucursal_nombre,
            servicio.nombre AS servicio_nombre,

            estado.nombre AS estado,
            estado.color AS estado_color,

            c.descripcion_trabajo,
            c.material_pieza,
            c.uso_pieza

        FROM cita AS c

        INNER JOIN usuario AS cliente
            ON cliente.id = c.cliente_id

        INNER JOIN sucursal
            ON sucursal.id = c.sucursal_id

        INNER JOIN servicio
            ON servicio.id = c.servicio_id

        INNER JOIN estado_cita AS estado
            ON estado.id = c.estado_id

        INNER JOIN usuario AS encargado
            ON encargado.sucursal_id = c.sucursal_id

        INNER JOIN rol AS r
            ON r.id = encargado.rol_id

        WHERE c.id = ?
         AND c.cliente_id = ?
    ";

        $filas = $this->enlace->executeSQL(
            $sql,
            [$citaId, $clienteId],
            'ii'
        );

        return $filas[0] ?? null;
    }


    public function obtenerPorIdParaAdministrador(int $citaId): ?array
    {
        $sql = "
        SELECT
            c.id,
            c.fecha_creacion,
            c.inicio,
            c.fin,

            cliente.identificacion AS cliente_identificacion,
            cliente.nombre AS cliente_nombre,

            sucursal.nombre AS sucursal_nombre,
            servicio.nombre AS servicio_nombre,

            estado.nombre AS estado,
            estado.color AS estado_color,

            c.descripcion_trabajo,
            c.material_pieza,
            c.uso_pieza

        FROM cita AS c

        INNER JOIN usuario AS cliente
            ON cliente.id = c.cliente_id

        INNER JOIN sucursal
            ON sucursal.id = c.sucursal_id

        INNER JOIN servicio
            ON servicio.id = c.servicio_id

        INNER JOIN estado_cita AS estado
            ON estado.id = c.estado_id

        INNER JOIN usuario AS encargado
            ON encargado.sucursal_id = c.sucursal_id

        INNER JOIN rol AS r
            ON r.id = encargado.rol_id

        WHERE c.id = ?
    ";

        $filas = $this->enlace->executeSQL($sql, [$citaId], 'i');

        return $filas[0] ?? null;
    }


    public function obtenerContextoEncargado(int $encargadoId): ?array
    {
        $filas = $this->enlace->executeSQL(
            "SELECT u.id AS encargado_id, u.nombre AS encargado_nombre,
                s.id AS sucursal_id, s.nombre AS sucursal_nombre
         FROM usuario AS u
         INNER JOIN rol AS r ON r.id = u.rol_id
         INNER JOIN sucursal AS s ON s.id = u.sucursal_id
         WHERE u.id = ? AND r.nombre = 'Encargado'",
            [$encargadoId],
            'i'
        );

        return $filas[0] ?? null;
    }

    public function listarClientesReserva(): array
    {
        return $this->enlace->executeSQL(
            "SELECT u.id, u.nombre, u.correo
         FROM usuario AS u
         INNER JOIN rol AS r ON r.id = u.rol_id
         WHERE r.nombre = 'Cliente'
         ORDER BY u.nombre, u.id"
        );
    }

    public function listarServiciosReserva(): array
    {
        return $this->enlace->executeSQL(
            "SELECT id, nombre, duracion_minutos
         FROM servicio
         ORDER BY nombre, id"
        );
    }

    public function obtenerHorariosDelDia(
        int $sucursalId,
        DateTimeImmutable $fecha
    ): array {
        $dia = $fecha->format('Y-m-d');

        $excepciones = $this->enlace->executeSQL(
            'SELECT hora_inicio, hora_fin
         FROM horario_sucursal
         WHERE sucursal_id = ? AND fecha = ?
         ORDER BY hora_inicio',
            [$sucursalId, $dia],
            'is'
        );

        if ($excepciones !== []) {
            return $excepciones;
        }

        return $this->enlace->executeSQL(
            'SELECT hora_inicio, hora_fin
         FROM horario_sucursal
         WHERE sucursal_id = ? AND fecha IS NULL AND dia_semana = ?
         ORDER BY hora_inicio',
            [$sucursalId, (int) $fecha->format('N')],
            'ii'
        );
    }

    public function hayBloqueoEnRango(
        int $sucursalId,
        string $inicio,
        string $fin
    ): bool {
        $filas = $this->enlace->executeSQL(
            'SELECT id FROM bloqueo_agenda
         WHERE sucursal_id = ? AND inicio < ? AND fin > ?
         LIMIT 1',
            [$sucursalId, $fin, $inicio],
            'iss'
        );

        return $filas !== [];
    }

    public function hayCitaEnRango(
        int $sucursalId,
        string $inicio,
        string $fin,
        ?int $citaExcluidaId = null
    ): bool {
        $sql = "SELECT c.id
            FROM cita AS c
            INNER JOIN estado_cita AS e ON e.id = c.estado_id
            WHERE c.sucursal_id = ?
              AND c.inicio < ?
              AND c.fin > ?
              AND e.nombre IN ('Pendiente', 'Confirmada', 'Reprogramada')";

        $parametros = [$sucursalId, $fin, $inicio];
        $tipos = 'iss';

        if ($citaExcluidaId !== null) {
            $sql .= ' AND c.id <> ?';
            $parametros[] = $citaExcluidaId;
            $tipos .= 'i';
        }

        $sql .= ' LIMIT 1';

        return $this->enlace->executeSQL($sql, $parametros, $tipos) !== [];
    }

    public function obtenerDuracionServicio(int $servicioId): ?int
    {
        $filas = $this->enlace->executeSQL(
            'SELECT duracion_minutos FROM servicio WHERE id = ?',
            [$servicioId],
            'i'
        );

        return isset($filas[0])
            ? (int) $filas[0]['duracion_minutos']
            : null;
    }

    public function insertarReserva(
        int $clienteId,
        int $sucursalId,
        int $servicioId,
        int $encargadoId,
        int $estadoId,
        array $rango,
        array $respuestas
    ): int {
        $resultado = $this->enlace->executeWrite(
            'INSERT INTO cita (
            cliente_id, sucursal_id, servicio_id, creado_por_id, estado_id,
            inicio, fin, descripcion_trabajo, material_pieza, uso_pieza
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $clienteId,
                $sucursalId,
                $servicioId,
                $encargadoId,
                $estadoId,
                $rango['inicio'],
                $rango['fin'],
                $respuestas['descripcion_trabajo'],
                $respuestas['material_pieza'],
                $respuestas['uso_pieza'],
            ],
            'iiiiisssss'
        );

        return (int) $resultado['id_insertado'];
    }

    public function esCliente(int $clienteId): bool
    {
        $filas = $this->enlace->executeSQL(
            "SELECT u.id
         FROM usuario AS u
         INNER JOIN rol AS r ON r.id = u.rol_id
         WHERE u.id = ? AND r.nombre = 'Cliente'",
            [$clienteId],
            'i'
        );

        return $filas !== [];
    }

    public function obtenerIdEstadoCita(string $nombre): ?int
    {
        $filas = $this->enlace->executeSQL(
            'SELECT id FROM estado_cita WHERE nombre = ?',
            [$nombre],
            's'
        );

        return isset($filas[0]) ? (int) $filas[0]['id'] : null;
    }

    public function insertarReservaConProforma(
        int $clienteId,
        int $sucursalId,
        int $servicioId,
        int $encargadoId,
        int $estadoId,
        array $rango,
        array $respuestas
    ): array {
        return $this->enlace->enTransaccion(function () use (
            $clienteId,
            $sucursalId,
            $servicioId,
            $encargadoId,
            $estadoId,
            $rango,
            $respuestas
        ): array {
            $citaId = $this->insertarReserva(
                $clienteId,
                $sucursalId,
                $servicioId,
                $encargadoId,
                $estadoId,
                $rango,
                $respuestas
            );

            $encabezado = $this->enlace->executeWrite(
                "INSERT INTO factura (
                numero, cliente_id, sucursal_id, registrado_por_id,
                cita_id, estado_id
            )
            SELECT ?, ?, ?, ?, ?, id
            FROM estado_factura
            WHERE nombre = 'Proforma'",
                ["PF-CITA-$citaId", $clienteId, $sucursalId, $encargadoId, $citaId],
                'siiii'
            );

            if ($encabezado['filas_afectadas'] !== 1) {
                throw new RuntimeException('No se pudo crear el encabezado de la proforma.');
            }

            $proformaId = (int) $encabezado['id_insertado'];

            $linea = $this->enlace->executeWrite(
                'INSERT INTO factura_servicio (
                factura_id, servicio_id, descripcion, cantidad,
                precio_unitario, porcentaje_impuesto
            )
            SELECT ?, id, nombre, 1, precio, 4.00
            FROM servicio
            WHERE id = ?',
                [$proformaId, $servicioId],
                'ii'
            );

            if ($linea['filas_afectadas'] !== 1) {
                throw new RuntimeException('No se pudo crear la línea de servicio.');
            }

            $this->enlace->executeWrite(
                'UPDATE factura AS f
             INNER JOIN factura_servicio AS fs ON fs.factura_id = f.id
             SET f.subtotal = fs.subtotal,
                 f.impuesto = fs.impuesto,
                 f.total = fs.total
             WHERE f.id = ? AND fs.servicio_id = ?',
                [$proformaId, $servicioId],
                'ii'
            );

            return ['cita_id' => $citaId, 'proforma_id' => $proformaId];
        });
    }

    public function obtenerEstadoInicialReserva(): ?array
    {
        $filas = $this->enlace->executeSQL(
            "SELECT nombre, color FROM estado_cita WHERE nombre = 'Pendiente'"
        );

        return $filas[0] ?? null;
    }

    public function cambiarEstado(
        int $citaId,
        int $estadoActualId,
        int $estadoNuevoId,
        string $rol,
        int $alcanceId,
        ?string $inicioMinimo = null,
        ?string $finMaximo = null
    ): bool {
        $columnaAlcance = match ($rol) {
            'Cliente' => 'cliente_id',
            'Encargado' => 'sucursal_id',
            default => throw new InvalidArgumentException(
                'El rol no puede cambiar el estado de la cita.'
            ),
        };

        $sql = "UPDATE cita
            SET estado_id = ?
            WHERE id = ?
              AND estado_id = ?
              AND {$columnaAlcance} = ?";

        $parametros = [
            $estadoNuevoId,
            $citaId,
            $estadoActualId,
            $alcanceId,
        ];
        $tipos = 'iiii';

        if ($inicioMinimo !== null) {
            $sql .= ' AND inicio >= ?';
            $parametros[] = $inicioMinimo;
            $tipos .= 's';
        }

        if ($finMaximo !== null) {
            $sql .= ' AND fin <= ?';
            $parametros[] = $finMaximo;
            $tipos .= 's';
        }

        $resultado = $this->enlace->executeWrite($sql, $parametros, $tipos);

        return $resultado['filas_afectadas'] === 1;
    }

    public function reprogramarHorario(
        int $citaId,
        int $sucursalId,
        int $estadoActualId,
        int $estadoReprogramadaId,
        string $inicioAnterior,
        string $finAnterior,
        array $rango
    ): bool {
        $resultado = $this->enlace->executeWrite(
            'UPDATE cita
         SET inicio = ?, fin = ?, estado_id = ?
         WHERE id = ?
           AND sucursal_id = ?
           AND estado_id = ?
           AND inicio = ?
           AND fin = ?',
            [
                $rango['inicio'],
                $rango['fin'],
                $estadoReprogramadaId,
                $citaId,
                $sucursalId,
                $estadoActualId,
                $inicioAnterior,
                $finAnterior,
            ],
            'ssiiiiss'
        );

        return $resultado['filas_afectadas'] === 1;
    }

    public function reprogramarConServicio(
        array $cita,
        int $sucursalId,
        int $estadoActualId,
        int $reprogramadaId,
        int $servicioNuevoId,
        array $rango
    ): void {
        $this->enlace->enTransaccion(function () use (
            $cita,
            $sucursalId,
            $estadoActualId,
            $reprogramadaId,
            $servicioNuevoId,
            $rango
        ): void {
            $citaId = (int) $cita['id'];
            $servicioAnteriorId = (int) $cita['servicio_id'];

            $facturas = $this->enlace->executeSQL(
                "SELECT f.id, e.nombre AS estado
             FROM factura AS f
             INNER JOIN estado_factura AS e ON e.id = f.estado_id
             WHERE f.cita_id = ? AND f.sucursal_id = ?
             FOR UPDATE",
                [$citaId, $sucursalId],
                'ii'
            );

            $factura = $facturas[0] ?? null;

            if ($factura === null || $factura['estado'] !== 'Proforma') {
                throw new DomainException('Solo se puede cambiar el servicio si la cita tiene una proforma abierta.');
            }

            $facturaId = (int) $factura['id'];
            $duplicado = $this->enlace->executeSQL(
                'SELECT servicio_id FROM factura_servicio
             WHERE factura_id = ? AND servicio_id = ?',
                [$facturaId, $servicioNuevoId],
                'ii'
            );

            if ($duplicado !== []) {
                throw new DomainException('El nuevo servicio ya está incluido en otra línea de la proforma.');
            }

            $cambioCita = $this->enlace->executeWrite(
                'UPDATE cita
     SET servicio_id = ?, inicio = ?, fin = ?, estado_id = ?
     WHERE id = ? AND sucursal_id = ? AND servicio_id = ?
       AND estado_id = ? AND inicio = ? AND fin = ?',
                [
                    $servicioNuevoId,
                    $rango['inicio'],
                    $rango['fin'],
                    $reprogramadaId,
                    $citaId,
                    $sucursalId,
                    $servicioAnteriorId,
                    $estadoActualId,
                    $cita['inicio'],
                    $cita['fin'],
                ],
                'issiiiiiss'
            );

            if ($cambioCita['filas_afectadas'] !== 1) {
                throw new DomainException('La reserva cambió mientras la editabas. Vuelve a abrir el detalle.');
            }

            if ($cambioCita['filas_afectadas'] !== 1) {
                throw new DomainException('El servicio de la reserva cambió. Vuelve a abrir el detalle.');
            }

            $linea = $this->enlace->executeWrite(
                'UPDATE factura_servicio AS fs
             INNER JOIN servicio AS s ON s.id = ?
             SET fs.servicio_id = s.id,
                 fs.descripcion = s.nombre,
                 fs.precio_unitario = s.precio
             WHERE fs.factura_id = ? AND fs.servicio_id = ?',
                [$servicioNuevoId, $facturaId, $servicioAnteriorId],
                'iii'
            );

            if ($linea['filas_afectadas'] !== 1) {
                throw new DomainException('No se encontró la línea del servicio original en la proforma.');
            }

            $this->enlace->executeWrite(
                'UPDATE factura AS f
             CROSS JOIN (
                 SELECT SUM(subtotal) AS subtotal,
                        SUM(impuesto) AS impuesto,
                        SUM(total) AS total
                 FROM (
                     SELECT subtotal, impuesto, total
                     FROM factura_servicio WHERE factura_id = ?
                     UNION ALL
                     SELECT subtotal, impuesto, total
                     FROM factura_producto WHERE factura_id = ?
                 ) AS lineas
             ) AS importes
             SET f.subtotal = importes.subtotal,
                 f.impuesto = importes.impuesto,
                 f.total = importes.total
             WHERE f.id = ?',
                [$facturaId, $facturaId, $facturaId],
                'iii'
            );
        });
    }

    public function contarHoyPorSucursal(string $inicio, string $fin): array
    {
        return $this->enlace->executeSQL(
            'SELECT s.id, s.nombre, COUNT(c.id) AS cantidad
         FROM sucursal AS s
         LEFT JOIN cita AS c
           ON c.sucursal_id = s.id
          AND c.inicio >= ?
          AND c.inicio < ?
         GROUP BY s.id, s.nombre
         ORDER BY s.nombre, s.id',
            [$inicio, $fin],
            'ss'
        );
    }

    public function contarPorEstadoEnSucursal(int $sucursalId): array
    {
        return $this->enlace->executeSQL(
            'SELECT e.id, e.nombre, e.color, COUNT(c.id) AS cantidad
         FROM estado_cita AS e
         LEFT JOIN cita AS c
           ON c.estado_id = e.id
          AND c.sucursal_id = ?
         GROUP BY e.id, e.nombre, e.color
         ORDER BY e.id',
            [$sucursalId],
            'i'
        );
    }
}
