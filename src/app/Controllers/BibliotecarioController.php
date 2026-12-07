<?php

namespace App\Controllers;

use App\Models\Bibliotecario;

class BibliotecarioController
{
    private Bibliotecario $bibliotecario;

    public function __construct(Bibliotecario $bibliotecario)
    {
        $this->bibliotecario = $bibliotecario;
    }

    public function formularioCadastro(): void
    {
        global $twig;

        $quantidade = $this->bibliotecario->contar();

        if (
            $quantidade > 0 &&
            !isset($_SESSION["bibliotecario_id"])
        ) {
            http_response_code(403);
            exit("Somente um bibliotecário autenticado pode cadastrar outros.");
        }

        if (empty($_SESSION["csrf_token"])) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }
        $mensagem = $_SESSION["flash_success"] ?? null;
        unset($_SESSION["flash_success"]);
        echo $twig->render("bibliotecarios/cadastrar.twig", [
            "csrf_token" => $_SESSION["csrf_token"],
            "mensagem" => $mensagem
        ]);
    }

    public function cadastrar(): void
    {
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            http_response_code(405);
            exit("Método não permitido.");
        }

        // Verifica o token CSRF
        $token = $_POST["csrf_token"] ?? "";

        if (
            empty($_SESSION["csrf_token"]) ||
            !hash_equals($_SESSION["csrf_token"], $token)
        ) {
            http_response_code(403);
            exit("Token de segurança inválido.");
        }

        // Recupera os dados
        $nome = trim($_POST["nome"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $senha = $_POST["senha"] ?? "";
        $confirmarSenha = $_POST["confirmar_senha"] ?? "";

        // Valida os campos
        if ($nome === "" || $email === "" || $senha === "") {
            exit("Preencha todos os campos.");
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            exit("Informe um e-mail válido.");
        }

        if (strlen($senha) < 8) {
            exit("A senha precisa ter pelo menos 8 caracteres.");
        }

        if ($senha !== $confirmarSenha) {
            exit("As senhas não coincidem.");
        }

        try {
            $autenticado = isset($_SESSION["bibliotecario_id"]);
            //o que mudou O Controller verifica se existe um bibliotecário autenticado e informa isso ao Model.
            $this->bibliotecario->cadastrarComControle(
                $nome,
                $email,
                $senha,
                $autenticado
            );

            unset($_SESSION["csrf_token"]);

            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

            $_SESSION["flash_success"] = "Bibliotecário cadastrado com sucesso!";

            // Se for o primeiro bibliotecário, encaminha para o login.
            if (!$autenticado) {
                header("Location: " . BASE_URL . "/bibliotecarios/login");
                exit;
            }

            // Se já estiver autenticado, retorna ao cadastro.
            header("Location: " . BASE_URL . "/bibliotecarios/cadastrar");
            exit;

        } catch (\PDOException $erro) {
            if ($erro->getCode() === "23000") {
                http_response_code(409);
                exit("Este e-mail já está cadastrado.");
            }

            error_log($erro->getMessage());
            http_response_code(500);
            exit("Não foi possível cadastrar o bibliotecário.");

        } catch (\RuntimeException $erro) {
            http_response_code(403);
            exit($erro->getMessage());
        }
    }


    public function formularioLogin(): void
    {
        global $twig;

        if (isset($_SESSION["bibliotecario_id"])) {
            header("Location: " . BASE_URL . "/painel");
            exit;
        }

        if (empty($_SESSION["csrf_token"])) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }

        $mensagem = $_SESSION["flash_success"] ?? null;
        unset($_SESSION["flash_success"]);

        echo $twig->render("bibliotecarios/login.twig", [
            "csrf_token" => $_SESSION["csrf_token"],
            "erro" => "E-mail ou senha incorretos.",
            "mensagem" => null
        ]);
    }

    public function login(): void
    {
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            http_response_code(405);
            exit("Método não permitido.");
        }

        $token = $_POST["csrf_token"] ?? "";

        if (
            empty($_SESSION["csrf_token"]) ||
            !hash_equals($_SESSION["csrf_token"], $token)
        ) {
            http_response_code(403);
            exit("Token de segurança inválido.");
        }

        $email = trim($_POST["email"] ?? "");
        $senha = $_POST["senha"] ?? "";

        if ($email === "" || $senha === "") {
            http_response_code(422);
            exit("Preencha todos os campos.");
        }

        if ($this->bibliotecario->login($email, $senha)) {
            unset($_SESSION["csrf_token"]);

            header("Location: " . BASE_URL . "/painel");
            exit;
        }

        global $twig;

        echo $twig->render("bibliotecarios/login.twig", [
            "csrf_token" => $_SESSION["csrf_token"],
            "erro" => "E-mail ou senha incorretos.",
            "mensagem" => null
        ]);
    }


    public function formularioPerfil(): void
    {
        global $twig;

        $id = $_SESSION["bibliotecario_id"] ?? null;

        $dados = $this->bibliotecario->buscarPorId($id);

        if (!$dados) {
            http_response_code(404);
            exit("Bibliotecário não encontrado.");
        }

        if (empty($_SESSION["csrf_token"])) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }

        $mensagem = $_SESSION["flash_success"] ?? null;
        unset($_SESSION["flash_success"]);

        echo $twig->render("bibliotecarios/perfil.twig", [
            "bibliotecario" => $dados,
            "csrf_token" => $_SESSION["csrf_token"],
            "mensagem" => $mensagem,
            "erro" => null
        ]);
    }

    public function atualizarPerfil(): void
    {
        global $twig;

        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            http_response_code(405);
            exit("Método não permitido.");
        }

        $token = $_POST["csrf_token"] ?? "";

        if (
            empty($_SESSION["csrf_token"]) ||
            !hash_equals($_SESSION["csrf_token"], $token)
        ) {
            http_response_code(403);
            exit("Token de segurança inválido.");
        }

        $id = $_SESSION["bibliotecario_id"];
        $nome = trim($_POST["nome"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $senha = $_POST["senha"] ?? "";

        $dados = [
            "id" => $id,
            "nome" => $nome,
            "email" => $email
        ];

        $erro = null;

        if ($nome === "" || $email === "") {
            $erro = "Preencha o nome e o e-mail.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erro = "Informe um e-mail válido.";
        } elseif ($senha !== "" && strlen($senha) < 8) {
            $erro = "A nova senha precisa ter pelo menos 8 caracteres.";
        }

        if ($erro !== null) {
            echo $twig->render("bibliotecarios/perfil.twig", [
                "bibliotecario" => $dados,
                "csrf_token" => $_SESSION["csrf_token"],
                "erro" => $erro,
                "mensagem" => null
            ]);
            return;
        }

        try {
            $this->bibliotecario->atualizar($id, $nome, $email, $senha);

            $_SESSION["bibliotecario_nome"] = $nome;

            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

            $_SESSION["flash_success"] = "Perfil atualizado com sucesso!";

            header("Location: " . BASE_URL . "/bibliotecarios/perfil");
            exit;

        } catch (\PDOException $erro) {
            if ($erro->getCode() === "23000") {
                $mensagemErro = "Este e-mail já está cadastrado.";
            } else {
                error_log($erro->getMessage());
                $mensagemErro = "Não foi possível atualizar o perfil.";
            }

            echo $twig->render("bibliotecarios/perfil.twig", [
                "bibliotecario" => $dados,
                "csrf_token" => $_SESSION["csrf_token"],
                "mensagem" => null,
                "erro" => $mensagemErro
            ]);
        }
    }


    public function excluirConta(): void
    {
        global $twig;

        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            http_response_code(405);
            exit("Método não permitido.");
        }

        $token = $_POST["csrf_token"] ?? "";

        if (
            empty($_SESSION["csrf_token"]) ||
            !hash_equals($_SESSION["csrf_token"], $token)
        ) {
            http_response_code(403);
            exit("Token de segurança inválido.");
        }

        $id = (int) $_SESSION["bibliotecario_id"];
        $senha = $_POST["senha_atual"] ?? "";

        try {
            $desativado = $this->bibliotecario->excluirPropriaConta(
                $id,
                $senha
            );

            if (!$desativado) {
                throw new \RuntimeException(
                    "Não foi possível desativar sua conta."
                );
            }

            unset(
                $_SESSION["bibliotecario_id"],
                $_SESSION["bibliotecario_nome"],
                $_SESSION["csrf_token"]
            );

            $_SESSION["flash_success"] = "Sua conta foi desativada com sucesso.";

            header("Location: " . BASE_URL . "/bibliotecarios/login");
            exit;

        } catch (\PDOException $erro) {
            error_log($erro->getMessage());
            $mensagemErro = "Ocorreu um erro ao desativar sua conta.";

        } catch (\InvalidArgumentException | \RuntimeException $erro) {
            $mensagemErro = $erro->getMessage();
        }

        $dados = $this->bibliotecario->buscarPorId($id);

        echo $twig->render("bibliotecarios/perfil.twig", [
            "bibliotecario" => $dados,
            "csrf_token" => $_SESSION["csrf_token"],
            "mensagem" => null,
            "erro" => $mensagemErro
        ]);
    }

    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                "",
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        session_destroy();

        header("Location: " . BASE_URL . "/bibliotecarios/login");
        exit;
    }
}
