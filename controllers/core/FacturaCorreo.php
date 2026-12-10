<?php

use PHPMailer\PHPMailer\PHPMailer;

final class FacturaCorreo
{
    public static function enviar(array $factura): void
    {
        $correo = self::prepararCorreo();

        $correo->addAddress($factura['cliente_correo']);
        $correo->Subject = 'Factura ' . $factura['numero'] . ' — Taller Castillo';
        $correo->Body = 'Adjuntamos el comprobante de su factura. Gracias por su visita.';
        $correo->addStringAttachment(
            FacturaPdf::generar($factura),
            'factura-' . (int) $factura['id'] . '.pdf',
            'base64',
            'application/pdf'
        );
        $correo->send();
    }

    private static function prepararCorreo(): PHPMailer
    {
        $host = getenv('TALLER_SMTP_HOST');
        $usuario = getenv('TALLER_SMTP_USUARIO');
        $clave = getenv('TALLER_SMTP_CLAVE');

        if (!$host || !$usuario || !$clave) {
            throw new RuntimeException('Falta configurar el SMTP del taller.');
        }

        $correo = new PHPMailer(true);
        $correo->isSMTP();
        $correo->Host = $host;
        $correo->SMTPAuth = true;
        $correo->Username = $usuario;
        $correo->Password = $clave;
        $correo->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $correo->Port = 587;
        $correo->CharSet = 'UTF-8';
        $correo->Timeout = 20;
        $correo->setFrom($usuario, 'Taller Castillo');

        return $correo;
    }

    public static function enviarRecordatorio(array $cita): void
    {
        $correo = self::prepararCorreo();
        $correo->addAddress($cita['correo'], $cita['cliente']);
        $correo->Subject = 'Recordatorio de tu reserva — Taller Castillo';

        $inicio = new DateTimeImmutable(
            $cita['inicio'],
            new DateTimeZone('America/Costa_Rica')
        );

        $correo->Body = sprintf(
            "Hola, %s.\n\nTe recordamos tu reserva para mañana:\n\n"
                . "Servicio: %s\nSucursal: %s\nFecha: %s\nHora: %s\n\n"
                . "Puedes consultar el detalle ingresando al sistema de Taller Castillo.",
            $cita['cliente'],
            $cita['servicio'],
            $cita['sucursal'],
            $inicio->format('d/m/Y'),
            $inicio->format('H:i')
        );

        $correo->send();
    }
}
