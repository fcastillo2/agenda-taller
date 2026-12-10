import {
  Box,
  Typography,
  Alert,
  Table,
  TableHead,
  TableBody,
  TableRow,
  TableCell,
  TextField,
  Button,
  MenuItem,
} from "@mui/material";
import { useParams, useNavigate, useSearchParams } from "react-router-dom";
import { useEffect, useState } from "react";
import FacturaService from "../../services/FacturaService";
import ProductoService from "../../services/ProductoService";
import ServicioService from "../../services/ServicioService";

export function FormFactura() {
  const { id } = useParams();
  const esFacturaDirecta = id === undefined;
  const [factura, setFactura] = useState(null);
  const [error, setError] = useState("");
  const [lineas, setLineas] = useState([]);
  const moneda = new Intl.NumberFormat("es-CR", {
    style: "currency",
    currency: "CRC",
  });
  const [catalogo, setCatalogo] = useState([]);
  const [seleccion, setSeleccion] = useState("");
  const [errorCatalogo, setErrorCatalogo] = useState("");
  const navegar = useNavigate();
  const [guardando, setGuardando] = useState(false);
  const [errorGuardado, setErrorGuardado] = useState("");
  const [datosRegistro, setDatosRegistro] = useState(null);
  const [clienteId, setClienteId] = useState("");
  const [errorCantidad, setErrorCantidad] = useState(null);
  const [metodoPago, setMetodoPago] = useState("");
  const [montoRecibido, setMontoRecibido] = useState("");

  const [parametros] = useSearchParams();
  const sucursalId = parametros.get("sucursal_id");

  useEffect(() => {
    if (!id) return;
    const controlador = new AbortController();
    const { signal } = controlador;

    FacturaService.getFacturaById(id, signal)
      .then(({ data }) => {
        if (signal.aborted) return;

        if (data.factura?.estado !== "Proforma") {
          setError("Solo se pueden facturar registros en estado Proforma.");
          return;
        }

        setFactura(data.factura);

        setLineas(
          data.factura.detalles.map((linea) => ({
            ...linea,
            cantidad: Number(linea.cantidad),
          })),
        );
      })
      .catch((fallo) => {
        if (signal.aborted) return;

        setError(
          fallo.response?.data?.mensaje ?? "No se pudo cargar la proforma.",
        );
      });

    return () => controlador.abort();
  }, [id]);

  useEffect(() => {
    const controlador = new AbortController();
    const { signal } = controlador;

    Promise.all([
      ProductoService.getProductos(signal),
      ServicioService.getServicios(signal),
    ])
      .then(([productos, servicios]) => {
        if (signal.aborted) return;

        setCatalogo([
          ...productos.data.productos.map((item) => ({
            ...item,
            tipo: "Producto",
          })),
          ...servicios.data.map((item) => ({
            ...item,
            tipo: "Servicio",
          })),
        ]);
      })
      .catch(() => {
        if (!signal.aborted) {
          setErrorCatalogo(
            "No se pudo cargar el catálogo de productos y servicios.",
          );
        }
      });

    return () => controlador.abort();
  }, []);

  function agregarLinea() {
    const item = catalogo.find(
      (opcion) => `${opcion.tipo}-${opcion.id}` === seleccion,
    );

    if (!item) return;

    const coincide = (linea) =>
      linea.tipo === item.tipo && String(linea.elemento_id) === String(item.id);

    setLineas((anteriores) => {
      if (anteriores.some(coincide)) {
        return anteriores.map((linea) =>
          coincide(linea)
            ? { ...linea, cantidad: Number(linea.cantidad) + 1 }
            : linea,
        );
      }

      return [
        ...anteriores,
        {
          tipo: item.tipo,
          elemento_id: item.id,
          descripcion: item.nombre,
          cantidad: 1,
          precio_unitario: item.precio,
          porcentaje_impuesto: item.tipo === "Servicio" ? 4 : 13,
        },
      ];
    });

    setSeleccion("");
  }

  useEffect(() => {
    const controlador = new AbortController();
    const { signal } = controlador;

    FacturaService.getContextoRegistro(controlador.signal, sucursalId)
      .then(({ data }) => {
        if (!signal.aborted) setDatosRegistro(data);
      })
      .catch((fallo) => {
        if (!signal.aborted) {
          setError(
            fallo.response?.data?.mensaje ??
              "No se pudieron cargar los datos de registro.",
          );
        }
      });

    if (!esFacturaDirecta) return;

    return () => controlador.abort();
  }, [esFacturaDirecta, sucursalId]);

  const clienteRegistro = datosRegistro?.clientes.find(
    (cliente) => String(cliente.id) === clienteId,
  );

  function cambiarCantidad(tipo, elementoId, valor) {
    const clave = `${tipo}-${elementoId}`;

    if (valor !== "" && !/^\d+$/.test(valor)) {
      setErrorCantidad(clave);
      return;
    }

    setErrorCantidad(null);

    const cantidad = valor === "" ? "" : Number(valor);
    const coincide = (linea) =>
      linea.tipo === tipo && linea.elemento_id === elementoId;

    setLineas((anteriores) =>
      cantidad === 0
        ? anteriores.filter((linea) => !coincide(linea))
        : anteriores.map((linea) =>
            coincide(linea) ? { ...linea, cantidad } : linea,
          ),
    );
  }

  function calcularImportes(linea) {
    const precioCentimos = Math.round(Number(linea.precio_unitario) * 100);
    const subtotal = precioCentimos * Number(linea.cantidad);
    const impuesto = Math.round(
      (subtotal * Number(linea.porcentaje_impuesto)) / 100,
    );

    return { subtotal, impuesto, total: subtotal + impuesto };
  }

  const totales = lineas.reduce(
    (acumulado, linea) => {
      const importes = calcularImportes(linea);

      return {
        subtotal: acumulado.subtotal + importes.subtotal,
        impuesto: acumulado.impuesto + importes.impuesto,
        total: acumulado.total + importes.total,
      };
    },
    { subtotal: 0, impuesto: 0, total: 0 },
  );

  const esEfectivo = metodoPago === "Efectivo";
  const recibidoCentimos = Math.round(Number(montoRecibido) * 100);

  const efectivoSuficiente =
    montoRecibido.trim() !== "" &&
    Number.isSafeInteger(recibidoCentimos) &&
    recibidoCentimos >= totales.total;

  const pagoValido =
    metodoPago === "Tarjeta" || (esEfectivo && efectivoSuficiente);

  async function completarFactura() {
    if (guardando || !pagoValido) return;

    setErrorGuardado("");

    if (esFacturaDirecta && !clienteId) {
      setErrorGuardado("Selecciona un cliente antes de guardar.");
      return;
    }

    if (
      lineas.length === 0 ||
      lineas.some(
        ({ cantidad }) => !Number.isInteger(cantidad) || cantidad <= 0,
      )
    ) {
      setErrorGuardado(
        "Agrega al menos una línea y revisa que todas las cantidades sean enteras y mayores que cero.",
      );
      return;
    }

    const detalle = lineas.map(({ tipo, elemento_id, cantidad }) => ({
      tipo,
      elemento_id,
      cantidad,
    }));

    setGuardando(true);

    try {
      const { data } = esFacturaDirecta
        ? await FacturaService.registrarFactura(clienteId, detalle, sucursalId)
        : await FacturaService.completarFactura(id, detalle);

      const facturaId = esFacturaDirecta ? data.factura_id : id;
      const consultaSucursal =
        esFacturaDirecta && sucursalId
          ? `?${new URLSearchParams({ sucursal_id: sucursalId })}`
          : "";

      navegar(`/factura/${facturaId}${consultaSucursal}`, {
        replace: true,
        state: {
          avisoGuardado: esFacturaDirecta
            ? "Factura registrada correctamente."
            : "Proforma facturada correctamente.",
        },
      });
    } catch (fallo) {
      setErrorGuardado(
        fallo.response?.data?.mensaje ?? "No se pudo completar la factura.",
      );
    } finally {
      setGuardando(false);
    }
  }

  const mostrarDetalle =
    !error && (esFacturaDirecta ? Boolean(datosRegistro) : Boolean(factura));

  return (
    <Box sx={{ p: 3 }}>
      <Typography variant="h4" component="h1">
        {esFacturaDirecta ? "Registrar factura" : "Facturar proforma"}
      </Typography>
      {error && <Alert severity="error">{error}</Alert>}

      <Typography>
        <strong>Fecha de facturación:</strong>{" "}
        {new Intl.DateTimeFormat("es-CR", {
          dateStyle: "long",
          timeZone: "America/Costa_Rica",
        }).format(new Date())}
      </Typography>

      {!esFacturaDirecta && !factura && !error && (
        <Typography role="status">Cargando proforma…</Typography>
      )}

      {esFacturaDirecta && !datosRegistro && !error && (
        <Typography role="status">Cargando datos de registro…</Typography>
      )}

      {esFacturaDirecta && datosRegistro && !error && (
        <Box sx={{ display: "grid", gap: 1, mt: 2 }}>
          <Typography>
            <strong>Encargado:</strong>{" "}
            {datosRegistro.contexto.encargado_nombre}
          </Typography>
          <Typography>
            <strong>Sucursal:</strong> {datosRegistro.contexto.sucursal_nombre}
          </Typography>

          <TextField
            select
            label="Cliente"
            value={clienteId}
            onChange={(evento) => setClienteId(evento.target.value)}
            helperText={
              clienteRegistro
                ? `Correo: ${clienteRegistro.correo}`
                : "Selecciona un cliente"
            }
          >
            {datosRegistro.clientes.map((cliente) => (
              <MenuItem key={cliente.id} value={String(cliente.id)}>
                {cliente.nombre}
              </MenuItem>
            ))}
          </TextField>
        </Box>
      )}

      {factura && !error && (
        <>
          <Typography>
            <strong>Número:</strong> {factura.numero}
          </Typography>
          <Typography>
            <strong>Cliente:</strong> {factura.cliente_nombre}
          </Typography>
          <Typography>
            <strong>Correo del cliente:</strong>{" "}
            {factura.cliente_correo || "No registrado"}
          </Typography>
          <Typography>
            <strong>Sucursal:</strong> {factura.sucursal_nombre}
          </Typography>
          <Typography>
            <strong>Encargado:</strong>{" "}
            {datosRegistro?.contexto?.encargado_nombre ??
              (datosRegistro ? "Nombre no disponible" : "Cargando encargado…")}
          </Typography>
        </>
      )}

      {mostrarDetalle && (
        <>
          {errorCatalogo && <Alert severity="warning">{errorCatalogo}</Alert>}

          <Box sx={{ display: "flex", gap: 2, flexWrap: "wrap", my: 2 }}>
            <TextField
              select
              label="Producto o servicio"
              size="small"
              value={seleccion}
              onChange={(evento) => setSeleccion(evento.target.value)}
              disabled={catalogo.length === 0}
              sx={{ minWidth: 240 }}
            >
              {catalogo.map((item) => (
                <MenuItem
                  key={`${item.tipo}-${item.id}`}
                  value={`${item.tipo}-${item.id}`}
                >
                  {item.tipo}: {item.nombre}
                </MenuItem>
              ))}
            </TextField>

            <Button
              type="button"
              variant="outlined"
              onClick={agregarLinea}
              disabled={!seleccion}
            >
              Agregar línea
            </Button>
          </Box>

          <Table size="small" aria-label="Líneas de la proforma">
            <TableHead>
              <TableRow>
                <TableCell>Tipo</TableCell>
                <TableCell>Descripción</TableCell>
                <TableCell align="right">Cantidad</TableCell>
                <TableCell align="right">Precio unitario</TableCell>
                <TableCell align="right">Subtotal</TableCell>
                <TableCell align="right">Impuesto</TableCell>
                <TableCell align="right">Total</TableCell>
                <TableCell align="right">Acciones</TableCell>
              </TableRow>
            </TableHead>

            <TableBody>
              {lineas.map((linea) => {
                const {
                  subtotal: subtotalCentimos,
                  impuesto: impuestoCentimos,
                  total: totalCentimos,
                } = calcularImportes(linea);

                return (
                  <TableRow key={`${linea.tipo}-${linea.elemento_id}`}>
                    <TableCell>{linea.tipo}</TableCell>
                    <TableCell>{linea.descripcion}</TableCell>
                    <TableCell align="right">
                      <TextField
                        size="small"
                        disabled={guardando}
                        value={linea.cantidad}
                        error={
                          errorCantidad ===
                            `${linea.tipo}-${linea.elemento_id}` ||
                          linea.cantidad === ""
                        }
                        helperText={
                          errorCantidad === `${linea.tipo}-${linea.elemento_id}`
                            ? "Usa solo números enteros."
                            : linea.cantidad === ""
                              ? "Ingresa una cantidad."
                              : undefined
                        }
                        onChange={(evento) =>
                          cambiarCantidad(
                            linea.tipo,
                            linea.elemento_id,
                            evento.target.value,
                          )
                        }
                        slotProps={{
                          htmlInput: {
                            inputMode: "numeric",
                            "aria-label": `Cantidad de ${linea.descripcion}`,
                          },
                        }}
                        sx={{ width: 90 }}
                      />
                    </TableCell>
                    <TableCell align="right">
                      {moneda.format(linea.precio_unitario)}
                    </TableCell>
                    <TableCell align="right">
                      {moneda.format(subtotalCentimos / 100)}
                    </TableCell>
                    <TableCell align="right">
                      {moneda.format(impuestoCentimos / 100)}
                    </TableCell>
                    <TableCell align="right">
                      {moneda.format(totalCentimos / 100)}
                    </TableCell>
                    <TableCell align="right">
                      <Button
                        type="button"
                        size="small"
                        color="error"
                        disabled={guardando}
                        aria-label={`Eliminar ${linea.descripcion}`}
                        onClick={() =>
                          cambiarCantidad(linea.tipo, linea.elemento_id, "0")
                        }
                      >
                        Eliminar
                      </Button>
                    </TableCell>
                  </TableRow>
                );
              })}
            </TableBody>
          </Table>
          <Box sx={{ mt: 2, textAlign: "right" }}>
            <Typography>
              Subtotal: {moneda.format(totales.subtotal / 100)}
            </Typography>
            <Typography>
              Impuesto: {moneda.format(totales.impuesto / 100)}
            </Typography>
            <Typography sx={{ fontWeight: "bold" }}>
              Total: {moneda.format(totales.total / 100)}
            </Typography>
          </Box>
          {errorGuardado && (
            <Alert severity="error" sx={{ mt: 2 }}>
              {errorGuardado}
            </Alert>
          )}

          <Box
            sx={{ display: "grid", gap: 2, maxWidth: 320, ml: "auto", mt: 2 }}
          >
            <TextField
              select
              label="Método de pago"
              value={metodoPago}
              onChange={(evento) => {
                setMetodoPago(evento.target.value);
                setMontoRecibido("");
              }}
              disabled={guardando}
            >
              <MenuItem value="Efectivo">Efectivo</MenuItem>
              <MenuItem value="Tarjeta">Tarjeta</MenuItem>
            </TextField>

            {esEfectivo && (
              <>
                <TextField
                  label="Monto recibido (₡)"
                  type="number"
                  value={montoRecibido}
                  onChange={(evento) => setMontoRecibido(evento.target.value)}
                  disabled={guardando}
                  error={montoRecibido !== "" && !efectivoSuficiente}
                  helperText={
                    montoRecibido !== "" && !efectivoSuficiente
                      ? "El monto recibido debe cubrir el total."
                      : undefined
                  }
                  slotProps={{ htmlInput: { min: 0, step: "0.01" } }}
                />

                {efectivoSuficiente && (
                  <Typography>
                    Vuelto:{" "}
                    {moneda.format((recibidoCentimos - totales.total) / 100)}
                  </Typography>
                )}
              </>
            )}
          </Box>

          <Box sx={{ display: "flex", justifyContent: "flex-end", mt: 2 }}>
            <Button
              type="button"
              variant="contained"
              onClick={completarFactura}
              disabled={guardando || !pagoValido}
            >
              {guardando
                ? "Guardando…"
                : esFacturaDirecta
                  ? "Guardar factura"
                  : "Completar factura"}
            </Button>
          </Box>
        </>
      )}
    </Box>
  );
}
