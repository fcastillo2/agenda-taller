<?php

require_once __DIR__ . '/controllers/core/Response.php';

try {
    // Cargar las clases necesarias.
    require_once __DIR__ . '/controllers/core/Config.php';
    require_once __DIR__ . '/controllers/core/MySqlConnect.php';

    require_once __DIR__ . '/models/ProductoModel.php';
    require_once __DIR__ . '/controllers/ProductoController.php';

    require_once __DIR__ . '/routes/RoutesController.php';

    require_once __DIR__ . '/models/FacturaModel.php';
    require_once __DIR__ . '/controllers/FacturaController.php';

    require_once __DIR__ . '/models/CitaModel.php';
    require_once __DIR__ . '/controllers/CitaController.php';

    require_once __DIR__ . '/models/ServicioModel.php';
    require_once __DIR__ . '/controllers/ServicioController.php';

    require_once __DIR__ . '/models/SucursalModel.php';
    require_once __DIR__ . '/controllers/SucursalController.php';

    require_once __DIR__ . '/models/AgendaModel.php';
    require_once __DIR__ . '/controllers/AgendaController.php';

    require_once __DIR__ . '/models/UsuarioModel.php';
    require_once __DIR__ . '/controllers/AuthController.php';

    require_once __DIR__ . '/vendor/autoload.php';
    require_once __DIR__ . '/controllers/core/FacturaPdf.php';

    require_once __DIR__ . '/controllers/core/FacturaCorreo.php';

    // Procesar la ruta solicitada.
    $rutas = new RoutesController();
    $rutas->ejecutar();
} catch (Throwable $error) {
    error_log($error->getMessage());

    Response::json(
        ['mensaje' => 'No se pudo procesar la solicitud.'],
        500
    );
}
