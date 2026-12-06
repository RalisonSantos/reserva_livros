<?php

namespace App\Controllers;

use App\Models\Usuario;
use PDOException;

class UsuarioController
{
    private Usuario $usuario;

    public function __construct(Usuario $usuario)
    {
        $this->usuario = $usuario;
    }

    public function formularioCadastro(): void
    {
        global $twig;

        if (isset($_SESSION["usuario_id"])) {
            header("Location: " . BASE_URL . "/");
            exit;
        }

        if (empty($_SESSION["csrf_usuario_token"])) {
            $_SESSION["csrf_usuario_token"] = bin2hex(random_bytes(32));
        }

        echo $twig->render("usuarios/cadastrar.twig", [
            "csrf_token" => $_SESSION["csrf_usuario_token"],
            "erro" => null,
            "mensagem" => null
        ]);
    }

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

        $nome = trim($_POST["nome"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $senha = $_POST["senha"] ?? "";
        $confirmarSenha = $_POST["confirmar_senha"] ?? "";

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
            $this->usuario->cadastrar($nome, $email, $senha);

            $_SESSION["csrf_usuario_token"] = bin2hex(random_bytes(32));

            global $twig;

            echo $twig->render("usuarios/cadastrar.twig", [
                "csrf_token" => $_SESSION["csrf_usuario_token"],
                "mensagem" => "Cadastro realizado com sucesso! Faça seu login.",
                "erro" => null
            ]);

        } catch (PDOException $erro) {
            if ($erro->getCode() === "23000") {
                http_response_code(409);

                global $twig;

                echo $twig->render("usuarios/cadastrar.twig", [
                    "csrf_token" => $_SESSION["csrf_usuario_token"],
                    "erro" => "Este e-mail já está cadastrado.",
                    "mensagem" => null
                ]);

                return;
            }

            error_log($erro->getMessage());
            http_response_code(500);
            exit("Não foi possível realizar o cadastro.");
        }
    }

    public function formularioLogin(): void
    {
        global $twig;

        if (isset($_SESSION["usuario_id"])) {
            header("Location: " . BASE_URL . "/");
            exit;
        }

        if (empty($_SESSION["csrf_usuario_token"])) {
            $_SESSION["csrf_usuario_token"] = bin2hex(random_bytes(32));
        }

        echo $twig->render("usuarios/login.twig", [
            "csrf_token" => $_SESSION["csrf_usuario_token"],
            "erro" => null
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
            empty($_SESSION["csrf_usuario_token"]) ||
            !hash_equals($_SESSION["csrf_usuario_token"], $token)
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

        if ($this->usuario->login($email, $senha)) {
            unset($_SESSION["csrf_usuario_token"]);

            header("Location: " . BASE_URL . "/");
            exit;
        }

        global $twig;

        echo $twig->render("usuarios/login.twig", [
            "csrf_token" => $_SESSION["csrf_usuario_token"],
            "erro" => "E-mail ou senha incorretos."
        ]);
    }


    public function painel(): void
    {
        global $twig;

        $id = (int) $_SESSION["usuario_id"];

        $usuario = $this->usuario->buscarPorId($id);

        if (!$usuario) {
            header("Location: " . BASE_URL . "/usuarios/login");
            exit;
        }

        echo $twig->render("usuarios/painel.twig", [
            "usuario" => $usuario
        ]);
    }


    public function logout(): void
    {
        unset(
            $_SESSION["usuario_id"],
            $_SESSION["usuario_nome"],
            $_SESSION["csrf_usuario_token"]
        );

        header("Location: " . BASE_URL . "/");
        exit;
    }


    public function formularioPerfil(): void
    {
        global $twig;

        $id = (int) $_SESSION["usuario_id"];
        $usuario = $this->usuario->buscarPorId($id);

        if (!$usuario) {
            header("Location: " . BASE_URL . "/usuarios/logout");
            exit;
        }

        if (empty($_SESSION["csrf_usuario_token"])) {
            $_SESSION["csrf_usuario_token"] = bin2hex(random_bytes(32));
        }

        echo $twig->render("usuarios/perfil.twig", [
            "usuario" => $usuario,
            "csrf_token" => $_SESSION["csrf_usuario_token"],
            "erro" => null,
            "mensagem" => isset($_GET["sucesso"])
                ? "Dados atualizados com sucesso."
                : null
        ]);
    }

    public function atualizarPerfil(): void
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

        $id = (int) $_SESSION["usuario_id"];
        $nome = trim($_POST["nome"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $senha = $_POST["senha"] ?? "";

        try {
            $this->usuario->atualizarCadastro(
                $id,
                $nome,
                $email,
                $senha
            );

            $_SESSION["usuario_nome"] = $nome;

            $_SESSION["csrf_usuario_token"] = bin2hex(random_bytes(32));

            header("Location: " . BASE_URL . "/usuarios/perfil?sucesso=1");
            exit;

        } catch (\InvalidArgumentException $erro) {
            global $twig;

            echo $twig->render("usuarios/perfil.twig", [
                "usuario" => [
                    "id" => $id,
                    "nome" => $nome,
                    "email" => $email
                ],
                "csrf_token" => $_SESSION["csrf_usuario_token"],
                "erro" => $erro->getMessage(),
                "mensagem" => null
            ]);
        } catch (PDOException $erro) {
            error_log($erro->getMessage());
            http_response_code(500);
            exit("Não foi possível atualizar o cadastro.");
        }
    }


    public function excluirConta(): void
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

        $id = (int) $_SESSION["usuario_id"];
        $senha = $_POST["senha_atual"] ?? "";

        try {
            $excluido = $this->usuario->excluirPropriaConta(
                $id,
                $senha
            );

            if (!$excluido) {
                throw new \RuntimeException(
                    "Não foi possível excluir sua conta."
                );
            }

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

            header("Location: " . BASE_URL . "/usuarios/login?excluida=1");
            exit;

        } catch (PDOException $erro) {
            error_log($erro->getMessage());
            http_response_code(500);
            exit("Não foi possível excluir sua conta.");

        } catch (\InvalidArgumentException | \RuntimeException $erro) {
            global $twig;

            $usuario = $this->usuario->buscarPorId($id);

            echo $twig->render("usuarios/perfil.twig", [
                "usuario" => $usuario,
                "csrf_token" => $_SESSION["csrf_usuario_token"],
                "erro" => $erro->getMessage(),
                "mensagem" => null
            ]);
        }
    }


}
?>