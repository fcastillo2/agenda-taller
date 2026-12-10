import axios from "axios";

const BASE_URL = "/api/cita";

class CitaService {
  getCitas(signal) {
    return axios.get(BASE_URL, { signal });
  }

  getContextoReserva(signal) {
    return axios.get(`${BASE_URL}/contexto`, { signal });
  }

  getCitaById(id, signal) {
    return axios.get(`${BASE_URL}/${encodeURIComponent(id)}`, { signal });
  }

  consultarDisponibilidad(fecha, horaInicio, servicioId, sucursalId = null) {
    return axios.get(`${BASE_URL}/disponibilidad`, {
      params: {
        fecha,
        hora_inicio: horaInicio,
        servicio_id: servicioId,
        ...(sucursalId ? { sucursal_id: sucursalId } : {}),
      },
    });
  }

  confirmarCita(id) {
    return axios.post(`${BASE_URL}/${encodeURIComponent(id)}/confirmar`);
  }

  cancelarCita(id) {
    return axios.post(`${BASE_URL}/${encodeURIComponent(id)}/cancelar`);
  }

  completarCita(id) {
    return axios.post(`${BASE_URL}/${encodeURIComponent(id)}/completar`);
  }

  reprogramarCita(id, datos) {
    return axios.post(
      `${BASE_URL}/${encodeURIComponent(id)}/reprogramar`,
      datos,
    );
  }

  registrarReserva(datos) {
    return axios.post(BASE_URL, datos);
  }
}

export default new CitaService();
