<?php
require_once __DIR__ . "/../seguranca/seguranca.php";
protegerPagina();
require_once __DIR__ . "/../conexao/conexao.php";
require_once __DIR__ . "/Autor.php";

$autor = new Autor($pdo);
$erro = "";
$sucesso = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    validarToken();
    $nome = trim($_POST["nome"] ?? "");
    $biografia = trim($_POST["biografia"] ?? "");

    if ($nome === "") {
        $erro = "Informe o nome do autor.";
    } else {
        try {
            $autor->cadastrar($nome, $biografia);
            $sucesso = "Autor cadastrado com sucesso.";
        } catch (PDOException $e) {
            $erro = "Não foi possível cadastrar o autor.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cadastrar autor</title>
<link rel="stylesheet" href="../../css/cadastro_autores/cadastrar.css">
</head>
<body>
<main class="conteudo">
    <p><a href="../painel/index.php">← Painel</a> | <a href="gerenciar.php">Ver autores cadastrados</a></p>
    <h1>Cadastrar autor</h1>
    <?php if ($erro): ?><p class="erro"><?= limparSaida($erro) ?></p><?php endif; ?>
    <?php if ($sucesso): ?><p class="sucesso"><?= limparSaida($sucesso) ?></p><?php endif; ?>
    <form method="POST">
        <input type="hidden" name="token" value="<?= limparSaida(criarToken()) ?>">
        <label for="nome">Nome do autor</label>
        <input id="nome" name="nome" required>
        <label for="biografia">Biografia</label>
        <textarea id="biografia" name="biografia" rows="5"></textarea>
        <button type="submit">Cadastrar autor</button>
    </form>
</main>
</body>
</html>
