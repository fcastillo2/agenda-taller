<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$raiz = dirname(__DIR__);
require_once $raiz . '/vendor/autoload.php';
require_once $raiz . '/controllers/core/Config.php';
require_once $raiz . '/controllers/core/MySqlConnect.php';
require_once $raiz . '/controllers/core/FacturaCorreo.php';

$zona = new DateTimeZone('America/Costa_Rica');
$manana = new DateTimeImmutable('tomorrow', $zona);
$soloPrueba = in_array('--prueba', $argv, true);
$fallos = 0;

try {
    $db = new MySqlConnect();

    $citas = $db->executeSQL(
        "SELECT c.id, c.inicio, u.nombre AS cliente, u.correo,
                s.nombre AS servicio, sede.nombre AS sucursal
         FROM cita AS c
         INNER JOIN usuario AS u ON u.id = c.cliente_id
         INNER JOIN servicio AS s ON s.id = c.servicio_id
         INNER JOIN sucursal AS sede ON sede.id = c.sucursal_id
         INNER JOIN estado_cita AS e ON e.id = c.estado_id
         LEFT JOIN recordatorio_cita AS r
           ON r.cita_id = c.id AND r.inicio_notificado = c.inicio
         WHERE c.inicio >= ? AND c.inicio < ?
           AND e.nombre IN ('Pendiente', 'Confirmada', 'Reprogramada')
           AND r.cita_id IS NULL
         ORDER BY c.inicio, c.id",
        [
            $manana->format('Y-m-d H:i:s'),
            $manana->modify('+1 day')->format('Y-m-d H:i:s'),
        ],
        'ss'
    );

    echo 'Fecha de citas: ' . $manana->format('d/m/Y')
        . ' | Por notificar: ' . count($citas) . PHP_EOL;

    foreach ($citas as $cita) {
        $id = (int) $cita['id'];

        if ($soloPrueba) {
            echo "[PRUEBA] Cita $id | {$cita['inicio']}" . PHP_EOL;
            continue;
        }

        try {
            FacturaCorreo::enviarRecordatorio($cita);

            $db->executeWrite(
                'INSERT INTO recordatorio_cita
                    (cita_id, inicio_notificado, enviado_en)
                 VALUES (?, ?, ?)',
                [
                    $id,
                    $cita['inicio'],
                    (new DateTimeImmutable('now', $zona))->format('Y-m-d H:i:s'),
                ],
                'iss'
            );

            echo "[ENVIADO] Cita $id" . PHP_EOL;
        } catch (Throwable $error) {
            $fallos++;
            fwrite(STDERR, "[ERROR] Cita $id: {$error->getMessage()}" . PHP_EOL);
        }
    }
} catch (Throwable $error) {
    fwrite(STDERR, '[ERROR] ' . $error->getMessage() . PHP_EOL);
    exit(1);
}

exit($fallos > 0 ? 1 : 0);