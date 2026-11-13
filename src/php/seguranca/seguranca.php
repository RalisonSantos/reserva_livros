<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set("session.use_strict_mode", "1");
    ini_set("session.cookie_httponly", "1");
    session_start();
}

function protegerPagina() {
    if (empty($_SESSION["bibliotecario_id"])) {
        header("Location: ../login/login.php");
        exit;
    }
}

function criarToken() {
    if (empty($_SESSION["token"])) {
        $_SESSION["token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["token"];
}

function validarToken() {
    if (
        empty($_POST["token"]) ||
        empty($_SESSION["token"]) ||
        !hash_equals($_SESSION["token"], $_POST["token"])
    ) {
        die("Requisição inválida. Atualize a página e tente novamente.");
    }
}

function limparSaida($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}
?>
