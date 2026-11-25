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

  consultarDisponibilidad(fecha, horaInicio, servicioId) {
    return axios.get(`${BASE_URL}/disponibilidad`, {
      params: {
        fecha,
        hora_inicio: horaInicio,
        servicio_id: servicioId,
      },
    });
  }

  registrarReserva(datos) {
    return axios.post(BASE_URL, datos);
  }
}

export default new CitaService();
