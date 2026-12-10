<?php

class FacturaModel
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
            f.id,
            f.numero,
            f.fecha,
            cliente.nombre AS cliente,
            f.total,
            e.nombre AS estado
        FROM factura AS f
        INNER JOIN usuario AS cliente
            ON cliente.id = f.cliente_id
        INNER JOIN usuario AS encargado
            ON encargado.sucursal_id = f.sucursal_id
        INNER JOIN rol AS r
            ON r.id = encargado.rol_id
        INNER JOIN estado_factura AS e
            ON e.id = f.estado_id
        WHERE encargado.id = ?
          AND r.nombre = 'Encargado'
        ORDER BY f.fecha DESC, f.id DESC
    ";

        return $this->enlace->executeSQL(
            $sql,
            [$encargadoId],
            'i'
        );
    }

    public function listarPorSucursal(int $sucursalId): array
    {
        $sql = "
            SELECT
                f.id,
                f.numero,
                f.fecha,
                cliente.nombre AS cliente,
                f.total,
                e.nombre AS estado
            FROM factura AS f

            INNER JOIN usuario AS cliente
                ON cliente.id = f.cliente_id


            INNER JOIN estado_factura AS e
                ON e.id = f.estado_id

            WHERE f.sucursal_id = ?
            ORDER BY f.fecha DESC, f.id DESC
        ";

        return $this->enlace->executeSQL(
            $sql,
            [$sucursalId],
            'i'
        );
    }

    public function listarPorCliente(int $clienteId): array
    {
        $sql = "
            SELECT
                f.id,
                f.numero,
                f.fecha,
                cliente.nombre AS cliente,
                f.total,
                e.nombre AS estado
            FROM factura AS f

            INNER JOIN usuario AS cliente
                ON cliente.id = f.cliente_id


            INNER JOIN estado_factura AS e
                ON e.id = f.estado_id

            WHERE f.cliente_id = ?
            ORDER BY f.fecha DESC, f.id DESC
        ";

        return $this->enlace->executeSQL(
            $sql,
            [$clienteId],
            'i'
        );
    }


    public function obtenerPorId(
        int $facturaId,
        int $alcanceId,
        bool $porCliente = false
    ): ?array {
        $columnaAlcance = $porCliente ? 'f.cliente_id' : 'f.sucursal_id';
        $sql = "
        SELECT
            f.id,
            f.numero,
            f.fecha,
            f.fecha_completada,
            f.cita_id,
            e.nombre AS estado,

            cliente.identificacion AS cliente_identificacion,
            cliente.nombre AS cliente_nombre,
            cliente.correo AS cliente_correo,

            s.nombre AS sucursal_nombre,
            s.telefono AS sucursal_telefono,
            s.direccion_exacta AS sucursal_direccion,
            s.correo AS sucursal_correo,

            f.subtotal,
            f.impuesto,
            f.total

        FROM factura AS f

        INNER JOIN estado_factura AS e
            ON e.id = f.estado_id

        INNER JOIN usuario AS cliente
            ON cliente.id = f.cliente_id

        INNER JOIN sucursal AS s
            ON s.id = f.sucursal_id

        WHERE f.id = ?
            AND {$columnaAlcance} = ?
    ";

        $filas = $this->enlace->executeSQL(
            $sql,
            [$facturaId, $alcanceId],
            'ii'
        );

        $factura = $filas[0] ?? null;

        if ($factura === null) {
            return null;
        }

        // Recuperar las líneas de productos y servicios.
        $sqlDetalles = "
        SELECT
            'Producto' AS tipo,
            producto_id AS elemento_id,
            descripcion,
            cantidad,
            precio_unitario,
            porcentaje_impuesto,
            subtotal,
            impuesto,
            total
        FROM factura_producto
        WHERE factura_id = ?

        UNION ALL

        SELECT
            'Servicio' AS tipo,
            servicio_id AS elemento_id,
            descripcion,
            cantidad,
            precio_unitario,
            porcentaje_impuesto,
            subtotal,
            impuesto,
            total
        FROM factura_servicio
        WHERE factura_id = ?

        ORDER BY tipo, elemento_id
    ";

        $factura['detalles'] = $this->enlace->executeSQL(
            $sqlDetalles,
            [$facturaId, $facturaId],
            'ii'
        );

        return $factura;
    }




    public function completarProforma(
        int $facturaId,
        int $encargadoId,
        array $lineas
    ): void {
        $this->enlace->enTransaccion(function () use (
            $facturaId,
            $encargadoId,
            $lineas
        ): void {
            $filas = $this->enlace->executeSQL(
                "SELECT f.id, e.nombre AS estado
             FROM factura AS f
             INNER JOIN estado_factura AS e ON e.id = f.estado_id
             INNER JOIN usuario AS u ON u.sucursal_id = f.sucursal_id
             INNER JOIN rol AS r ON r.id = u.rol_id
             WHERE f.id = ? AND u.id = ? AND r.nombre = 'Encargado'
             FOR UPDATE",
                [$facturaId, $encargadoId],
                'ii'
            );

            if ($filas === []) {
                throw new OutOfBoundsException('No se encontró la proforma en tu sucursal.');
            }

            if ($filas[0]['estado'] !== 'Proforma') {
                throw new DomainException('Solo se puede completar una factura en estado Proforma.');
            }

            $this->guardarLineasYCompletar($facturaId, $lineas);
        });
    }

    private function guardarLineasYCompletar(int $facturaId, array $lineas): void
    {
        $configuraciones = [
            'Producto' => ['factura_producto', 'producto_id', 'producto', '13.00'],
            'Servicio' => ['factura_servicio', 'servicio_id', 'servicio', '4.00'],
        ];
        $anteriores = [];

        foreach ($configuraciones as $tipo => [$tabla, $columna]) {
            $detalles = $this->enlace->executeSQL(
                "SELECT $columna AS elemento_id, descripcion,
                        precio_unitario, porcentaje_impuesto
                 FROM $tabla WHERE factura_id = ?",
                [$facturaId],
                'i'
            );

            foreach ($detalles as $detalle) {
                $anteriores[$tipo][$detalle['elemento_id']] = $detalle;
            }

            $this->enlace->executeWrite(
                "DELETE FROM $tabla WHERE factura_id = ?",
                [$facturaId],
                'i'
            );
        }

        foreach ($lineas as $linea) {
            $tipo = $linea['tipo'];
            $id = $linea['elemento_id'];
            $cantidad = $linea['cantidad'];
            [$tabla, $columna, $catalogo, $tasa] = $configuraciones[$tipo];

            $detalle = $anteriores[$tipo][$id] ?? null;

            if ($detalle === null) {
                $detalle = $this->enlace->executeSQL(
                    "SELECT nombre AS descripcion, precio AS precio_unitario
                     FROM $catalogo WHERE id = ?",
                    [$id],
                    'i'
                )[0] ?? null;

                if ($detalle === null) {
                    throw new DomainException('Un producto o servicio ya no existe.');
                }
            }

            $this->enlace->executeWrite(
                "INSERT INTO $tabla (
                    factura_id, $columna, descripcion, cantidad,
                    precio_unitario, porcentaje_impuesto
                 ) VALUES (?, ?, ?, ?, ?, ?)",
                [
                    $facturaId,
                    $id,
                    $detalle['descripcion'],
                    $cantidad,
                    $detalle['precio_unitario'],
                    $detalle['porcentaje_impuesto'] ?? $tasa,
                ],
                'iisiss'
            );
        }

        $resultado = $this->enlace->executeWrite(
            "UPDATE factura AS f
             INNER JOIN estado_factura AS e ON e.nombre = 'Completada'
             CROSS JOIN (
                 SELECT SUM(subtotal) AS subtotal, SUM(impuesto) AS impuesto,
                        SUM(total) AS total
                 FROM (
                     SELECT subtotal, impuesto, total
                     FROM factura_producto WHERE factura_id = ?
                     UNION ALL
                     SELECT subtotal, impuesto, total
                     FROM factura_servicio WHERE factura_id = ?
                 ) AS detalles
             ) AS montos
             SET f.subtotal = montos.subtotal,
                 f.impuesto = montos.impuesto,
                 f.total = montos.total,
                 f.estado_id = e.id,
                 f.fecha_completada = CURRENT_TIMESTAMP
             WHERE f.id = ?",
            [$facturaId, $facturaId, $facturaId],
            'iii'
        );

        if ($resultado['filas_afectadas'] !== 1) {
            throw new RuntimeException('No se pudo completar la factura.');
        }
    }

    public function crearFacturaDirecta(
        int $clienteId,
        int $sucursalId,
        int $encargadoId,
        array $lineas
    ): int {
        return $this->enlace->enTransaccion(function () use (
            $clienteId,
            $sucursalId,
            $encargadoId,
            $lineas
        ): int {
            $numero = 'FAC-' . bin2hex(random_bytes(12));

            $resultado = $this->enlace->executeWrite(
                "INSERT INTO factura (
                numero, cliente_id, sucursal_id, registrado_por_id,
                cita_id, estado_id
            )
            SELECT ?, ?, ?, ?, NULL, id
            FROM estado_factura
            WHERE nombre = 'Proforma'",
                [$numero, $clienteId, $sucursalId, $encargadoId],
                'siii'
            );

            if ($resultado['filas_afectadas'] !== 1) {
                throw new RuntimeException('No se pudo crear la factura.');
            }

            $facturaId = (int) $resultado['id_insertado'];
            $this->guardarLineasYCompletar($facturaId, $lineas);

            return $facturaId;
        });
    }

    public function resumenVentas(): array
    {
        $productos = $this->enlace->executeSQL(
            "SELECT p.id, p.nombre, SUM(d.cantidad) AS unidades
         FROM factura_producto AS d
         INNER JOIN factura AS f ON f.id = d.factura_id
         INNER JOIN estado_factura AS e ON e.id = f.estado_id
         INNER JOIN producto AS p ON p.id = d.producto_id
         WHERE e.nombre = 'Completada'
         GROUP BY p.id, p.nombre
         ORDER BY unidades DESC, p.id ASC
         LIMIT 3"
        );

        $servicios = $this->enlace->executeSQL(
            "SELECT s.id, s.nombre, SUM(d.cantidad) AS unidades
         FROM factura_servicio AS d
         INNER JOIN factura AS f ON f.id = d.factura_id
         INNER JOIN estado_factura AS e ON e.id = f.estado_id
         INNER JOIN servicio AS s ON s.id = d.servicio_id
         WHERE e.nombre = 'Completada'
         GROUP BY s.id, s.nombre
         ORDER BY unidades DESC, s.id ASC
         LIMIT 3"
        );

        $formatear = static fn(array $fila): array => [
            'id' => (int) $fila['id'],
            'nombre' => $fila['nombre'],
            'unidades' => (int) $fila['unidades'],
        ];

        return [
            'productos' => array_map($formatear, $productos),
            'servicios' => array_map($formatear, $servicios),
        ];
    }
}
