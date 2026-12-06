<?php

namespace App\Controllers;

use App\Core\Auth;

class PainelController
{
    public function index(): void
    {
        Auth::verificar();

        global $twig;

        echo $twig->render("bibliotecarios/painel.twig", [
            "nome" => $_SESSION["bibliotecario_nome"]
        ]);
    }
}