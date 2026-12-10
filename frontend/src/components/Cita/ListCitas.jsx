import { useEffect, useState, useContext } from "react";
import { Link } from "react-router-dom";
import { SesionContext } from "../../context/SesionContext";
import {
  Alert,
  Box,
  Button,
  Chip,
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
import CitaService from "../../services/CitaService";

const formatoFechaHora = new Intl.DateTimeFormat("es-CR", {
  dateStyle: "short",
  timeStyle: "short",
});

function mostrarFechaHora(fecha) {
  const valor = new Date(fecha.replace(" ", "T"));

  return Number.isNaN(valor.getTime())
    ? "Fecha inválida"
    : formatoFechaHora.format(valor);
}

export function ListCitas() {
  const [fechaFiltro, setFechaFiltro] = useState("");
  const [citas, setCitas] = useState([]);
  const [error, setError] = useState("");
  const [loaded, setLoaded] = useState(false);
  const [clienteFiltro, setClienteFiltro] = useState("");
  const { usuarioSesion } = useContext(SesionContext);

  const puedeRegistrarReserva =
    usuarioSesion?.rol === "Cliente" ||
    (usuarioSesion?.rol === "Encargado" && Boolean(usuarioSesion.sucursal_id));

  useEffect(() => {
    const controlador = new AbortController();

    CitaService.getCitas(controlador.signal)
      .then((response) => {
        if (controlador.signal.aborted) return;

        setCitas(response.data.citas);
      })
      .catch((errorSolicitud) => {
        if (controlador.signal.aborted) return;

        setError(
          errorSolicitud.response?.data?.mensaje ??
            "No se pudo cargar el historial de citas.",
        );
      })
      .finally(() => {
        if (!controlador.signal.aborted) {
          setLoaded(true);
        }
      });

    return () => controlador.abort();
  }, []);

  if (!loaded) {
    return (
      <Typography role="status" sx={{ p: 3 }}>
        Cargando citas...
      </Typography>
    );
  }

  if (error) {
    return <Alert severity="error">{error}</Alert>;
  }

  const clientes = [...new Set(citas.map((cita) => cita.cliente))].sort(
    (a, b) => a.localeCompare(b, "es-CR"),
  );

  const citasFiltradas = citas.filter((cita) => {
    const coincideFecha =
      !fechaFiltro || cita.inicio.slice(0, 10) === fechaFiltro;
    const coincideCliente = !clienteFiltro || cita.cliente === clienteFiltro;

    return coincideFecha && coincideCliente;
  });

  return (
    <Box sx={{ py: 3 }}>
      <Typography variant="h4" component="h1" sx={{ mb: 3 }}>
        Historial de reservas
      </Typography>

      {puedeRegistrarReserva && (
        <Box sx={{ display: "flex", justifyContent: "flex-end", mb: 2 }}>
          <Button component={Link} to="/cita/crear" variant="contained">
            Registrar reserva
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

      {citasFiltradas.length === 0 ? (
        <Alert severity="info">
          No hay citas registradas para la sucursal.
        </Alert>
      ) : (
        <TableContainer component={Paper}>
          <Table aria-label="Historial de reservas">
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
                <TableCell>Fecha y hora</TableCell>
                <TableCell>Cliente</TableCell>
                <TableCell>Servicio</TableCell>
                <TableCell>Estado</TableCell>
                <TableCell align="right">Acciones</TableCell>
              </TableRow>
            </TableHead>

            <TableBody>
              {citasFiltradas.map((cita) => (
                <TableRow key={cita.id} hover>
                  <TableCell
                    component="th"
                    scope="row"
                    sx={{ whiteSpace: "nowrap" }}
                  >
                    {mostrarFechaHora(cita.inicio)}
                  </TableCell>

                  <TableCell>{cita.cliente}</TableCell>

                  <TableCell>{cita.servicio}</TableCell>

                  <TableCell>
                    <Chip
                      label={cita.estado}
                      size="small"
                      variant="outlined"
                      sx={{
                        borderColor: cita.estado_color,
                        borderWidth: 2,
                        color: "text.primary",
                        "&::before": {
                          content: '""',
                          width: 10,
                          height: 10,
                          borderRadius: "50%",
                          bgcolor: cita.estado_color,
                          ml: 1,
                          flexShrink: 0,
                        },
                      }}
                    />
                  </TableCell>
                  <TableCell align="right" sx={{ whiteSpace: "nowrap" }}>
                    <Button
                      component={Link}
                      to={`/cita/${cita.id}`}
                      variant="outlined"
                      size="small"
                      aria-label={`Ver detalle de la reserva de ${cita.cliente}`}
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
