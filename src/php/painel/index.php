<?php
require_once __DIR__ . "/../seguranca/seguranca.php";
protegerPagina();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel | Biblioteca Digital</title>
    <link rel="stylesheet" href="../../css/painel/painel.css">
</head>
<body>
    <main class="painel">
        <h1>Biblioteca Digital</h1>
        <p>Bem-vindo, <?= limparSaida($_SESSION["bibliotecario_nome"]) ?>.</p>

        <h2>Painel administrativo</h2>
        <div class="links">
            <a href="../perfil/perfil.php">Meu perfil (editar dados ou excluir acesso)</a>
            <a href="../autores/cadastrar.php">Cadastrar autor</a>
            <a href="../autores/gerenciar.php">Listar e gerenciar autores</a>
            <a href="../categorias/cadastrar.php">Cadastrar categoria</a>
            <a href="../categorias/gerenciar.php">Listar e gerenciar categorias</a>
        </div>

        <form action="../logout/logout.php" method="POST">
            <input type="hidden" name="token" value="<?= limparSaida(criarToken()) ?>">
            <button type="submit">Sair</button>
        </form>
    </main>
</body>
</html>
