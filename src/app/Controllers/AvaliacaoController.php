<?php

namespace App\Controllers;

use App\Models\Avaliacao;
use App\Models\Emprestimo;

class AvaliacaoController
{
    private Avaliacao $avaliacao;
    private Emprestimo $emprestimo;

    public function __construct(
        Avaliacao $avaliacao,
        Emprestimo $emprestimo
    ) {
        $this->avaliacao = $avaliacao;
        $this->emprestimo = $emprestimo;
    }

    // Exibir livros disponíveis para avaliação
    public function listar(): void
    {
        global $twig;

        $usuarioId = (int) $_SESSION["usuario_id"];

        if (empty($_SESSION["csrf_usuario_token"])) {
            $_SESSION["csrf_usuario_token"] = bin2hex(random_bytes(32));
        }

        $livros = $this->emprestimo->listarLivrosParaAvaliacao($usuarioId);

        echo $twig->render("usuarios/avaliacoes/minhas.twig", [
            "livros" => $livros,
            "csrf_token" => $_SESSION["csrf_usuario_token"],
            "sucesso" => $_SESSION["sucesso_avaliacao"] ?? null,
            "erro" => $_SESSION["erro_avaliacao"] ?? null
        ]);

        unset(
            $_SESSION["sucesso_avaliacao"],
            $_SESSION["erro_avaliacao"]
        );
    }

    // Cadastrar avaliação
    public function cadastrar(): void
    {
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            http_response_code(405);
            exit("Método não permitido.");
        }

        $token = $_POST["csrf_token"] ?? "";

        if (
            empty($_SESSION["csrf_usuario_token"]) ||
            !hash_equals($_SESSION["csrf_usuario_token"], $token)
        ) {
            http_response_code(403);
            exit("Token de segurança inválido.");
        }

        $usuarioId = (int) $_SESSION["usuario_id"];
        $livroId = (int) ($_POST["livro_id"] ?? 0);
        $nota = (int) ($_POST["nota"] ?? 0);
        $comentario = trim($_POST["comentario"] ?? "");

        try {
            if ($livroId <= 0 || $nota < 1 || $nota > 5) {
                throw new \InvalidArgumentException(
                    "Preencha os dados corretamente."
                );
            }

            $this->avaliacao->cadastrar(
                $usuarioId,
                $livroId,
                $nota,
                $comentario !== "" ? $comentario : null
            );

            $_SESSION["sucesso_avaliacao"] =
                "Avaliação enviada com sucesso!";

        } catch (\InvalidArgumentException | \RuntimeException $e) {
            $_SESSION["erro_avaliacao"] = $e->getMessage();

        } catch (\Throwable $e) {
            error_log($e->getMessage());

            $_SESSION["erro_avaliacao"] =
                "Não foi possível enviar sua avaliação.";
        }

        header("Location: " . BASE_URL . "/usuarios/avaliacoes/minhas");
        exit;
    }

    // Excluir avaliação do próprio aluno
    public function excluir(): void
    {
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            http_response_code(405);
            exit("Método não permitido.");
        }

        $token = $_POST["csrf_token"] ?? "";

        if (
            empty($_SESSION["csrf_usuario_token"]) ||
            !hash_equals($_SESSION["csrf_usuario_token"], $token)
        ) {
            http_response_code(403);
            exit("Token de segurança inválido.");
        }

        $usuarioId = (int) $_SESSION["usuario_id"];
        $avaliacaoId = (int) ($_POST["avaliacao_id"] ?? 0);

        try {
            if ($avaliacaoId <= 0) {
                throw new \InvalidArgumentException(
                    "Avaliação inválida."
                );
            }

            $excluida = $this->avaliacao->excluir(
                $avaliacaoId,
                $usuarioId
            );

            if (!$excluida) {
                throw new \RuntimeException(
                    "Não foi possível excluir essa avaliação."
                );
            }

            $_SESSION["sucesso_avaliacao"] =
                "Avaliação excluída com sucesso!";

        } catch (\PDOException $e) {
            error_log($e->getMessage());

            $_SESSION["erro_avaliacao"] =
                "Ocorreu um erro ao excluir a avaliação.";

        } catch (\InvalidArgumentException | \RuntimeException $e) {
            $_SESSION["erro_avaliacao"] = $e->getMessage();

        } catch (\Throwable $e) {
            error_log($e->getMessage());

            $_SESSION["erro_avaliacao"] =
                "Ocorreu um erro ao excluir a avaliação.";
        }

        header("Location: " . BASE_URL . "/usuarios/avaliacoes/minhas");
        exit;
    }
}
?>