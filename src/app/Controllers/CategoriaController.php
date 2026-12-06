<?php

namespace App\Controllers;

use App\Models\Categoria;

class CategoriaController
{
    private Categoria $categoria;

    public function __construct(Categoria $categoria)
    {
        $this->categoria = $categoria;
    }

    private function gerarToken(): void
    {
        if (empty($_SESSION["csrf_token"])) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }
    }

    public function listar(): void
    {
        global $twig;

        $this->gerarToken();

        $categorias = $this->categoria->listar();

        echo $twig->render("categorias/index.twig", [
            "categorias" => $categorias,
            "csrf_token" => $_SESSION["csrf_token"]
        ]);
    }

    public function formularioCadastro(): void
    {
        global $twig;

        $this->gerarToken();

        echo $twig->render("categorias/cadastrar.twig", [
            "csrf_token" => $_SESSION["csrf_token"]
        ]);
    }

    public function cadastrar(): void
    {
        global $twig;

        $token = $_POST["csrf_token"] ?? "";

        if (
            empty($_SESSION["csrf_token"]) ||
            !hash_equals($_SESSION["csrf_token"], $token)
        ) {
            http_response_code(403);
            exit("Token de segurança inválido.");
        }

        $nome = trim($_POST["nome"] ?? "");
        $descricao = trim($_POST["descricao"] ?? "");

        try {
            $this->categoria->cadastrar(
                $nome,
                $descricao !== "" ? $descricao : null
            );

            header("Location: " . BASE_URL . "/categorias");
            exit;

        } catch (\InvalidArgumentException $erro) {
            echo $twig->render("categorias/cadastrar.twig", [
                "csrf_token" => $_SESSION["csrf_token"],
                "erro" => $erro->getMessage()
            ]);
        }
    }

    public function formularioEdicao(): void
    {
        global $twig;

        $id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

        if (!$id || !$categoria = $this->categoria->buscar($id)) {
            http_response_code(404);
            exit("Categoria não encontrada.");
        }

        $this->gerarToken();

        echo $twig->render("categorias/editar.twig", [
            "categoria" => $categoria,
            "csrf_token" => $_SESSION["csrf_token"]
        ]);
    }

    public function editar(): void
    {
        $token = $_POST["csrf_token"] ?? "";

        if (
            empty($_SESSION["csrf_token"]) ||
            !hash_equals($_SESSION["csrf_token"], $token)
        ) {
            http_response_code(403);
            exit("Token de segurança inválido.");
        }

        $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
        $nome = trim($_POST["nome"] ?? "");
        $descricao = trim($_POST["descricao"] ?? "");

        if (!$id) {
            http_response_code(422);
            exit("ID de categoria inválido.");
        }

        try {
            $this->categoria->editar(
                $id,
                $nome,
                $descricao !== "" ? $descricao : null
            );

            header("Location: " . BASE_URL . "/categorias");
            exit;

        } catch (\InvalidArgumentException $erro) {
            http_response_code(422);
            exit($erro->getMessage());
        }
    }

    public function excluir(): void
    {
        $token = $_POST["csrf_token"] ?? "";

        if (
            empty($_SESSION["csrf_token"]) ||
            !hash_equals($_SESSION["csrf_token"], $token)
        ) {
            http_response_code(403);
            exit("Token de segurança inválido.");
        }

        $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

        if (!$id) {
            http_response_code(422);
            exit("ID de categoria inválido.");
        }

        try {
            $this->categoria->excluir($id);

            header("Location: " . BASE_URL . "/categorias");
            exit;

        } catch (\PDOException $erro) {
            http_response_code(409);
            exit("Não foi possível excluir esta categoria. Verifique se existem livros vinculados a ela.");
        }
    }
    public function consultar(): void
    {
        global $twig;

        $categorias = $this->categoria->listar();

        echo $twig->render("categorias/consultar.twig", [
            "categorias" => $categorias
        ]);
    }
}
?>