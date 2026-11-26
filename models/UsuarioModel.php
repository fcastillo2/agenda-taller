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
}
