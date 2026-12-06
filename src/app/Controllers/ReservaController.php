<?php

namespace App\Controllers;

use App\Models\Reserva;

class ReservaController
{
    private Reserva $reserva;

    public function __construct(Reserva $reserva)
    {
        $this->reserva = $reserva;
    }

    public function minhasReservas(): void
    {
        global $twig;

        if (empty($_SESSION["csrf_reserva_token"])) {
            $_SESSION["csrf_reserva_token"] = bin2hex(random_bytes(32));
        }

        $usuarioId = (int) $_SESSION["usuario_id"];

        $reservas = $this->reserva->listarPorUsuario($usuarioId);

        echo $twig->render("reservas/minhas.twig", [
            "reservas" => $reservas,
            "csrf_token" => $_SESSION["csrf_reserva_token"],
            "usuario_nome" => $_SESSION["usuario_nome"]
        ]);
    }

    public function solicitar(): void
    {
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            http_response_code(405);
            exit("Método não permitido.");
        }

        $token = $_POST["csrf_token"] ?? "";

        if (
            empty($_SESSION["csrf_reserva_token"]) ||
            !hash_equals($_SESSION["csrf_reserva_token"], $token)
        ) {
            http_response_code(403);
            exit("Token de segurança inválido.");
        }

        $livroId = filter_input(INPUT_POST, "livro_id", FILTER_VALIDATE_INT);

        if (!$livroId || $livroId <= 0) {
            http_response_code(422);
            exit("Livro inválido.");
        }

        $usuarioId = (int) $_SESSION["usuario_id"];

        global $twig;

        try {
            $this->reserva->cadastrar($usuarioId, $livroId);

            $mensagem = "Solicitação enviada! Aguarde a aprovação do bibliotecário.";
            $erro = null;

        } catch (\RuntimeException $excecao) {
            $mensagem = null;
            $erro = $excecao->getMessage();
        }

        $reservas = $this->reserva->listarPorUsuario($usuarioId);

        echo $twig->render("reservas/minhas.twig", [
            "reservas" => $reservas,
            "mensagem" => $mensagem,
            "erro" => $erro,
            "csrf_token" => $_SESSION["csrf_reserva_token"],
            "usuario_nome" => $_SESSION["usuario_nome"]
        ]);
    }

    public function listarTodas(): void
    {
        global $twig;

        if (empty($_SESSION["csrf_admin_reserva_token"])) {
            $_SESSION["csrf_admin_reserva_token"] = bin2hex(random_bytes(32));
        }

        $reservas = $this->reserva->listarTodas();

        echo $twig->render("reservas/gerenciar.twig", [
            "reservas" => $reservas,
            "csrf_token" => $_SESSION["csrf_admin_reserva_token"]
        ]);
    }

    public function aprovar(): void
    {
        $this->validarTokenAdmin();

        $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

        $localRetirada = trim($_POST["local_retirada"] ?? "");
        $dataRetirada = trim($_POST["data_retirada"] ?? "");

        if (
            !$id ||
            $localRetirada === "" ||
            $dataRetirada === ""
        ) {
            http_response_code(422);
            exit("Preencha todos os campos corretamente.");
        }

        try {
            $resultado = $this->reserva->aprovar(
                $id,
                $localRetirada,
                $dataRetirada
            );

            if (!$resultado) {
                http_response_code(422);
                exit("Não foi possível aprovar esta reserva.");
            }

        } catch (\InvalidArgumentException | \RuntimeException $e) {
            http_response_code(422);
            exit($e->getMessage());
        }

        header("Location: " . BASE_URL . "/reservas/gerenciar");
        exit;
    }

    public function recusar(): void
    {
        $this->validarTokenAdmin();

        $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

        if (!$id || !$this->reserva->recusar($id)) {
            http_response_code(422);
            exit("Não foi possível recusar esta reserva.");
        }

        header("Location: " . BASE_URL . "/reservas/gerenciar");
        exit;
    }

    // Cancelar uma reserva pendente ou aprovada
    public function cancelar(): void
    {
        $this->validarTokenAdmin();

        $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            http_response_code(422);
            exit("Reserva inválida.");
        }

        try {
            $resultado = $this->reserva->cancelar($id);

            if (!$resultado) {
                http_response_code(422);
                exit("Não foi possível cancelar esta reserva.");
            }

        } catch (\RuntimeException $e) {
            http_response_code(422);
            exit($e->getMessage());
        }

        header("Location: " . BASE_URL . "/reservas/gerenciar");
        exit;
    }

    private function validarTokenAdmin(): void
    {
        $token = $_POST["csrf_token"] ?? "";

        if (
            empty($_SESSION["csrf_admin_reserva_token"]) ||
            !hash_equals($_SESSION["csrf_admin_reserva_token"], $token)
        ) {
            http_response_code(403);
            exit("Token de segurança inválido.");
        }
    }
}

?>