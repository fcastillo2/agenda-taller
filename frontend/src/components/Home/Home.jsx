import { useState } from "react";
import { Link } from "react-router-dom";
import {
  Box,
  Button,
  Container,
  IconButton,
  Paper,
  Stack,
  Typography,
} from "@mui/material";
import ChevronLeftIcon from "@mui/icons-material/ChevronLeft";
import ChevronRightIcon from "@mui/icons-material/ChevronRight";
import { DashboardVentas } from "./DashboardVentas";
import { DashboardCitas } from "./DashboardCitas";

const diapositivas = [
  {
    nombre: "El taller",
    titulo: "Taller de Precisión y Soldadura Castillo, S.A.",
    texto:
      "Conoce nuestras sucursales y encuentra la sede que mejor te convenga.",
    boton: "Ver sucursales",
    ruta: "/sucursal",
    imagen: "Carrusel1.jpg",
  },
  {
    nombre: "Productos",
    titulo: "Explore nuestros productos",
    texto: "Consulta el catálogo de productos ofrecidos por el taller",
    boton: "Ver productos",
    ruta: "/producto",
    imagen: "Carrusel2.jpg",
  },
  {
    nombre: "Servicios",
    titulo: "Explore nuestros serviciso",
    texto: "Conoce los trabajos que realizamos.",
    boton: "Ver servicios",
    ruta: "/servicio",
    imagen: "Carrusel3.jpg",
  },
];

export function Home() {
  const [indice, setIndice] = useState(0);
  const actual = diapositivas[indice];

  function mover(paso) {
    const total = diapositivas.length;
    setIndice((anterior) => (anterior + paso + total) % total);
  }

  return (
    <Container maxWidth="lg" sx={{ py: { xs: 3, md: 6 } }}>
      <Paper
        component="section"
        aria-label="Presentación del Taller Castillo"
        elevation={0}
        sx={{
          bgcolor: "primary.dark",
          color: "primary.contrastText",
          borderRadius: 4,
          p: { xs: 3, md: 6 },
        }}
      >
        <Stack
          direction={{ xs: "column", md: "row" }}
          spacing={{ xs: 3, md: 5 }}
          alignItems={{ xs: "flex-start", md: "center" }}
          sx={{ minHeight: { md: 280 } }}
        >
          <Box
            component="img"
            src={`${import.meta.env.BASE_URL}carrusel/${actual.imagen}`}
            alt=""
            sx={{
              display: "block",
              width: { xs: "100%", md: "50%" },
              aspectRatio: "16 / 9",
              objectFit: "cover",
              borderRadius: 3,
              flexShrink: 0,
              order: { xs: -1, md: 0 },
            }}
          />

          <Box sx={{ maxWidth: 660 }}>
            <Box aria-live="polite">
              <Typography variant="overline">{actual.nombre}</Typography>
              <Typography
                component="h1"
                variant="h3"
                sx={{
                  fontWeight: 700,
                  fontSize: { xs: "1.9rem", md: "3rem" },
                  mb: 2,
                }}
              >
                {actual.titulo}
              </Typography>
              <Typography sx={{ mb: 3 }}>{actual.texto}</Typography>
            </Box>

            <Button
              component={Link}
              to={actual.ruta}
              variant="contained"
              sx={{
                bgcolor: "common.white",
                color: "primary.dark",
                "&:hover": { bgcolor: "grey.100" },
              }}
            >
              {actual.boton}
            </Button>
          </Box>
        </Stack>

        <Stack
          direction="row"
          spacing={1}
          useFlexGap
          sx={{ mt: 3, flexWrap: "wrap", alignItems: "center" }}
        >
          <IconButton
            color="inherit"
            aria-label="Diapositiva anterior"
            onClick={() => mover(-1)}
          >
            <ChevronLeftIcon />
          </IconButton>

          {diapositivas.map(({ nombre }, posicion) => (
            <Button
              key={nombre}
              color="inherit"
              size="small"
              variant={posicion === indice ? "outlined" : "text"}
              aria-pressed={posicion === indice}
              onClick={() => setIndice(posicion)}
            >
              {nombre}
            </Button>
          ))}

          <IconButton
            color="inherit"
            aria-label="Diapositiva siguiente"
            onClick={() => mover(1)}
          >
            <ChevronRightIcon />
          </IconButton>
        </Stack>
      </Paper>

      <DashboardVentas />

      <DashboardCitas />
    </Container>
  );
}
