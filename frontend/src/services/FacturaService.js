import axios from "axios";

const BASE_URL = "/api/factura";

class FacturaService {
  getFacturas(signal, sucursalId = null) {
    return axios.get(BASE_URL, {
      signal,
      params: sucursalId === null ? undefined : { sucursal_id: sucursalId },
    });
  }

  getFacturaById(id, signal, sucursalId = null) {
    return axios.get(`${BASE_URL}/${encodeURIComponent(id)}`, {
      signal,
      params: sucursalId === null ? undefined : { sucursal_id: sucursalId },
    });
  }

  completarFactura(id, lineas) {
    return axios.put(`${BASE_URL}/${encodeURIComponent(id)}`, { lineas });
  }

  getContextoRegistro(signal, sucursalId = null) {
    return axios.get(`${BASE_URL}/contexto`, {
      signal,
      params: sucursalId === null ? undefined : { sucursal_id: sucursalId },
    });
  }

  registrarFactura(clienteId, lineas, sucursalId = null) {
    return axios.post(
      BASE_URL,
      { cliente_id: clienteId, lineas },
      {
        params: sucursalId === null ? undefined : { sucursal_id: sucursalId },
      },
    );
  }
}

export default new FacturaService();
