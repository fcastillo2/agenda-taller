import { useContext, useEffect, useState } from "react";
import axios from "axios";
import {
  Alert,
  Box,
  Paper,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TableRow,
  TextField,
  Typography,
  Button,
} from "@mui/material";
import { SesionContext } from "../../context/SesionContext";
import { Link } from "react-router-dom";
import { cambiarRolUsuario } from "../../services/AuthService";

export function ListUsuarios() {
  const { usuarioSesion, consultandoSesion } = useContext(SesionContext);
  const esAdministrador = usuarioSesion?.rol === "Administrador";

  const [usuarios, setUsuarios] = useState(null);
  const [busqueda, setBusqueda] = useState("");
  const [error, setError] = useState("");

  const [guardandoRol, setGuardandoRol] = useState(false);
  const [avisoRol, setAvisoRol] = useState(null);
  const [revision, setRevision] = useState(0);

  useEffect(() => {
    if (consultandoSesion || !esAdministrador) return;

    const controlador = new AbortController();
    setUsuarios(null);
    setError("");

    axios
      .get("/api/usuarios", { signal: controlador.signal })
      .then(({ data }) => {
        if (!controlador.signal.aborted) setUsuarios(data.usuarios);
      })
      .catch((fallo) => {
        if (!controlador.signal.aborted) {
          setError(
            fallo.response?.data?.mensaje ??
              "No se pudieron cargar los usuarios.",
          );
        }
      });

    return () => controlador.abort();
 }, [consultandoSesion, esAdministrador, revision]);

  if (consultandoSesion)
    return <Typography role="status">Consultando sesión…</Typography>;
  if (!esAdministrador)
    return <Alert severity="error">No tienes acceso a usuarios.</Alert>;

  const texto = busqueda.trim().toLocaleLowerCase("es-CR");
  const visibles = (usuarios ?? []).filter((usuario) =>
    [usuario.nombre, usuario.correo, usuario.rol, usuario.sucursal].some(
      (valor) =>
        String(valor ?? "")
          .toLocaleLowerCase("es-CR")
          .includes(texto),
    ),
  );

  async function cambiarRol(usuario) {
    if (guardandoRol || !["Cliente", "Encargado"].includes(usuario.rol)) return;

    const nuevoRol = usuario.rol === "Cliente" ? "Encargado" : "Cliente";
    const detalle =
      nuevoRol === "Cliente" && usuario.sucursal
        ? " También se quitará su asignación de sucursal."
        : "";

    if (
      !window.confirm(`¿Cambiar a ${usuario.nombre} a ${nuevoRol}?${detalle}`)
    ) {
      return;
    }

    setAvisoRol(null);
    setGuardandoRol(true);

    try {
      const { data } = await cambiarRolUsuario(usuario.id, nuevoRol);
      setAvisoRol({ tipo: "success", mensaje: data.mensaje });
      setRevision((anterior) => anterior + 1);
    } catch (fallo) {
      setAvisoRol({
        tipo: "error",
        mensaje: fallo.response?.data?.mensaje ?? "No se pudo cambiar el rol.",
      });
    } finally {
      setGuardandoRol(false);
    }
  }

  return (
    <Box sx={{ py: 3 }}>
      <Typography variant="h4" component="h1" sx={{ mb: 2 }}>
        Usuarios
      </Typography>

      <Box sx={{ display: "flex", justifyContent: "flex-end", mb: 2 }}>
        <Button component={Link} to="/user/create" variant="contained">
          Crear encargado
        </Button>
      </Box>

      {avisoRol && (
        <Alert severity={avisoRol.tipo} sx={{ mb: 2 }}>
          {avisoRol.mensaje}
        </Alert>
      )}

      <TextField
        label="Buscar por nombre, correo, rol o sucursal"
        value={busqueda}
        onChange={(evento) => setBusqueda(evento.target.value)}
        fullWidth
        sx={{ mb: 2, maxWidth: 420 }}
      />

      {error && <Alert severity="error">{error}</Alert>}
      {!usuarios && !error && (
        <Typography role="status">Cargando usuarios…</Typography>
      )}
      {usuarios && visibles.length === 0 && (
        <Alert severity="info">
          No hay usuarios que coincidan con la búsqueda.
        </Alert>
      )}

      {visibles.length > 0 && (
        <TableContainer component={Paper}>
          <Table size="small" aria-label="Usuarios registrados">
            <TableHead>
              <TableRow
                sx={{
                  bgcolor: "primary.main",
                  "& th": { color: "primary.contrastText", fontWeight: "bold" },
                }}
              >
                {["Nombre", "Correo", "Teléfono", "Rol", "Sucursal"].map(
                  (columna) => (
                    <TableCell key={columna}>{columna}</TableCell>
                  ),
                )}
                <TableCell align="right">Acciones</TableCell>
              </TableRow>
            </TableHead>
            <TableBody>
              {visibles.map((usuario) => (
                
                <TableRow key={usuario.id} hover>
                  
                  <TableCell component="th" scope="row">
                    {usuario.nombre}
                  </TableCell>
                  <TableCell>{usuario.correo}</TableCell>
                  <TableCell>{usuario.telefono}</TableCell>
                  <TableCell>{usuario.rol}</TableCell>
                  <TableCell>{usuario.sucursal ?? "Sin asignar"}</TableCell>
                  
                  <TableCell align="right">
                    {["Cliente", "Encargado"].includes(usuario.rol) && (
                      <Button
                        size="small"
                        variant="outlined"
                        onClick={() => cambiarRol(usuario)}
                        disabled={guardandoRol}
                        aria-label={`Cambiar rol de ${usuario.nombre}`}
                      >
                        Cambiar a{" "}
                        {usuario.rol === "Cliente" ? "Encargado" : "Cliente"}
                      </Button>
                    )}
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
