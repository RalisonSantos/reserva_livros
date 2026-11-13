<?php
require_once __DIR__ . "/../seguranca/seguranca.php";
require_once __DIR__ . "/../conexao/conexao.php";
require_once __DIR__ . "/../bibliotecario/Bibliotecario.php";

$mensagem = "";
$erro = "";

// Por segurança, esta tela cria somente o primeiro bibliotecário.
// Depois disso, o cadastro público fica bloqueado para evitar que qualquer
// visitante crie uma conta administrativa.

if ($_SERVER["REQUEST_METHOD"] === "POST" && $totalBibliotecarios === 0) {
    validarToken();

    $nome = trim($_POST["nome"] ?? "");
    $email = filter_var(trim($_POST["email"] ?? ""), FILTER_VALIDATE_EMAIL);
    $senha = $_POST["senha"] ?? "";
    $confirmarSenha = $_POST["confirmar_senha"] ?? "";

    if ($nome === "" || !$email) {
        $erro = "Informe seu nome e um e-mail válido.";
    } elseif (strlen($senha) < 8) {
        $erro = "A senha deve ter pelo menos 8 caracteres.";
    } elseif ($senha !== $confirmarSenha) {
        $erro = "As senhas não coincidem.";
    } else {
        try {
            $bibliotecario = new Bibliotecario($pdo);
            $bibliotecario->cadastrar($nome, $email, $senha);
            $mensagem = "Conta de bibliotecário criada! Agora você pode entrar.";
        } catch (PDOException $e) {
            $erro = "Não foi possível criar a conta. Verifique se o e-mail já está cadastrado.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar conta | Biblioteca Digital</title>
    <link rel="stylesheet" href="../../css/criar_user/criar_conta_user.css">
</head>
<body>
    <main class="caixa">
        <img src="../../assets/image/logo.svg" alt="Biblioteca Digital" class="logo">
        <h1>Cadastro do bibliotecário</h1>
        <p class="subtitulo">Crie seu acesso administrativo</p>

        <?php if ($mensagem): ?><p class="sucesso"><?= limparSaida($mensagem) ?></p><?php endif; ?>
        <?php if ($erro): ?><p class="erro"><?= limparSaida($erro) ?></p><?php endif; ?>

        <form method="POST">
            <input type="hidden" name="token" value="<?= limparSaida(criarToken()) ?>">

            <label for="nome">Nome completo</label>
            <input type="text" id="nome" name="nome" required>

            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" required>

            <label for="senha">Senha</label>
            <input type="password" id="senha" name="senha" minlength="8" required>

            <label for="confirmar_senha">Confirmar senha</label>
            <input type="password" id="confirmar_senha" name="confirmar_senha" minlength="8" required>

            <button type="submit">Criar conta</button>
        </form>

        <p class="voltar"><a href="../login/login.php">Voltar para o login</a></p>
    </main>
</body>
</html>
