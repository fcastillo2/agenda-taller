import { useState } from "react";
import PropTypes from "prop-types";
import { Box, Button, Paper, Stack, Typography } from "@mui/material";
import { Calendar, dateFnsLocalizer } from "react-big-calendar";
import { format, getDay, parse, startOfWeek } from "date-fns";
import { es } from "date-fns/locale";
import { useNavigate } from "react-router-dom";
import "react-big-calendar/lib/css/react-big-calendar.css";

const localizer = dateFnsLocalizer({
  format,
  parse,
  getDay,
  startOfWeek: (fecha) => startOfWeek(fecha, { weekStartsOn: 1 }),
  locales: { es },
});

function fechaLocal(valor) {
  return new Date(valor.replace(" ", "T"));
}

export function CalendarioSucursal({ data }) {
  const navegar = useNavigate();
  const [indiceSemana, setIndiceSemana] = useState(0);

  const semana = data.semanas?.[indiceSemana];
  if (!semana?.length) return null;

  const lunes = fechaLocal(`${semana[0].fecha} 00:00:00`);

  const apertura = semana.flatMap((dia) =>
    dia.rangos.map((rango) => ({
      title: "Abierto",
      start: fechaLocal(`${dia.fecha} ${rango.inicio}`),
      end: fechaLocal(`${dia.fecha} ${rango.fin}`),
    })),
  );

  const bloqueos = (data.bloqueos ?? []).map((bloqueo) => ({
    id: `bloqueo-${bloqueo.id}`,
    title: `Bloqueo: ${bloqueo.motivo || "No disponible"}`,
    start: fechaLocal(bloqueo.inicio),
    end: fechaLocal(bloqueo.fin),
    tipo: "bloqueo",
    registroId: bloqueo.id,
  }));

  const citas = (data.citas ?? []).map((cita) => ({
    id: `cita-${cita.id}`,
    title: `${cita.estado} · ${cita.servicio}`,
    start: fechaLocal(cita.inicio),
    end: fechaLocal(cita.fin),
    tipo: "cita",
    registroId: cita.id,
    color: cita.estado_color,
  }));

  function abrirDetalle(evento) {
    if (evento.tipo === "cita") {
      navegar(`/cita/${evento.registroId}`);
    } else if (evento.tipo === "bloqueo") {
      navegar(`/agenda/${data.sucursal.id}/bloqueo/${evento.registroId}`);
    }
  }

  return (
    <Paper variant="outlined" sx={{ p: 2 }}>
      <Typography variant="h6" component="h2">
        Agenda semanal — {data.sucursal.nombre}
      </Typography>

      <Typography variant="body2" sx={{ mb: 1 }}>
        El fondo azul claro indica apertura. Selecciona una reserva o un bloqueo
        para ver su detalle.
      </Typography>

      <Stack direction="row" spacing={1} sx={{ mb: 2 }}>
        {["Semana actual", "Semana siguiente"].map((texto, indice) => (
          <Button
            key={texto}
            variant={indiceSemana === indice ? "contained" : "outlined"}
            aria-pressed={indiceSemana === indice}
            onClick={() => setIndiceSemana(indice)}
          >
            {texto}
          </Button>
        ))}
      </Stack>

      <Box sx={{ overflowX: "auto" }}>
        <Box sx={{ height: 620, minWidth: 680 }}>
          <Calendar
            localizer={localizer}
            culture="es"
            date={lunes}
            view="week"
            views={["week"]}
            toolbar={false}
            events={[...bloqueos, ...citas]}
            backgroundEvents={apertura}
            step={30}
            timeslots={1}
            scrollToTime={new Date(2000, 0, 1, 7, 0)}
            onSelectEvent={abrirDetalle}
            messages={{ allDay: "Todo el día" }}
            eventPropGetter={(evento) => ({
              style: {
                backgroundColor: evento.tipo === "bloqueo" ? "#9b2929" : "#183454",
                borderLeft: `6px solid ${evento.color || "#9b2929"}`,
                color: "#fff",
              },
            })}
            backgroundEventPropGetter={() => ({
              style: { backgroundColor: "#bed8f1", opacity: 0.55 },
            })}
          />
        </Box>
      </Box>
    </Paper>
  );
}

CalendarioSucursal.propTypes = {
  data: PropTypes.shape({
    sucursal: PropTypes.shape({
      id: PropTypes.oneOfType([PropTypes.string, PropTypes.number]).isRequired,
      nombre: PropTypes.string.isRequired,
    }).isRequired,
    semanas: PropTypes.array.isRequired,
    bloqueos: PropTypes.array,
    citas: PropTypes.array,
  }).isRequired,
};