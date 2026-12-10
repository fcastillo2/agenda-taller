import { useEffect, useState, useContext } from "react";
import { Link, useSearchParams } from "react-router-dom";
import {
  Alert,
  Box,
  Button,
  Paper,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TableRow,
  Typography,
  TextField,
  MenuItem,
} from "@mui/material";
import FacturaService from "../../services/FacturaService";
import { SesionContext } from "../../context/SesionContext";
import axios from "axios";

const formatoPrecio = new Intl.NumberFormat("es-CR", {
  style: "currency",
  currency: "CRC",
});

const formatoFecha = new Intl.DateTimeFormat("es-CR", {
  dateStyle: "short",
  timeStyle: "short",
});

function mostrarFecha(fecha) {
  const valor = new Date(fecha.replace(" ", "T"));

  return Number.isNaN(valor.getTime())
    ? "Fecha inválida"
    : formatoFecha.format(valor);
}

export function ListFacturas() {
  const [facturas, setFacturas] = useState([]);
  const [error, setError] = useState("");
  const [loaded, setLoaded] = useState(false);
  const [fechaFiltro, setFechaFiltro] = useState("");
  const [clienteFiltro, setClienteFiltro] = useState("");
  const { usuarioSesion, consultandoSesion } = useContext(SesionContext);
  const esAdministrador = usuarioSesion?.rol === "Administrador";
  const esCliente = usuarioSesion?.rol === "Cliente";
  const [parametros, setParametros] = useSearchParams();
  const sucursalId = parametros.get("sucursal_id") ?? "";

  const [sucursales, setSucursales] = useState([]);
  const [errorSucursales, setErrorSucursales] = useState("");

  const puedeGestionarFacturas =
    (esAdministrador && Boolean(sucursalId)) ||
    (usuarioSesion?.rol === "Encargado" && Boolean(usuarioSesion.sucursal_id));

  const consultaSucursal =
    esAdministrador && sucursalId
      ? `?${new URLSearchParams({ sucursal_id: sucursalId })}`
      : "";

  useEffect(() => {
    if (consultandoSesion) return;

    setError("");
    setFacturas([]);

    if (esAdministrador && !sucursalId) {
      setLoaded(true);
      return;
    }

    setLoaded(false);

    const controlador = new AbortController();

    FacturaService.getFacturas(
      controlador.signal,
      esAdministrador ? sucursalId : null,
    )
      .then((response) => {
        if (controlador.signal.aborted) return;

        setFacturas(response.data.facturas);
      })
      .catch((errorSolicitud) => {
        if (controlador.signal.aborted) return;

        setError(
          errorSolicitud.response?.data?.mensaje ??
            "No se pudo cargar el historial de facturación.",
        );
      })
      .finally(() => {
        if (!controlador.signal.aborted) {
          setLoaded(true);
        }
      });

    return () => controlador.abort();
  }, [consultandoSesion, esAdministrador, sucursalId]);

  useEffect(() => {
    if (consultandoSesion || !esAdministrador) return;

    const controlador = new AbortController();
    setErrorSucursales("");

    axios
      .get("/api/agenda/sucursales", { signal: controlador.signal })
      .then(({ data }) => {
        if (!controlador.signal.aborted) {
          setSucursales(data.sucursales);
        }
      })
      .catch(() => {
        if (!controlador.signal.aborted) {
          setErrorSucursales("No se pudieron cargar las sucursales.");
        }
      });

    return () => controlador.abort();
  }, [consultandoSesion, esAdministrador]);

  {
    errorSucursales && <Alert severity="error">{errorSucursales}</Alert>;
  }

  const clientes = [
    ...new Set(facturas.map((factura) => factura.cliente)),
  ].sort((a, b) => a.localeCompare(b, "es-CR"));

  const facturasFiltradas = facturas.filter((factura) => {
    const coincideFecha =
      !fechaFiltro || factura.fecha.slice(0, 10) === fechaFiltro;

    const coincideCliente = !clienteFiltro || factura.cliente === clienteFiltro;

    return coincideFecha && coincideCliente;
  });

  return (
    <Box sx={{ py: 3 }}>
      <Typography variant="h4" component="h1" sx={{ mb: 3 }}>
        {esCliente ? "Mis proformas y facturas" : "Historial de proformas"}
      </Typography>

      {esAdministrador && (
        <TextField
          select
          label="Sucursal"
          value={sucursalId}
          onChange={(evento) =>
            setParametros({ sucursal_id: evento.target.value })
          }
          sx={{ minWidth: 240, mb: 2 }}
        >
          {sucursales.map((sucursal) => (
            <MenuItem key={sucursal.id} value={String(sucursal.id)}>
              {sucursal.nombre}
            </MenuItem>
          ))}
        </TextField>
      )}

      {((esAdministrador && sucursalId) ||
        (usuarioSesion?.rol === "Encargado" && usuarioSesion.sucursal_id)) && (
        <Box sx={{ display: "flex", justifyContent: "flex-end", mb: 2 }}>
          <Button
            component={Link}
            to={`/factura/crear${consultaSucursal}`}
            variant="contained"
          >
            Registrar factura
          </Button>
        </Box>
      )}

      <TextField
        label="Filtrar por fecha"
        type="date"
        value={fechaFiltro}
        onChange={(evento) => setFechaFiltro(evento.target.value)}
        slotProps={{ inputLabel: { shrink: true } }}
        sx={{ mb: 2 }}
      />

      <TextField
        select
        label="Filtrar por cliente"
        value={clienteFiltro}
        onChange={(evento) => setClienteFiltro(evento.target.value)}
        slotProps={{ inputLabel: { shrink: true } }}
        sx={{ mb: 2, ml: { sm: 2 }, minWidth: 220 }}
      >
        <MenuItem value="">Todos los clientes</MenuItem>
        {clientes.map((cliente) => (
          <MenuItem key={cliente} value={cliente}>
            {cliente}
          </MenuItem>
        ))}
      </TextField>

      {consultandoSesion || !loaded ? (
        <Typography role="status">Cargando facturas...</Typography>
      ) : error ? (
        <Alert severity="error">{error}</Alert>
      ) : esAdministrador && !sucursalId ? (
        <Alert severity="info">
          Selecciona una sucursal para consultar sus facturas.
        </Alert>
      ) : facturasFiltradas.length === 0 ? (
        <Alert severity="info">
          No hay proformas registradas para la sucursal.
        </Alert>
      ) : (
        <TableContainer component={Paper}>
          <Table aria-label="Historial de facturación">
            <TableHead>
              <TableRow
                sx={{
                  bgcolor: "primary.main",
                  "& th": {
                    color: "primary.contrastText",
                    fontWeight: "bold",
                  },
                }}
              >
                <TableCell>Número</TableCell>
                <TableCell>Fecha</TableCell>
                <TableCell>Cliente</TableCell>
                <TableCell align="right">Total</TableCell>
                <TableCell>Estado</TableCell>
                <TableCell align="right">Acciones</TableCell>
              </TableRow>
            </TableHead>

            <TableBody>
              {facturasFiltradas.map((factura) => (
                <TableRow key={factura.id} hover>
                  <TableCell component="th" scope="row">
                    <Button
                      component={Link}
                      to={`/factura/${factura.id}`}
                      size="small"
                      aria-label={`Ver detalle de la factura ${factura.numero}`}
                    >
                      {factura.numero}
                    </Button>

                    {puedeGestionarFacturas &&
                      factura.estado === "Proforma" && (
                        <Button
                          component={Link}
                          to={`/factura/${factura.id}/facturar`}
                          variant="outlined"
                          size="small"
                          sx={{ ml: 1 }}
                        >
                          Facturar
                        </Button>
                      )}
                  </TableCell>

                  <TableCell sx={{ whiteSpace: "nowrap" }}>
                    {mostrarFecha(factura.fecha)}
                  </TableCell>

                  <TableCell>{factura.cliente}</TableCell>

                  <TableCell align="right" sx={{ whiteSpace: "nowrap" }}>
                    {formatoPrecio.format(Number(factura.total))}
                  </TableCell>
                  <TableCell>
                    {factura.estado === "Completada"
                      ? "Facturado"
                      : factura.estado}
                  </TableCell>
                  <TableCell align="right" sx={{ whiteSpace: "nowrap" }}>
                    <Button
                      component={Link}
                      to={`/factura/${factura.id}${consultaSucursal}`}
                      variant="outlined"
                      size="small"
                      aria-label={`Ver detalle de la proforma ${factura.numero}`}
                    >
                      Ver detalle
                    </Button>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </TableContainer>
      )}
    </Box>
  );
}
