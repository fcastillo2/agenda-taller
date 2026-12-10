import { createRoot } from "react-dom/client";
import { createBrowserRouter, RouterProvider } from "react-router-dom";

import "./index.css";
import App from "./App.jsx";

import { Home } from "./components/Home/Home";
import { PageNotFound } from "./components/Home/PageNotFound";

import { ListProductos } from "./components/Producto/ListProductos";
import { DetailProducto } from "./components/Producto/DetailProducto";
import { TableProductos } from "./components/Producto/TableProductos";

import UserProvider from "./components/User/UserProvider";
import { Login } from "./components/User/Login";
import { Logout } from "./components/User/Logout";
import { Signup } from "./components/User/Signup";
import { Unauthorized } from "./components/User/Unauthorized";
import { ListFacturas } from "./components/Factura/ListFacturas";
import { DetailFactura } from "./components/Factura/DetailFactura";
import { ListCitas } from "./components/Cita/ListCitas";
import { DetailCita } from "./components/Cita/DetailCita";
import { ListServicios } from "./components/Servicio/ListServicios";
import { DetailServicio } from "./components/Servicio/DetailServicio";
import { FormProducto } from "./components/Producto/FormProducto";
import { FormServicio } from "./components/Servicio/FormServicio";
import { ListSucursales } from "./components/Sucursal/ListSucursales";
import { DetailSucursal } from "./components/Sucursal/DetailSucursal";
import { FormSucursal } from "./components/Sucursal/FormSucursal";
import { AgendaSucursal } from "./components/Agenda/AgendaSucursal";
import { FormAgenda } from "./components/Agenda/FormAgenda";
import { FormCita } from "./components/Cita/FormCita";
import { FormFactura } from "./components/Factura/FormFactura";
import { SesionProvider } from "./context/SesionProvider";
import { ListUsuarios } from "./components/User/ListUsuarios.jsx";

const rutas = createBrowserRouter([
  {
    element: <App />,
    children: [
      {
        path: "/",
        element: <Home />,
      },
      {
        path: "/producto",
        element: <ListProductos />,
      },
      {
        path: "/producto/:id",
        element: <DetailProducto />,
      },

      {
        path: "/producto-tabla",
        element: <TableProductos />,
      },

      { path: "/producto/crear", element: <FormProducto /> },
      { path: "/producto/:id/editar", element: <FormProducto /> },

      {
        path: "/servicio",
        element: <ListServicios />,
      },

      {
        path: "/servicio/:id",
        element: <DetailServicio />,
      },

      {
        path: "/servicio/crear",
        element: <FormServicio />,
      },

      {
        path: "/servicio/:id/editar",
        element: <FormServicio />,
      },

      {
        path: "/sucursal",
        element: <ListSucursales />,
      },

      {
        path: "/sucursal/:id",
        element: <DetailSucursal />,
      },

      {
        path: "/sucursal/crear",
        element: <FormSucursal />,
      },

      {
        path: "/sucursal/:id/editar",
        element: <FormSucursal />,
      },

      {
        path: "/user/login",
        element: <Login />,
      },
      {
        path: "/user/logout",
        element: <Logout />,
      },
      {
        path: "/user/create",
        element: <Signup />,
      },
      { path: "/usuarios", element: <ListUsuarios /> },
      {
        path: "/unauthorized",
        element: <Unauthorized />,
      },
      {
        path: "/factura",
        element: <ListFacturas />,
      },

      {
        path: "/factura/:id",
        element: <DetailFactura />,
      },

      { path: "/factura/:id/facturar", element: <FormFactura /> },

      { path: "/factura/crear", element: <FormFactura /> },

      {
        path: "/cita",
        element: <ListCitas />,
      },

      {
        path: "/cita/:id",
        element: <DetailCita />,
      },

      { path: "/cita/crear", element: <FormCita /> },

      {
        path: "/agenda",
        element: <AgendaSucursal />,
      },

      {
        path: "/agenda/:sucursalId",
        element: <AgendaSucursal />,
      },
      {
        path: "/agenda/:sucursalId/:tipo/:registroId",
        element: <AgendaSucursal />,
      },

      {
        path: "/agenda/:sucursalId/:tipo/crear",
        element: <FormAgenda />,
      },

      {
        path: "*",
        element: <PageNotFound />,
      },
    ],
  },
]);

createRoot(document.getElementById("root")).render(
  <UserProvider>
    <SesionProvider>
      <RouterProvider router={rutas} />
    </SesionProvider>
  </UserProvider>,
);
