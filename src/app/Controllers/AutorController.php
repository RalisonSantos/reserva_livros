<?php

namespace App\Controllers;

use App\Models\Autor;

class AutorController
{
    private Autor $autor;

    public function __construct(Autor $autor)
    {
        $this->autor = $autor;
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

        $autores = $this->autor->listar();

        echo $twig->render("autores/index.twig", [
            "autores" => $autores,
            "csrf_token" => $_SESSION["csrf_token"]
        ]);
    }

    public function formularioCadastro(): void
    {
        global $twig;

        $this->gerarToken();

        echo $twig->render("autores/cadastrar.twig", [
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
        $biografia = trim($_POST["biografia"] ?? "");

        try {
            $this->autor->cadastrar(
                $nome,
                $biografia !== "" ? $biografia : null
            );

            header("Location: " . BASE_URL . "/autores");
            exit;

        } catch (\InvalidArgumentException $erro) {
            $this->gerarToken();

            echo $twig->render("autores/cadastrar.twig", [
                "csrf_token" => $_SESSION["csrf_token"],
                "erro" => $erro->getMessage()
            ]);
        }
    }

    public function formularioEdicao(): void
    {
        global $twig;

        $id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

        if (!$id || !$autor = $this->autor->buscar($id)) {
            http_response_code(404);
            exit("Autor não encontrado.");
        }

        $this->gerarToken();

        echo $twig->render("autores/editar.twig", [
            "autor" => $autor,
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
        $biografia = trim($_POST["biografia"] ?? "");

        if (!$id) {
            http_response_code(422);
            exit("ID de autor inválido.");
        }

        try {
            $this->autor->editar(
                $id,
                $nome,
                $biografia !== "" ? $biografia : null
            );

            header("Location: " . BASE_URL . "/autores");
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
            exit("ID de autor inválido.");
        }

        try {
            $this->autor->excluir($id);

            header("Location: " . BASE_URL . "/autores");
            exit;

        } catch (\PDOException $erro) {
            http_response_code(409);
            exit("Não foi possível excluir este autor. Verifique se existem livros vinculados a ele.");
        }
    }
}
?>