import { useContext, useState } from "react";
import {
  AppBar,
  Box,
  Button,
  IconButton,
  Menu,
  MenuItem,
  Toolbar,
  Typography,
} from "@mui/material";
import AccountCircle from "@mui/icons-material/AccountCircle";
import BuildIcon from "@mui/icons-material/Build";
import { Link } from "react-router-dom";
import { UserContext } from "../../context/UserContext";
import { SesionContext } from "../../context/SesionContext";
import { cerrarSesion } from "../../services/AuthService";

const navItems = [
  { name: "Inicio", link: "/", roles: null },
  { name: "Productos", link: "/producto", roles: null },
  { name: "Facturación", link: "/factura", roles: null },
  { name: "Reservas", link: "/cita", roles: null },
  { name: "Servicios", link: "/servicio", roles: null },
  { name: "Sucursales", link: "/sucursal", roles: null },
  { name: "Horarios y bloqueos", link: "/agenda", roles: null },
  { name: "Usuarios", link: "/usuarios", roles: null },
];

const userItems = [
  { name: "Iniciar sesión", link: "/user/login", login: false },
  { name: "Registrarse", link: "/user/create", login: false },
  { name: "Cerrar sesión", link: "/user/logout", login: true },
];

export default function Header() {
  const { decodeToken, autorize } = useContext(UserContext);
  const { usuarioSesion, setUsuarioSesion, consultandoSesion } =
    useContext(SesionContext);

  const [cerrandoSesion, setCerrandoSesion] = useState(false);
  const [errorSalida, setErrorSalida] = useState("");

  const [anchorPrincipal, setAnchorPrincipal] = useState(null);
  const [anchorUsuario, setAnchorUsuario] = useState(null);

  const userData = decodeToken() ?? {};
  const tieneUsuario = Object.keys(userData).length > 0;

  // Aplicar el mismo criterio al menú de escritorio y al móvil.

  const esAdministrador = usuarioSesion?.rol === "Administrador";
  const puedeVerGestion =
    usuarioSesion?.rol === "Encargado" && Boolean(usuarioSesion.sucursal_id);

  const opcionesVisibles = navItems.filter((item) => {
    if (item.link === "/cita") {
      return (
        usuarioSesion?.rol === "Cliente" ||
        usuarioSesion?.rol === "Administrador" ||
        (usuarioSesion?.rol === "Encargado" &&
          Boolean(usuarioSesion.sucursal_id))
      );
    }

    if (item.link === "/agenda") {
      return esAdministrador || puedeVerGestion;
    }

    if (item.link === "/sucursal") {
      return esAdministrador;
    }

    if (item.link === "/usuarios") {
      return esAdministrador;
    }

    if (item.link === "/factura") {
      return (
        usuarioSesion?.rol === "Cliente" || esAdministrador || puedeVerGestion
      );
    }

    return (
      item.roles === null ||
      (tieneUsuario && autorize({ requiredRoles: item.roles }))
    );
  });

  const opcionesUsuario =
    !consultandoSesion && !usuarioSesion
      ? userItems.filter((item) => item.login === false)
      : [];

  async function salirDesdeMenu() {
    if (cerrandoSesion) return;

    setErrorSalida("");
    setCerrandoSesion(true);

    try {
      await cerrarSesion();
      setUsuarioSesion(null);
      setAnchorUsuario(null);
    } catch (fallo) {
      setErrorSalida(
        fallo.response?.data?.mensaje ?? "No se pudo cerrar la sesión.",
      );
    } finally {
      setCerrandoSesion(false);
    }
  }

  return (
    <AppBar position="static" component="header">
      <Toolbar sx={{ gap: 1 }}>
        <Box
          component="img"
          src={`${import.meta.env.BASE_URL}logo-taller.png`}
          alt=""
          sx={{
            width: { xs: 36, sm: 44 },
            height: { xs: 36, sm: 44 },
            objectFit: "contain",
            flexShrink: 0,
          }}
        />

        <Box
          component={Link}
          to="/"
          aria-label="Ir al inicio de Taller Castillo"
          sx={{
            display: "flex",
            alignItems: "center",
            gap: 1,
            color: "inherit",
            textDecoration: "none",
            flexGrow: 1,
          }}
        >
          <BuildIcon />

          <Typography
            component="span"
            sx={{ fontWeight: "bold", fontSize: { xs: 16, sm: 20 } }}
          >
            Taller Castillo
          </Typography>
        </Box>

        <Box
          component="nav"
          aria-label="Navegación principal"
          sx={{ display: { xs: "none", md: "flex" } }}
        >
          {opcionesVisibles.map((item) => (
            <Button
              key={item.link}
              component={Link}
              to={item.link}
              color="inherit"
            >
              {item.name}
            </Button>
          ))}
        </Box>

        <Menu
          id="menu-principal"
          anchorEl={anchorPrincipal}
          open={Boolean(anchorPrincipal)}
          onClose={() => setAnchorPrincipal(null)}
          sx={{ display: { xs: "block", md: "none" } }}
        >
          {opcionesVisibles.map((item) => (
            <MenuItem
              key={item.link}
              component={Link}
              to={item.link}
              onClick={() => setAnchorPrincipal(null)}
            >
              {item.name}
            </MenuItem>
          ))}
        </Menu>

        <IconButton
          color="inherit"
          aria-label="Abrir menú de usuario"
          aria-controls={anchorUsuario ? "menu-usuario" : undefined}
          aria-expanded={Boolean(anchorUsuario)}
          aria-haspopup="true"
          onClick={(event) => setAnchorUsuario(event.currentTarget)}
        >
          <AccountCircle />
        </IconButton>

        <Menu
          id="menu-usuario"
          anchorEl={anchorUsuario}
          open={Boolean(anchorUsuario)}
          onClose={() => setAnchorUsuario(null)}
        >
          {tieneUsuario && userData.email && (
            <MenuItem disabled>{userData.email}</MenuItem>
          )}

          {usuarioSesion && (
            <MenuItem disabled>
              {usuarioSesion.nombre} · {usuarioSesion.rol}
            </MenuItem>
          )}

          {usuarioSesion && (
            <MenuItem onClick={salirDesdeMenu} disabled={cerrandoSesion}>
              {cerrandoSesion ? "Cerrando sesión…" : "Cerrar sesión"}
            </MenuItem>
          )}

          {errorSalida && <MenuItem disabled>{errorSalida}</MenuItem>}

          {opcionesUsuario.map((item) => (
            <MenuItem
              key={item.link}
              component={Link}
              to={item.link}
              onClick={() => setAnchorUsuario(null)}
            >
              {item.name}
            </MenuItem>
          ))}
        </Menu>
      </Toolbar>
    </AppBar>
  );
}
