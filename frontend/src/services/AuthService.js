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