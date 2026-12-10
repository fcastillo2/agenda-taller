import { useContext, useEffect, useState } from "react";
import axios from "axios";
import { Alert, Paper, Typography } from "@mui/material";
import {
  Bar, BarChart, Cell, ResponsiveContainer, Tooltip, XAxis, YAxis,
} from "recharts";
import { SesionContext } from "../../context/SesionContext";

export function DashboardCitas() {
  const { usuarioSesion, consultandoSesion } = useContext(SesionContext);
  const rol = usuarioSesion?.rol;
  const usuarioId = usuarioSesion?.id;
  const sucursalId = usuarioSesion?.sucursal_id;
  const esAdministrador = rol === "Administrador";
  const puedeConsultar =
    esAdministrador || (rol === "Encargado" && Boolean(sucursalId));

  const [filas, setFilas] = useState(null);
  const [error, setError] = useState("");

  useEffect(() => {
    if (consultandoSesion || !puedeConsultar) return;

    const controlador = new AbortController();
    setFilas(null);
    setError("");

    axios.get("/api/dashboard/citas", { signal: controlador.signal })
      .then(({ data }) => {
        if (!controlador.signal.aborted) setFilas(data.indicadores);
      })
      .catch((fallo) => {
        if (!controlador.signal.aborted) {
          setError(fallo.response?.data?.mensaje ?? "No se pudieron cargar las citas.");
        }
      });

    return () => controlador.abort();
  }, [consultandoSesion, puedeConsultar, rol, usuarioId, sucursalId]);

  if (consultandoSesion || !puedeConsultar) return null;

  return (
    <Paper component="section" variant="outlined" sx={{ p: 2, my: 3 }}>
      <Typography variant="h6" component="h2" sx={{ mb: 2 }}>
        {esAdministrador ? "Citas de hoy por sucursal" : "Citas por estado de mi sucursal"}
      </Typography>

      {error && <Alert severity="error">{error}</Alert>}
      {!filas && !error && <Typography role="status">Cargando citas…</Typography>}
      {filas?.every((fila) => fila.cantidad === 0) && (
        <Typography color="text.secondary">No hay citas para este indicador.</Typography>
      )}

      {filas && filas.length > 0 && (
        <ResponsiveContainer width="100%" height={Math.max(200, filas.length * 36)}>
          <BarChart data={filas} layout="vertical" margin={{ right: 20 }}>
            <XAxis type="number" allowDecimals={false} />
            <YAxis type="category" dataKey="nombre" width={135}
              tick={{ fontSize: 12 }} interval={0} />
            <Tooltip />
            <Bar dataKey="cantidad" name="Citas">
              {filas.map((fila) => (
                <Cell key={fila.id} fill={fila.color || "#183454"} />
              ))}
            </Bar>
          </BarChart>
        </ResponsiveContainer>
      )}
    </Paper>
  );
}