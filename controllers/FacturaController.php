<?php

class FacturaController
{
    private int $encargadoId = 10;

    public function listar(): void
    {
        $modelo = new FacturaModel();

        $facturas = $modelo->listarPorEncargado(
            $this->encargadoId
        );

        Response::json([
            'cantidad' => count($facturas),
            'facturas' => $facturas,
        ]);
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

        $modelo = new FacturaModel();

        $factura = $modelo->obtenerPorId(
            $id,
            $this->encargadoId
        );

        if ($factura === null) {
            Response::json(
                ['mensaje' => 'Proforma no encontrada para la sucursal.'],
                404
            );

            return;
        }

        Response::json([
            'factura' => $factura,
        ]);
    }

    private function validarLineasFactura(mixed $lineas): array
    {
        if (!is_array($lineas) || $lineas === []) {
            throw new InvalidArgumentException('Agrega al menos una línea a la factura.');
        }

        $validadas = [];
        $vistos = [];
        $opciones = ['options' => ['min_range' => 1, 'max_range' => 2147483647]];

        foreach ($lineas as $linea) {
            if (!$linea instanceof stdClass) {
                throw new InvalidArgumentException('Cada línea debe ser un objeto.');
            }

            $tipo = $linea->tipo ?? null;
            $id = filter_var($linea->elemento_id ?? null, FILTER_VALIDATE_INT, $opciones);
            $cantidad = filter_var($linea->cantidad ?? null, FILTER_VALIDATE_INT, $opciones);

            if (
                !in_array($tipo, ['Producto', 'Servicio'], true) ||
                $id === false || $cantidad === false
            ) {
                throw new InvalidArgumentException(
                    'Cada línea debe tener un producto o servicio válido y una cantidad entera mayor que cero.'
                );
            }

            $clave = "$tipo-$id";

            if (isset($vistos[$clave])) {
                throw new InvalidArgumentException('No se permiten líneas duplicadas.');
            }

            $vistos[$clave] = true;
            $validadas[] = [
                'tipo' => $tipo,
                'elemento_id' => $id,
                'cantidad' => $cantidad,
            ];
        }

        return $validadas;
    }

    public function completar(string $id): void
    {
        $facturaId = filter_var(
            $id,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($facturaId === false) {
            Response::json(['mensaje' => 'El ID de la factura no es válido.'], 400);
            return;
        }

        $datos = json_decode(file_get_contents('php://input'));

        if (!$datos instanceof stdClass) {
            Response::json(['mensaje' => 'Se esperaba un objeto JSON.'], 400);
            return;
        }

        try {
            $lineas = $this->validarLineasFactura($datos->lineas ?? null);

            (new FacturaModel())->completarProforma(
                $facturaId,
                $this->encargadoId,
                $lineas
            );
        } catch (InvalidArgumentException $error) {
            Response::json(['mensaje' => $error->getMessage()], 422);
            return;
        } catch (OutOfBoundsException $error) {
            Response::json(['mensaje' => $error->getMessage()], 404);
            return;
        } catch (DomainException $error) {
            Response::json(['mensaje' => $error->getMessage()], 409);
            return;
        }

        Response::json([
            'mensaje' => 'Factura completada.',
            'factura_id' => $facturaId,
        ]);
    }

    public function contextoRegistro(): void
    {
        $modelo = new CitaModel();
        $contexto = $modelo->obtenerContextoEncargado($this->encargadoId);

        if ($contexto === null) {
            Response::json(['mensaje' => 'El encargado no tiene una sucursal asignada.'], 404);
            return;
        }

        Response::json([
            'contexto' => $contexto,
            'clientes' => $modelo->listarClientesReserva(),
        ]);
    }

    public function registrarFactura(): void
    {
        $datos = json_decode(file_get_contents('php://input'));

        if (!$datos instanceof stdClass) {
            Response::json(['mensaje' => 'Se esperaba un objeto JSON.'], 400);
            return;
        }

        $clienteId = filter_var(
            $datos->cliente_id ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $citas = new CitaModel();

        if ($clienteId === false || !$citas->esCliente($clienteId)) {
            Response::json(['mensaje' => 'Selecciona un cliente válido.'], 422);
            return;
        }

        $contexto = $citas->obtenerContextoEncargado($this->encargadoId);

        if ($contexto === null) {
            Response::json(['mensaje' => 'El encargado no tiene una sucursal asignada.'], 404);
            return;
        }

        try {
            $lineas = $this->validarLineasFactura($datos->lineas ?? null);
            $facturaId = (new FacturaModel())->crearFacturaDirecta(
                $clienteId,
                (int) $contexto['sucursal_id'],
                $this->encargadoId,
                $lineas
            );
        } catch (InvalidArgumentException $error) {
            Response::json(['mensaje' => $error->getMessage()], 422);
            return;
        } catch (DomainException $error) {
            Response::json(['mensaje' => $error->getMessage()], 409);
            return;
        }

        Response::json([
            'mensaje' => 'Factura registrada.',
            'factura_id' => $facturaId,
        ], 201);
    }
}
