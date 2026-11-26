import { useState, useContext } from "react";
import Alert from "@mui/material/Alert";
import { iniciarSesion, cerrarSesion } from "../../services/AuthService";
import { SesionContext } from "../../context/SesionContext";
import FormControl from "@mui/material/FormControl";
import Grid from "@mui/material/Grid2";
import Typography from "@mui/material/Typography";
import { useForm, Controller } from "react-hook-form";
import TextField from "@mui/material/TextField";
import Button from "@mui/material/Button";
import { yupResolver } from "@hookform/resolvers/yup";
import * as yup from "yup";

export function Login() {
  const [errorLogin, setErrorLogin] = useState("");
  const [enviando, setEnviando] = useState(false);

  const { usuarioSesion, setUsuarioSesion, consultandoSesion, errorSesion } =
    useContext(SesionContext);
  // Esquema de validación
  const loginSchema = yup.object({
    email: yup
      .string()
      .required("El email es requerido")
      .email("Formato email"),
    password: yup.string().required("El password es requerido"),
  });
  const {
    control,
    handleSubmit,
    formState: { errors },
  } = useForm({
    // Valores iniciales
    defaultValues: {
      email: "",
      password: "",
    },
    // Asignación de validaciones
    resolver: yupResolver(loginSchema),
  });

  async function onSubmit({ email, password }) {
    if (enviando) return;

    setErrorLogin("");
    setUsuarioSesion(null);
    setEnviando(true);

    try {
      const { data } = await iniciarSesion(email.trim(), password);
      setUsuarioSesion(data.usuario);
    } catch (fallo) {
      setErrorLogin(
        fallo.response?.data?.mensaje ?? "No se pudo iniciar sesión.",
      );
    } finally {
      setEnviando(false);
    }
  }

  async function salir() {
    if (enviando || consultandoSesion) return;

    setErrorLogin("");
    setEnviando(true);

    try {
      await cerrarSesion();
      setUsuarioSesion(null);
    } catch (fallo) {
      setErrorLogin(
        fallo.response?.data?.mensaje ?? "No se pudo cerrar la sesión.",
      );
    } finally {
      setEnviando(false);
    }
  }

  return (
    <>
      <form onSubmit={handleSubmit(onSubmit)} noValidate>
        <Grid container spacing={1}>
          <Grid size={12} sm={12}>
            <Typography variant="h5" gutterBottom>
              Login
            </Typography>
          </Grid>
          <Grid size={12} sm={4}>
            {/* ['filled','outlined','standard']. */}
            <FormControl variant="standard" fullWidth sx={{ m: 1 }}>
              <Controller
                name="email"
                control={control}
                render={({ field }) => (
                  <TextField
                    {...field}
                    id="email"
                    label="Email"
                    error={Boolean(errors.email)}
                    helperText={errors.email ? errors.email.message : " "}
                  />
                )}
              />
            </FormControl>
          </Grid>
          <Grid size={12} sm={4}>
            <FormControl variant="standard" fullWidth sx={{ m: 1 }}>
              <Controller
                name="password"
                control={control}
                render={({ field }) => (
                  <TextField
                    {...field}
                    id="password"
                    label="Password"
                    type="password"
                    error={Boolean(errors.password)}
                    helperText={errors.password ? errors.password.message : " "}
                  />
                )}
              />
            </FormControl>
          </Grid>
          <Grid size={12} sm={12}>
            <Button
              type="submit"
              variant="contained"
              color="secondary"
              disabled={consultandoSesion || enviando}
              sx={{ m: 1 }}
            >
              {enviando ? "Ingresando…" : "Iniciar sesión"}
            </Button>

            {errorLogin && <Alert severity="error">{errorLogin}</Alert>}

            {errorSesion && <Alert severity="warning">{errorSesion}</Alert>}

            {usuarioSesion && (
              <Alert severity="success">
                Sesión iniciada: {usuarioSesion.nombre} · {usuarioSesion.rol}
                {usuarioSesion.sucursal_id !== null &&
                  ` · Sucursal ${usuarioSesion.sucursal_id}`}
              </Alert>
            )}

            {usuarioSesion && (
              <Button
                type="button"
                variant="outlined"
                onClick={salir}
                disabled={enviando || consultandoSesion}
                sx={{ m: 1 }}
              >
                Cerrar sesión
              </Button>
            )}
          </Grid>
        </Grid>
      </form>
    </>
  );
}
