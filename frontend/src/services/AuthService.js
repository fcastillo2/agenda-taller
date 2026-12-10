import axios from "axios";

export function iniciarSesion(correo, contrasena) {
  return axios.post("/api/login", { correo, contrasena });
}

export function consultarSesion(signal) {
  return axios.get("/api/sesion", { signal });
}

export function cerrarSesion() {
  return axios.post("/api/logout");
}

export function registrarCliente(datos) {
  return axios.post("/api/registro", datos);
}

export function registrarEncargado(datos) {
  return axios.post("/api/usuarios/encargados", datos);
}

export function cambiarRolUsuario(id, rol) {
  return axios.patch(`/api/usuarios/${encodeURIComponent(id)}/rol`, { rol });
}
