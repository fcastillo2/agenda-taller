<?php

use Dompdf\Dompdf;

final class FacturaPdf
{
    public static function generar(array $factura): string
    {
        $escapar = static fn($valor): string =>
        htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $moneda = static fn($valor): string =>
        'CRC ' . number_format((float) $valor, 2, '.', ',');

        $titulo = $factura['estado'] === 'Completada' ? 'Factura' : 'Proforma';
        $numero = $escapar($factura['numero']);
        $sucursal = $escapar($factura['sucursal_nombre']);
        $cliente = $escapar($factura['cliente_nombre']);
        $fecha = $escapar($factura['fecha_completada'] ?? $factura['fecha']);
        $reserva = $escapar($factura['cita_id'] ?? 'Sin reserva asociada');

        $filas = '';

        foreach ($factura['detalles'] as $linea) {
            $filas .= '<tr>'
                . '<td>' . $escapar($linea['descripcion']) . '</td>'
                . '<td>' . $escapar($linea['cantidad']) . '</td>'
                . '<td>' . $moneda($linea['precio_unitario']) . '</td>'
                . '<td>' . $moneda($linea['subtotal']) . '</td>'
                . '<td>' . $moneda($linea['impuesto']) . '</td>'
                . '<td>' . $moneda($linea['total']) . '</td>'
                . '</tr>';
        }

        $subtotal = $moneda($factura['subtotal']);
        $impuesto = $moneda($factura['impuesto']);
        $total = $moneda($factura['total']);

        $html = <<<HTML
        <!doctype html>
        <html lang="es">
        <head>
          <meta charset="UTF-8">
          <style>
            body { font: 11pt "DejaVu Sans", sans-serif; color: #1f2937; }
            h1 { color: #183454; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border-bottom: 1px solid #ccd3db; padding: 7px; text-align: right; }
            th { background: #183454; color: white; }
            th:first-child, td:first-child { text-align: left; }
            .totales { text-align: right; }
          </style>
        </head>
        <body>
          <h1>{$titulo} {$numero}</h1>
          <p><strong>Taller Castillo · {$sucursal}</strong></p>
          <p>Cliente: {$cliente}<br>Fecha: {$fecha}<br>Reserva: {$reserva}</p>

          <table>
            <thead>
              <tr><th>Descripción</th><th>Cant.</th><th>Precio</th>
                  <th>Subtotal</th><th>Impuesto</th><th>Total</th></tr>
            </thead>
            <tbody>{$filas}</tbody>
          </table>

          <p class="totales">
            Subtotal: {$subtotal}<br>
            Impuesto: {$impuesto}<br>
            <strong>Total: {$total}</strong>
          </p>
        </body>
        </html>
        HTML;

        $pdf = new Dompdf();
        $pdf->setPaper('A4');
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->render();

        return $pdf->output();
    }

    public static function descargar(array $factura): void
    {
        $pdf = self::generar($factura);
        $tipo = $factura['estado'] === 'Completada' ? 'factura' : 'proforma';
        $nombre = $tipo . '-' . (int) $factura['id'] . '.pdf';

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $nombre . '"');
        header('Cache-Control: private, no-store');

        echo $pdf;
    }
}
