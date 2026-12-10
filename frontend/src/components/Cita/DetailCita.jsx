import { useEffect, useState, useContext } from "react";
import { Link, useParams } from "react-router-dom";
import {
  Alert,
  Box,
  Button,
  Chip,
  Divider,
  Paper,
  Typography,
  Stack,
  TextField,
  MenuItem,
} from "@mui/material";
import CitaService from "../../services/CitaService";
import { SesionContext } from "../../context/SesionContext";

const formatoFechaHora = new Intl.DateTimeFormat("es-CR", {
  dateStyle: "short",
  timeStyle: "short",
});

const horasReprogramacion = Array.from({ length: 48 }, (_, indice) => {
  const hora = String(Math.floor(indice / 2)).padStart(2, "0");
  return `${hora}:${indice % 2 === 0 ? "00" : "30"}`;
});

function mostrarFechaHora(fecha) {
  if (!fecha) return "No registrada";

  const valor = new Date(fecha.replace(" ", "T"));

  return Number.isNaN(valor.getTime())
    ? "Fecha inválida"
    : formatoFechaHora.format(valor);
}

export function DetailCita() {
  const { id } = useParams();

  const [cita, setCita] = useState(null);
  const [error, setError] = useState("");
  const [loaded, setLoaded] = useState(false);
  const { usuarioSesion } = useContext(SesionContext);
  const [confirmando, setConfirmando] = useState(false);
  const [avisoConfirmacion, setAvisoConfirmacion] = useState(null);
  const [revision, setRevision] = useState(0);
  const [cancelando, setCancelando] = useState(false);
  const [completando, setCompletando] = useState(false);

  const [mostrarReprogramacion, setMostrarReprogramacion] = useState(false);
  const [nuevaFecha, setNuevaFecha] = useState("");
  const [nuevaHora, setNuevaHora] = useState("");
  const [reprogramando, setReprogramando] = useState(false);

  const [serviciosReprogramacion, setServiciosReprogramacion] = useState([]);
  const [nuevoServicioId, setNuevoServicioId] = useState("");
  const [cargandoServicios, setCargandoServicios] = useState(false);

  useEffect(() => {
    const controlador = new AbortController();

    setLoaded(false);
    setError("");
    setCita(null);

    CitaService.getCitaById(id, controlador.signal)
      .then((response) => {
        if (controlador.signal.aborted) return;

        setCita(response.data.cita);
      })
      .catch((errorSolicitud) => {
        if (controlador.signal.aborted) return;

        setError(
          errorSolicitud.response?.data?.mensaje ??
            "No se pudo cargar el detalle de la reserva.",
        );
      })
      .finally(() => {
        if (!controlador.signal.aborted) {
          setLoaded(true);
        }
      });

    return () => controlador.abort();
  }, [id, revision]);

  async function confirmarAsistencia() {
    if (confirmando || cita?.estado !== "Pendiente") return;

    setAvisoConfirmacion(null);
    setConfirmando(true);

    try {
      const { data } = await CitaService.confirmarCita(id);
      setAvisoConfirmacion({ tipo: "success", mensaje: data.mensaje });
      setRevision((anterior) => anterior + 1);
    } catch (fallo) {
      setAvisoConfirmacion({
        tipo: "error",
        mensaje:
          fallo.response?.data?.mensaje ??
          "No se pudo confirmar la asistencia.",
      });
    } finally {
      setConfirmando(false);
    }
  }

  const rol = usuarioSesion?.rol;
  const puedeCancelar =
    (rol === "Cliente" ||
      (rol === "Encargado" && Boolean(usuarioSesion?.sucursal_id))) &&
    ["Pendiente", "Confirmada", "Reprogramada"].includes(cita?.estado);

  const puedeCompletar =
    rol === "Encargado" &&
    Boolean(usuarioSesion?.sucursal_id) &&
    ["Confirmada", "Reprogramada"].includes(cita?.estado);

  const puedeReprogramar =
    rol === "Encargado" &&
    Boolean(usuarioSesion?.sucursal_id) &&
    ["Pendiente", "Confirmada", "Reprogramada"].includes(cita?.estado);

  const cambiandoEstado =
    confirmando || cancelando || completando || reprogramando;

  async function cancelarReserva() {
    if (!puedeCancelar || cambiandoEstado) return;

    if (!window.confirm("¿Deseas cancelar esta reserva?")) return;

    setAvisoConfirmacion(null);
    setCancelando(true);

    try {
      const { data } = await CitaService.cancelarCita(id);
      setAvisoConfirmacion({ tipo: "success", mensaje: data.mensaje });
      setRevision((anterior) => anterior + 1);
    } catch (fallo) {
      setAvisoConfirmacion({
        tipo: "error",
        mensaje:
          fallo.response?.data?.mensaje ?? "No se pudo cancelar la reserva.",
      });
    } finally {
      setCancelando(false);
    }
  }

  async function completarReserva() {
    if (!puedeCompletar || cambiandoEstado) return;

    if (!window.confirm("¿Deseas marcar esta reserva como completada?")) return;

    setAvisoConfirmacion(null);
    setCompletando(true);

    try {
      const { data } = await CitaService.completarCita(id);
      setAvisoConfirmacion({ tipo: "success", mensaje: data.mensaje });
      setRevision((anterior) => anterior + 1);
    } catch (fallo) {
      setAvisoConfirmacion({
        tipo: "error",
        mensaje:
          fallo.response?.data?.mensaje ?? "No se pudo completar la reserva.",
      });
    } finally {
      setCompletando(false);
    }
  }

  async function abrirReprogramacion() {
    if (!puedeReprogramar || cambiandoEstado || cargandoServicios) return;

    setAvisoConfirmacion(null);
    setCargandoServicios(true);

    try {
      const { data } = await CitaService.getContextoReserva();

      setServiciosReprogramacion(data.servicios ?? []);
      setNuevoServicioId(String(cita.servicio_id));
      setNuevaFecha(cita.inicio.slice(0, 10));
      setNuevaHora(cita.inicio.slice(11, 16));
      setMostrarReprogramacion(true);
    } catch (fallo) {
      setAvisoConfirmacion({
        tipo: "error",
        mensaje:
          fallo.response?.data?.mensaje ??
          "No se pudieron cargar los servicios.",
      });
    } finally {
      setCargandoServicios(false);
    }
  }

  async function guardarReprogramacion(evento) {
    evento.preventDefault();

    if (
      !puedeReprogramar ||
      cambiandoEstado ||
      !nuevaFecha ||
      !nuevaHora ||
      !nuevoServicioId
    ) {
      return;
    }

    setAvisoConfirmacion(null);
    setReprogramando(true);

    try {
      const { data } = await CitaService.reprogramarCita(id, {
        fecha: nuevaFecha,
        hora_inicio: nuevaHora,
        servicio_id: nuevoServicioId,
      });

      setMostrarReprogramacion(false);
      setAvisoConfirmacion({ tipo: "success", mensaje: data.mensaje });
      setRevision((anterior) => anterior + 1);
    } catch (fallo) {
      setAvisoConfirmacion({
        tipo: "error",
        mensaje:
          fallo.response?.data?.mensaje ?? "No se pudo reprogramar la reserva.",
      });
    } finally {
      setReprogramando(false);
    }
  }

  return (
    <Box sx={{ py: 3 }}>
      <Box sx={{ display: "flex", justifyContent: "flex-end", mb: 2 }}>
        <Button component={Link} to="/cita" variant="outlined">
          Volver al historial
        </Button>

        {usuarioSesion?.rol === "Cliente" && cita?.estado === "Pendiente" && (
          <Button
            type="button"
            variant="contained"
            onClick={confirmarAsistencia}
            disabled={cambiandoEstado}
            sx={{ ml: 1 }}
          >
            {confirmando ? "Confirmando…" : "Confirmar asistencia"}
          </Button>
        )}

        {puedeCancelar && (
          <Button
            type="button"
            color="error"
            variant="outlined"
            onClick={cancelarReserva}
            disabled={cambiandoEstado}
            sx={{ ml: 1 }}
          >
            {cancelando ? "Cancelando…" : "Cancelar reserva"}
          </Button>
        )}

        {puedeCompletar && (
          <Button
            type="button"
            variant="contained"
            onClick={completarReserva}
            disabled={cambiandoEstado}
            sx={{ ml: 1 }}
          >
            {completando ? "Completando…" : "Marcar como completada"}
          </Button>
        )}

        {puedeReprogramar && (
          <Button
            type="button"
            variant="outlined"
            onClick={abrirReprogramacion}
            disabled={cambiandoEstado || mostrarReprogramacion}
            sx={{ ml: 1 }}
          >
            Reprogramar reserva
          </Button>
        )}
      </Box>

      {avisoConfirmacion && (
        <Alert severity={avisoConfirmacion.tipo} sx={{ mb: 2 }}>
          {avisoConfirmacion.mensaje}
        </Alert>
      )}

      {mostrarReprogramacion && puedeReprogramar && (
        <Stack
          component="form"
          onSubmit={guardarReprogramacion}
          spacing={2}
          sx={{ mb: 2, width: "100%", maxWidth: 440, mx: "auto" }}
        >
          <TextField
            select
            label="Servicio"
            value={nuevoServicioId}
            onChange={(evento) => setNuevoServicioId(evento.target.value)}
            disabled={cambiandoEstado}
            required
          >
            {serviciosReprogramacion.map((servicio) => (
              <MenuItem key={servicio.id} value={String(servicio.id)}>
                {servicio.nombre} ({servicio.duracion_minutos} min)
              </MenuItem>
            ))}
          </TextField>

          <TextField
            type="date"
            label="Nueva fecha"
            value={nuevaFecha}
            onChange={(evento) => setNuevaFecha(evento.target.value)}
            slotProps={{ inputLabel: { shrink: true } }}
            disabled={cambiandoEstado}
            required
          />

          <TextField
            select
            label="Nueva hora"
            value={nuevaHora}
            onChange={(evento) => setNuevaHora(evento.target.value)}
            disabled={cambiandoEstado}
            required
          >
            {horasReprogramacion.map((hora) => (
              <MenuItem key={hora} value={hora}>
                {hora}
              </MenuItem>
            ))}
          </TextField>

          <Stack direction="row" spacing={1} justifyContent="flex-end">
            <Button
              type="button"
              disabled={cambiandoEstado}
              onClick={() => setMostrarReprogramacion(false)}
            >
              Cerrar
            </Button>
            <Button
              type="submit"
              variant="contained"
              disabled={cambiandoEstado || !nuevaFecha || !nuevaHora}
            >
              {reprogramando ? "Guardando…" : "Guardar nuevo horario"}
            </Button>
          </Stack>
        </Stack>
      )}

      {!loaded ? (
        <Typography role="status">Cargando reserva...</Typography>
      ) : error ? (
        <Alert severity="error">{error}</Alert>
      ) : cita ? (
        <Paper
          component="article"
          variant="outlined"
          sx={{
            maxWidth: 900,
            mx: "auto",
            p: { xs: 2, md: 4 },
          }}
        >
          <Box
            sx={{
              display: "flex",
              flexWrap: "wrap",
              alignItems: "center",
              justifyContent: "space-between",
              gap: 2,
              mb: 3,
            }}
          >
            <Typography variant="h4" component="h1">
              Detalle de la reserva
            </Typography>

            <Chip
              label={cita.estado}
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
          </Box>

          <Box
            sx={{
              display: "grid",
              gridTemplateColumns: {
                xs: "minmax(0, 1fr)",
                md: "repeat(2, minmax(0, 1fr))",
              },
              gap: 2,
              overflowWrap: "anywhere",
            }}
          >
            <Box>
              <Typography variant="subtitle1" component="h2">
                Fechas y horario
              </Typography>
              <Typography variant="body2">
                <strong>Fecha de creación:</strong>{" "}
                {mostrarFechaHora(cita.fecha_creacion)}
              </Typography>
              <Typography variant="body2">
                <strong>Inicio:</strong> {mostrarFechaHora(cita.inicio)}
              </Typography>
              <Typography variant="body2">
                <strong>Fin:</strong> {mostrarFechaHora(cita.fin)}
              </Typography>
            </Box>

            <Box>
              <Typography variant="subtitle1" component="h2">
                Datos de la reserva
              </Typography>
              <Typography variant="body2">
                <strong>Cliente:</strong> {cita.cliente_nombre}
              </Typography>
              <Typography variant="body2">
                <strong>Identificación:</strong>{" "}
                {cita.cliente_identificacion || "No registrada"}
              </Typography>
              <Typography variant="body2">
                <strong>Sucursal:</strong> {cita.sucursal_nombre}
              </Typography>
              <Typography variant="body2">
                <strong>Servicio:</strong> {cita.servicio_nombre}
              </Typography>
            </Box>
          </Box>

          <Divider sx={{ my: 2 }} />

          <Typography variant="h6" component="h2" sx={{ mb: 2 }}>
            Información del trabajo
          </Typography>

          <Box
            component="dl"
            sx={{
              m: 0,
              "& dt": {
                fontWeight: "bold",
                mb: 0.5,
              },
              "& dd": {
                m: 0,
                mb: 3,
                whiteSpace: "pre-wrap",
                overflowWrap: "anywhere",
              },
            }}
          >
            <Typography component="dt">
              ¿Qué trabajo necesita realizar?
            </Typography>

            <Typography component="dd">{cita.descripcion_trabajo}</Typography>

            <Typography component="dt">
              ¿De qué material es la pieza?
            </Typography>

            <Typography component="dd">{cita.material_pieza}</Typography>

            <Typography component="dt">¿Qué uso tiene la pieza?</Typography>

            <Typography component="dd">{cita.uso_pieza}</Typography>
          </Box>
        </Paper>
      ) : (
        <Alert severity="warning">
          No se recibió información de la reserva.
        </Alert>
      )}
    </Box>
  );
}
