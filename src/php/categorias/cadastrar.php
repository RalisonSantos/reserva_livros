<?php
require_once __DIR__ . "/../seguranca/seguranca.php";
protegerPagina();
require_once __DIR__ . "/../conexao/conexao.php";
require_once __DIR__ . "/Categoria.php";

$categoria = new Categoria($pdo);
$erro = "";
$sucesso = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    validarToken();
    $nome = trim($_POST["nome"] ?? "");
    $descricao = trim($_POST["descricao"] ?? "");

    if ($nome === "") {
        $erro = "Informe o nome da categoria.";
    } else {
        try {
            $categoria->cadastrar($nome, $descricao);
            $sucesso = "Categoria cadastrada com sucesso.";
        } catch (PDOException $e) {
            $erro = "Não foi possível cadastrar a categoria.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cadastrar categoria</title><link rel="stylesheet" href="../../css/cadastro_categorias/cadastrar.css"></head>
<body>
<main class="conteudo">
    <p><a href="../painel/index.php">← Painel</a> | <a href="gerenciar.php">Ver categorias cadastradas</a></p>
    <h1>Cadastrar categoria</h1>
    <?php if ($erro): ?><p class="erro"><?= limparSaida($erro) ?></p><?php endif; ?>
    <?php if ($sucesso): ?><p class="sucesso"><?= limparSaida($sucesso) ?></p><?php endif; ?>
    <form method="POST">
        <input type="hidden" name="token" value="<?= limparSaida(criarToken()) ?>">
        <label for="nome">Nome da categoria</label>
        <input id="nome" name="nome" required>
        <label for="descricao">Descrição</label>
        <textarea id="descricao" name="descricao" rows="5"></textarea>
        <button type="submit">Cadastrar categoria</button>
    </form>
</main>
</body>
</html>
