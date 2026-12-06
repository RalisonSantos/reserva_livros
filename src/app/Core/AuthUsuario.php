<?php

namespace App\Core;

class AuthUsuario
{
    public static function verificar(): void
    {
        if (!isset($_SESSION["usuario_id"])) {
            header("Location: " . BASE_URL . "/usuarios/login");
            exit;
        }
    }

    public static function autenticado(): bool
    {
        return isset($_SESSION["usuario_id"]);
    }
}
?>