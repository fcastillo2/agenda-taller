import axios from "axios";

const BASE_URL = "/api/factura";

class FacturaService {
  getFacturas(signal) {
    return axios.get(BASE_URL, { signal });
  }

  getFacturaById(id, signal) {
    return axios.get(`${BASE_URL}/${encodeURIComponent(id)}`, { signal });
  }

  completarFactura(id, lineas) {
    return axios.put(`${BASE_URL}/${encodeURIComponent(id)}`, { lineas });
  }

  getContextoRegistro(signal) {
    return axios.get(`${BASE_URL}/contexto`, { signal });
  }

  registrarFactura(clienteId, lineas) {
    return axios.post(BASE_URL, { cliente_id: clienteId, lineas });
  }
}

export default new FacturaService();
