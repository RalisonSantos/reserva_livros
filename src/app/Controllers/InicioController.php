<?php

namespace App\Controllers;

use App\Models\Livro;
use App\Models\Avaliacao;
use Twig\Environment;
use App\Core\Auth;
use App\Core\AuthUsuario;

class InicioController
{
    private Livro $livro;
    private Avaliacao $avaliacao;
    private Environment $twig;

    public function __construct(
        Livro $livro,
        Avaliacao $avaliacao,
        Environment $twig
    ) {
        $this->livro = $livro;
        $this->avaliacao = $avaliacao;
        $this->twig = $twig;
    }

    public function index(): void
    {
        $livros = $this->livro->listar();
        $avaliacoes = $this->avaliacao->listarRecentes(6);

        echo $this->twig->render("inicio.twig", [
            "livros" => array_slice($livros, 0, 6),
            "livros_avaliacao" => $livros,
            "avaliacoes" => $avaliacoes,
            "usuario_autenticado" => AuthUsuario::autenticado(),
            "bibliotecario_autenticado" => Auth::autenticado(),
            "sucesso_avaliacao" => $_SESSION["sucesso_avaliacao"] ?? null,
            "erro_avaliacao" => $_SESSION["erro_avaliacao"] ?? null
        ]);

        unset($_SESSION["sucesso_avaliacao"], $_SESSION["erro_avaliacao"]);
    }
}
?>