<?php

namespace App\Core;

class Auth
{
    public static function verificar(): void
    {
        if (!isset($_SESSION["bibliotecario_id"])) {
            header("Location: " . BASE_URL . "/bibliotecarios/login");
            exit;
        }
    }

    public static function autenticado(): bool
    {
        return isset($_SESSION["bibliotecario_id"]);
    }
}