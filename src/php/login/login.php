<?php
require_once __DIR__ . "/../seguranca/seguranca.php";
require_once __DIR__ . "/../conexao/conexao.php";
require_once __DIR__ . "/../bibliotecario/Bibliotecario.php";

if (!empty($_SESSION["bibliotecario_id"])) {
    header("Location: ../painel/index.php");
    exit;
}

$erro = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    validarToken();

    $email = filter_var(trim($_POST["email"] ?? ""), FILTER_VALIDATE_EMAIL);
    $senha = $_POST["senha"] ?? "";

    if (!$email || $senha === "") {
        $erro = "Informe um e-mail e uma senha válidos.";
    } else {
        $bibliotecario = new Bibliotecario($pdo);

        if ($bibliotecario->login($email, $senha)) {
            header("Location: ../painel/index.php");
            exit;
        }

        $erro = "E-mail ou senha incorretos.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Biblioteca Digital</title>
    <link rel="stylesheet" href="../../css/login/login.css">
</head>
<body>
    <main class="caixa">
        <img src="../../assets/image/logo.svg" alt="Biblioteca Digital" class="logo">
        <h1>Acesso do bibliotecário</h1>
        <p class="subtitulo">Entre com sua conta administrativa</p>

        <?php if ($erro): ?>
            <p class="erro"><?= limparSaida($erro) ?></p>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="token" value="<?= limparSaida(criarToken()) ?>">

            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" required>

            <label for="senha">Senha</label>
            <input type="password" id="senha" name="senha" required>

            <button type="submit">Entrar</button>
        </form>

        <p class="cadastro">
            Ainda não tem acesso?
            <a href="../criar_conta_usuario/criar_conta_user.php">Criar conta de bibliotecário</a>
        </p>

        <a class="estudante" href="../login_usuario/login_usuario.php">Sou estudante</a>
    </main>
</body>
</html>
