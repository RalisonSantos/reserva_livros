<?php

namespace App\Controllers;

use App\Models\Emprestimo;
use App\Models\Reserva;

class EmprestimoController
{
    private Emprestimo $emprestimo;
    private Reserva $reserva;

    public function __construct(Emprestimo $emprestimo, Reserva $reserva)
    {
        $this->emprestimo = $emprestimo;
        $this->reserva = $reserva;
    }

    public function listar(): void
    {
        global $twig;

        if (empty($_SESSION["csrf_emprestimo_token"])) {
            $_SESSION["csrf_emprestimo_token"] = bin2hex(random_bytes(32));
        }

        $reservas = $this->reserva->listarAprovadas();
        $emprestimos = $this->emprestimo->listarTodos();

        echo $twig->render("emprestimos/gerenciar.twig", [
            "reservas" => $reservas,
            "emprestimos" => $emprestimos,
            "csrf_token" => $_SESSION["csrf_emprestimo_token"]
        ]);
    }

    public function retirar(): void
    {
        $this->validarToken();

        $reservaId = filter_input(INPUT_POST, "reserva_id", FILTER_VALIDATE_INT);
        $dias = filter_input(INPUT_POST, "dias_emprestimo", FILTER_VALIDATE_INT);

        if (!$reservaId || $reservaId <= 0) {
            http_response_code(422);
            exit("Reserva inválida.");
        }

        if ($dias === false || $dias === null) {
            $dias = 7;
        }

        try {
            $this->emprestimo->registrarRetirada($reservaId, $dias);
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            http_response_code(422);
            exit($e->getMessage());
        }

        header("Location: " . BASE_URL . "/emprestimos/gerenciar");
        exit;
    }

    public function devolver(): void
    {
        $this->validarToken();

        $emprestimoId = filter_input(INPUT_POST, "emprestimo_id", FILTER_VALIDATE_INT);

        if (!$emprestimoId || $emprestimoId <= 0) {
            http_response_code(422);
            exit("Empréstimo inválido.");
        }

        try {
            $this->emprestimo->registrarDevolucao($emprestimoId);
        } catch (\RuntimeException $e) {
            http_response_code(422);
            exit($e->getMessage());
        }

        header("Location: " . BASE_URL . "/emprestimos/gerenciar");
        exit;
    }

    private function validarToken(): void
    {
        $token = $_POST["csrf_token"] ?? "";

        if (
            empty($_SESSION["csrf_emprestimo_token"]) ||
            !hash_equals($_SESSION["csrf_emprestimo_token"], $token)
        ) {
            http_response_code(403);
            exit("Token de segurança inválido.");
        }
    }
}
?>