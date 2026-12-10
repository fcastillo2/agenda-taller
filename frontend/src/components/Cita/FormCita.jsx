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
import { useEffect, useState, useContext } from "react";
import CitaService from "../../services/CitaService";
import { Link } from "react-router-dom";
import { SesionContext } from "../../context/SesionContext";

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

  const { usuarioSesion, consultandoSesion } = useContext(SesionContext);
  const esCliente = usuarioSesion?.rol === "Cliente";

  const [sucursales, setSucursales] = useState([]);
  const [sucursalId, setSucursalId] = useState("");
  const [datosCargados, setDatosCargados] = useState(false);

  useEffect(() => {
    const controlador = new AbortController();
    const { signal } = controlador;

    CitaService.getContextoReserva(signal)
      .then(({ data }) => {
        if (signal.aborted) return;

        setContexto(data.contexto ?? null);
        setClientes(data.clientes ?? []);
        setSucursales(data.sucursales ?? []);
        setServicios(data.servicios);
        setEstadoInicial(data.estado_inicial);
        setDatosCargados(true);
      })
      .catch((fallo) => {
        if (signal.aborted) return;

        setError(
          fallo.response?.data?.mensaje ??
            "No se pudieron cargar los datos de la reserva.",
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
        esCliente ? sucursalId : null,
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
      (esCliente ? !sucursalId : !clienteId) ||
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
        ...(esCliente
          ? { sucursal_id: sucursalId }
          : { cliente_id: clienteId }),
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

  if (consultandoSesion) {
    return <Typography role="status">Consultando sesión…</Typography>;
  }

  if (
    !esCliente &&
    !(usuarioSesion?.rol === "Encargado" && usuarioSesion.sucursal_id)
  ) {
    return (
      <Alert severity="error">No tienes permiso para registrar reservas.</Alert>
    );
  }

  return (
    <Box sx={{ p: 3 }}>
      <Typography variant="h4" component="h1">
        Registrar reserva
      </Typography>

      {error && <Alert severity="error">{error}</Alert>}

      {!datosCargados && !error && (
        <Typography role="status">Cargando datos de la reserva…</Typography>
      )}

      {datosCargados && (
        <Stack
          component="form"
          onSubmit={guardarReserva}
          spacing={0.5}
          sx={{ mt: 2 }}
        >
          {!esCliente && contexto && (
            <>
              <Typography>
                <strong>Encargado:</strong> {contexto.encargado_nombre}
              </Typography>
              <Typography>
                <strong>Sucursal:</strong> {contexto.sucursal_nombre}
              </Typography>
            </>
          )}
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

          {esCliente ? (
            <TextField
              select
              label="Sucursal"
              value={sucursalId}
              disabled={verificando || guardando || Boolean(registro)}
              onChange={(evento) => {
                setSucursalId(evento.target.value);
                setResultado(null);
              }}
            >
              {sucursales.map((item) => (
                <MenuItem key={item.id} value={String(item.id)}>
                  {item.nombre}
                </MenuItem>
              ))}
            </TextField>
          ) : (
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
          )}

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
            disabled={
              !fecha || !horaFin || verificando || (esCliente && !sucursalId)
            }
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
              <Button component={Link} to={`/cita/${registro.cita_id}`}>
                Ver reserva
              </Button>
              {registro.proforma_id && (
                <Button
                  component={Link}
                  to={`/factura/${registro.proforma_id}`}
                >
                  Ver proforma
                </Button>
              )}
            </Alert>
          )}
        </Stack>
      )}
    </Box>
  );
}
