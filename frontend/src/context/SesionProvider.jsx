import { useEffect, useState } from "react";
import PropTypes from "prop-types";
import { SesionContext } from "./SesionContext";
import { consultarSesion } from "../services/AuthService";

export function SesionProvider({ children }) {
  const [usuarioSesion, setUsuarioSesion] = useState(null);
  const [consultandoSesion, setConsultandoSesion] = useState(true);
  const [errorSesion, setErrorSesion] = useState("");

  useEffect(() => {
    const controlador = new AbortController();
    const { signal } = controlador;

    consultarSesion(signal)
      .then(({ data }) => {
        if (!signal.aborted) setUsuarioSesion(data.usuario);
      })
      .catch((fallo) => {
        if (!signal.aborted && fallo.response?.status !== 401) {
          setErrorSesion("No se pudo consultar la sesión.");
        }
      })
      .finally(() => {
        if (!signal.aborted) setConsultandoSesion(false);
      });

    return () => controlador.abort();
  }, []);

  return (
    <SesionContext.Provider
      value={{ usuarioSesion, setUsuarioSesion, consultandoSesion, errorSesion }}
    >
      {children}
    </SesionContext.Provider>
  );
}

SesionProvider.propTypes = {
  children: PropTypes.node.isRequired,
};