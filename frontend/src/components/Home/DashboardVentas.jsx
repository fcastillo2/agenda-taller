import { useContext, useEffect, useState } from "react";
import axios from "axios";
import { Alert, Box, Paper, Typography } from "@mui/material";
import {
  BarChart, Bar, CartesianGrid, XAxis, YAxis, Tooltip, ResponsiveContainer,
} from "recharts";
import { SesionContext } from "../../context/SesionContext";

export function DashboardVentas() {
  const { usuarioSesion, consultandoSesion } = useContext(SesionContext);
  const esAdministrador = usuarioSesion?.rol === "Administrador";
  const [datos, setDatos] = useState(null);
  const [error, setError] = useState("");

  useEffect(() => {
    if (consultandoSesion || !esAdministrador) return;

    const controlador = new AbortController();
    setDatos(null);
    setError("");

    axios.get("/api/dashboard/ventas", { signal: controlador.signal })
      .then(({ data }) => {
        if (!controlador.signal.aborted) setDatos(data);
      })
      .catch((fallo) => {
        if (!controlador.signal.aborted) {
          setError(fallo.response?.data?.mensaje ?? "No se pudieron cargar las ventas.");
        }
      });

    return () => controlador.abort();
  }, [consultandoSesion, esAdministrador]);

  if (consultandoSesion || !esAdministrador) return null;

  return (
    <Box component="section" sx={{ my: 4 }}>
      <Typography variant="h5" component="h2">Ventas del taller</Typography>
      <Typography color="text.secondary" sx={{ mb: 2 }}>
        Unidades vendidas en todas las sucursales, según las facturas completadas.
      </Typography>

      {error && <Alert severity="error">{error}</Alert>}
      {!datos && !error && <Typography role="status">Cargando ventas…</Typography>}

      {datos && (
        <Box sx={{
          display: "grid",
          gridTemplateColumns: { xs: "1fr", md: "repeat(2, minmax(0, 1fr))" },
          gap: 2,
        }}>
          {[
            ["Productos más vendidos", datos.productos],
            ["Servicios más vendidos", datos.servicios],
          ].map(([titulo, filas]) => (
            <Paper key={titulo} variant="outlined" sx={{ p: 2, minWidth: 0 }}>
              <Typography variant="h6" component="h3">{titulo}</Typography>

              {filas.length === 0 ? (
                <Typography color="text.secondary">Sin ventas registradas.</Typography>
              ) : (
                <ResponsiveContainer width="100%" height={230}>
                  <BarChart data={filas} layout="vertical" margin={{ right: 24 }}>
                    <CartesianGrid strokeDasharray="3 3" horizontal={false} />
                    <XAxis type="number" allowDecimals={false} />
                    <YAxis type="category" dataKey="nombre" width={125}
                      tick={{ fontSize: 12 }} interval={0} />
                    <Tooltip />
                    <Bar dataKey="unidades" name="Unidades vendidas" fill="#183454" />
                  </BarChart>
                </ResponsiveContainer>
              )}
            </Paper>
          ))}
        </Box>
      )}
    </Box>
  );
}