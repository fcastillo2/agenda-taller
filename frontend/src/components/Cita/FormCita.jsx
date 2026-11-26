import {
  Box,
  Typography,
  Alert,
  Stack,
  TextField,
  MenuItem,
  Button,
  Chip,
} from "@mui/material";
import { useEffect, useState } from "react";
import CitaService from "../../services/CitaService";
import { Link } from "react-router-dom";

const horasDisponibles = Array.from({ length: 48 }, (_, indice) => {
  const hora = String(Math.floor(indice / 2)).padStart(2, "0");
  const minuto = indice % 2 === 0 ? "00" : "30";
  return `${hora}:${minuto}`;
});

export function FormCita() {
  const [contexto, setContexto] = useState(null);
  const [error, setError] = useState("");
  const [clientes, setClientes] = useState([]);
  const [servicios, setServicios] = useState([]);
  const [clienteId, setClienteId] = useState("");
  const [servicioId, setServicioId] = useState("");
  const [fecha, setFecha] = useState("");
  const [horaInicio, setHoraInicio] = useState("");
  const [verificando, setVerificando] = useState(false);
  const [resultado, setResultado] = useState(null);
  const [respuestas, setRespuestas] = useState({
    descripcion_trabajo: "",
    material_pieza: "",
    uso_pieza: "",
  });
  const [estadoInicial, setEstadoInicial] = useState(null);

  const [guardando, setGuardando] = useState(false);
  const [registro, setRegistro] = useState(null);

  useEffect(() => {
    const controlador = new AbortController();
    const { signal } = controlador;

    CitaService.getContextoReserva(signal)
      .then(({ data }) => {
        if (signal.aborted) return;

        setContexto(data.contexto);
        setClientes(data.clientes);
        setServicios(data.servicios);
        setEstadoInicial(data.estado_inicial);
      })
      .catch((fallo) => {
        if (signal.aborted) return;

        setError(
          fallo.response?.data?.mensaje ??
            "No se pudieron cargar los datos del encargado.",
        );
      });

    return () => controlador.abort();
  }, []);

  const cliente = clientes.find((item) => String(item.id) === clienteId);
  const servicio = servicios.find((item) => String(item.id) === servicioId);

  let horaFin = "";

  if (horaInicio && servicio) {
    const [horas, minutos] = horaInicio.split(":").map(Number);
    const totalMinutos =
      horas * 60 + minutos + Number(servicio.duracion_minutos);

    if (totalMinutos < 24 * 60) {
      const horasFin = String(Math.floor(totalMinutos / 60)).padStart(2, "0");
      const minutosFin = String(totalMinutos % 60).padStart(2, "0");
      horaFin = `${horasFin}:${minutosFin}`;
    }
  }

  async function verificarDisponibilidad() {
    setResultado(null);
    setVerificando(true);

    try {
      const { data } = await CitaService.consultarDisponibilidad(
        fecha,
        horaInicio,
        servicioId,
      );

      setResultado({
        tipo: "success",
        mensaje: `Horario disponible hasta las ${data.rango.fin.slice(11, 16)}.`,
      });
    } catch (fallo) {
      setResultado({
        tipo: "error",
        mensaje:
          fallo.response?.data?.mensaje ?? "No se pudo consultar la agenda.",
      });
    } finally {
      setVerificando(false);
    }
  }

  function cambiarRespuesta(evento) {
    const { name, value } = evento.target;
    setRespuestas((anteriores) => ({
      ...anteriores,
      [name]: value,
    }));
  }

  async function guardarReserva(evento) {
    evento.preventDefault();
    if (guardando || verificando || registro) return;

    if (
      !clienteId ||
      !servicioId ||
      !fecha ||
      !horaFin ||
      Object.values(respuestas).some((valor) => !valor.trim())
    ) {
      setResultado({
        tipo: "error",
        mensaje: "Completa los datos y las tres preguntas de la reserva.",
      });
      return;
    }

    setResultado(null);
    setGuardando(true);

    try {
      const { data } = await CitaService.registrarReserva({
        cliente_id: clienteId,
        servicio_id: servicioId,
        fecha,
        hora_inicio: horaInicio,
        ...respuestas,
      });

      setRegistro(data);
    } catch (fallo) {
      setResultado({
        tipo: "error",
        mensaje:
          fallo.response?.data?.mensaje ?? "No se pudo guardar la reserva.",
      });
    } finally {
      setGuardando(false);
    }
  }

  return (
    <Box sx={{ p: 3 }}>
      <Typography variant="h4" component="h1">
        Registrar reserva
      </Typography>

      {error && <Alert severity="error">{error}</Alert>}

      {!contexto && !error && (
        <Typography role="status">Cargando datos del encargado…</Typography>
      )}

      {contexto && (
        <Stack
          component="form"
          onSubmit={guardarReserva}
          spacing={0.5}
          sx={{ mt: 2 }}
        >
          <Typography>
            <strong>Encargado:</strong> {contexto.encargado_nombre}
          </Typography>
          <Typography>
            <strong>Sucursal:</strong> {contexto.sucursal_nombre}
          </Typography>
          {estadoInicial && (
            <Typography component="div">
              <strong>Estado inicial:</strong>{" "}
              <Chip
                label={estadoInicial.nombre}
                size="small"
                sx={{ bgcolor: estadoInicial.color, color: "#1F2937" }}
              />
            </Typography>
          )}

          <TextField
            select
            label="Cliente"
            value={clienteId}
            onChange={(evento) => setClienteId(evento.target.value)}
            helperText={
              cliente ? `Correo: ${cliente.correo}` : "Selecciona un cliente"
            }
          >
            {clientes.map((item) => (
              <MenuItem key={item.id} value={String(item.id)}>
                {item.nombre}
              </MenuItem>
            ))}
          </TextField>

          <TextField
            select
            label="Servicio"
            value={servicioId}
            disabled={verificando}
            onChange={(evento) => {
              setServicioId(evento.target.value);
              setResultado(null);
            }}
            helperText={
              servicio
                ? `Duración: ${servicio.duracion_minutos} minutos`
                : "Selecciona un servicio"
            }
          >
            {servicios.map((item) => (
              <MenuItem key={item.id} value={String(item.id)}>
                {item.nombre}
              </MenuItem>
            ))}
          </TextField>

          <TextField
            label="Fecha"
            type="date"
            value={fecha}
            disabled={verificando}
            onChange={(evento) => {
              setFecha(evento.target.value);
              setResultado(null);
            }}
            slotProps={{ inputLabel: { shrink: true } }}
          />

          <TextField
            select
            label="Hora de inicio"
            value={horaInicio}
            disabled={verificando}
            onChange={(evento) => {
              setHoraInicio(evento.target.value);
              setResultado(null);
            }}
          >
            {horasDisponibles.map((hora) => (
              <MenuItem key={hora} value={hora}>
                {hora}
              </MenuItem>
            ))}
          </TextField>

          {horaFin && <Typography>Hora de fin: {horaFin}</Typography>}

          {horaInicio && servicio && !horaFin && (
            <Alert severity="warning">
              La reserva debe terminar el mismo día.
            </Alert>
          )}

          <Button
            type="button"
            variant="outlined"
            onClick={verificarDisponibilidad}
            disabled={!fecha || !horaFin || verificando}
          >
            {verificando ? "Verificando…" : "Verificar disponibilidad"}
          </Button>

          {resultado && (
            <Alert severity={resultado.tipo}>{resultado.mensaje}</Alert>
          )}

          {[
            ["descripcion_trabajo", "¿Qué trabajo necesita realizar?"],
            ["material_pieza", "¿De qué material es la pieza?"],
            ["uso_pieza", "¿Para qué se utiliza la pieza?"],
          ].map(([campo, pregunta]) => (
            <TextField
              key={campo}
              name={campo}
              label={pregunta}
              value={respuestas[campo]}
              onChange={cambiarRespuesta}
              multiline
              minRows={2}
              required
            />
          ))}

          <Button
            type="submit"
            variant="contained"
            disabled={guardando || verificando || Boolean(registro)}
          >
            {guardando ? "Guardando…" : "Guardar reserva"}
          </Button>

          {registro && (
            <Alert severity="success">
              Reserva y proforma registradas.
              <Button component={Link} to={`/factura/${registro.proforma_id}`}>
                Ver proforma
              </Button>
            </Alert>
          )}
        </Stack>
      )}
    </Box>
  );
}
