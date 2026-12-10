import { useState, useContext } from "react";
import { Link } from "react-router-dom";
import {
  Alert,
  Button,
  Paper,
  Stack,
  TextField,
  Typography,
} from "@mui/material";
import {
  registrarCliente,
  registrarEncargado,
} from "../../services/AuthService";
import { SesionContext } from "../../context/SesionContext";

const campos = [
  { name: "nombre", label: "Nombre completo", autoComplete: "name", max: 150 },
  {
    name: "telefono",
    label: "Teléfono",
    type: "tel",
    autoComplete: "tel",
    max: 25,
  },
  {
    name: "correo",
    label: "Correo electrónico",
    type: "email",
    autoComplete: "email",
    max: 254,
  },
  {
    name: "direccion_exacta",
    label: "Dirección exacta",
    autoComplete: "street-address",
  },
  {
    name: "fecha_nacimiento",
    label: "Fecha de nacimiento",
    type: "date",
    autoComplete: "bday",
  },
  {
    name: "contrasena",
    label: "Contraseña",
    type: "password",
    autoComplete: "new-password",
  },
];

export function Signup() {
  const [guardando, setGuardando] = useState(false);
  const [error, setError] = useState("");
  const [creada, setCreada] = useState(false);
  const { usuarioSesion, consultandoSesion } = useContext(SesionContext);
  const esAltaEncargado = usuarioSesion?.rol === "Administrador";

  async function registrar(evento) {
    evento.preventDefault();
    if (guardando) return;

    const datos = Object.fromEntries(new FormData(evento.currentTarget));
    setError("");
    setGuardando(true);

    try {
      if (esAltaEncargado) {
        await registrarEncargado(datos);
      } else {
        await registrarCliente(datos);
      }
      setCreada(true);
    } catch (fallo) {
      setError(fallo.response?.data?.mensaje ?? "No se pudo crear la cuenta.");
    } finally {
      setGuardando(false);
    }
  }

  if (consultandoSesion) {
    return <Typography role="status">Consultando sesión…</Typography>;
  }

  if (usuarioSesion && !esAltaEncargado) {
    return <Alert severity="info">Ya tienes una sesión activa.</Alert>;
  }

  return (
    <Paper variant="outlined" sx={{ maxWidth: 520, mx: "auto", my: 3, p: 3 }}>
      <Typography variant="h4" component="h1" sx={{ mb: 2 }}>
        {esAltaEncargado
          ? "Crear cuenta de encargado"
          : "Crear cuenta de cliente"}
      </Typography>

      {creada ? (
        <Stack spacing={2}>
          <Alert severity="success">
            {esAltaEncargado
              ? "Encargado creado. Puedes asignarle una sede desde Sucursales."
              : "Cuenta creada. Ya puedes iniciar sesión."}
          </Alert>
          <Button
            component={Link}
            to={esAltaEncargado ? "/usuarios" : "/user/login"}
            variant="contained"
            sx={{ alignSelf: "flex-end" }}
          >
            {esAltaEncargado ? "Volver a usuarios" : "Iniciar sesión"}
          </Button>
        </Stack>
      ) : (
        <Stack component="form" spacing={2} onSubmit={registrar}>
          {error && <Alert severity="error">{error}</Alert>}

          {campos.map((campo) => (
            <TextField
              key={campo.name}
              name={campo.name}
              label={campo.label}
              type={campo.type ?? "text"}
              autoComplete={campo.autoComplete}
              required
              disabled={guardando}
              helperText={
                campo.name === "contrasena"
                  ? "Usa al menos 8 caracteres."
                  : undefined
              }
              slotProps={{
                inputLabel:
                  campo.type === "date" ? { shrink: true } : undefined,
                htmlInput: {
                  maxLength: campo.max,
                  minLength: campo.name === "contrasena" ? 8 : undefined,
                },
              }}
            />
          ))}

          <Button
            type="submit"
            variant="contained"
            disabled={guardando}
            sx={{ alignSelf: "flex-end" }}
          >
            {guardando ? "Creando cuenta…" : "Crear cuenta"}
          </Button>
        </Stack>
      )}
    </Paper>
  );
}
