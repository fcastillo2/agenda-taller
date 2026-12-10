<?php

class UsuarioModel
{
    private MySqlConnect $enlace;

    public function __construct()
    {
        $this->enlace = new MySqlConnect();
    }

    public function buscarParaLogin(string $correo): ?array
    {
        $filas = $this->enlace->executeSQL(
            'SELECT u.id, u.nombre, u.correo, u.contrasena_hash,
                    u.sucursal_id, r.nombre AS rol
             FROM usuario AS u
             INNER JOIN rol AS r ON r.id = u.rol_id
             WHERE u.correo = ?
             LIMIT 1',
            [$correo],
            's'
        );

        return $filas[0] ?? null;
    }

    public function buscarParaSesion(int $id): ?array
    {
        $filas = $this->enlace->executeSQL(
            'SELECT u.id, u.nombre, u.sucursal_id, r.nombre AS rol
         FROM usuario AS u
         INNER JOIN rol AS r ON r.id = u.rol_id
         WHERE u.id = ?
         LIMIT 1',
            [$id],
            'i'
        );

        return $filas[0] ?? null;
    }

    public function registrarUsuario(array $datos, string $hash, string $rol): void
    {
        $resultado = $this->enlace->executeWrite(
            "INSERT INTO usuario (
            rol_id, sucursal_id, nombre, telefono, correo,
            direccion_exacta, fecha_nacimiento, contrasena_hash
         )
         SELECT id, NULL, ?, ?, ?, ?, ?, ?
         FROM rol
         WHERE nombre = ?",
            [
                $datos['nombre'],
                $datos['telefono'],
                $datos['correo'],
                $datos['direccion_exacta'],
                $datos['fecha_nacimiento'],
                $hash,
                $rol,
            ],
            'sssssss'
        );

        if ($resultado['filas_afectadas'] !== 1) {
            throw new RuntimeException('No se pudo asignar el rol solicitado');
        }
    }

    public function listarParaAdministracion(): array
    {
        return $this->enlace->executeSQL(
            'SELECT u.id, u.nombre, u.correo, u.telefono,
                r.nombre AS rol, s.nombre AS sucursal
         FROM usuario AS u
         INNER JOIN rol AS r ON r.id = u.rol_id
         LEFT JOIN sucursal AS s ON s.id = u.sucursal_id
         ORDER BY u.nombre, u.id'
        );
    }

    public function cambiarRolAdministrado(int $usuarioId, string $rol): bool
    {
        $resultado = $this->enlace->executeWrite(
            "UPDATE usuario AS u
         INNER JOIN rol AS actual ON actual.id = u.rol_id
         INNER JOIN rol AS nuevo ON nuevo.nombre = ?
         SET u.sucursal_id = CASE
                 WHEN nuevo.nombre = 'Cliente' THEN NULL
                 ELSE u.sucursal_id
             END,
             u.rol_id = nuevo.id
         WHERE u.id = ?
           AND actual.nombre IN ('Cliente', 'Encargado')
           AND nuevo.nombre IN ('Cliente', 'Encargado')
           AND actual.id <> nuevo.id",
            [$rol, $usuarioId],
            'si'
        );

        return $resultado['filas_afectadas'] === 1;
    }
}
