<?php
require_once __DIR__ . "/../seguranca/seguranca.php";
protegerPagina();
require_once __DIR__ . "/../conexao/conexao.php";
require_once __DIR__ . "/Autor.php";

$autor = new Autor($pdo);
$erro = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    validarToken();
    $acao = $_POST["acao"] ?? "";
    $id = filter_var($_POST["id"] ?? null, FILTER_VALIDATE_INT);

    try {
        if ($acao === "excluir" && $id) {
            $autor->excluir($id);
            header("Location: gerenciar.php");
            exit;
        }

        if ($acao === "editar" && $id) {
            $nome = trim($_POST["nome"] ?? "");
            $biografia = trim($_POST["biografia"] ?? "");
            if ($nome === "") {
                $erro = "O nome do autor é obrigatório.";
            } else {
                $autor->editar($id, $nome, $biografia);
                header("Location: gerenciar.php");
                exit;
            }
        }
    } catch (PDOException $e) {
        $erro = "Não foi possível concluir. Verifique se o autor está relacionado a outros registros.";
    }
}

$itemEdicao = null;
if (isset($_GET["editar"])) {
    $idEdicao = filter_var($_GET["editar"], FILTER_VALIDATE_INT);
    if ($idEdicao) {
        $itemEdicao = $autor->buscar($idEdicao);
    }
}
$autores = $autor->listar();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gerenciar autores</title>
<link rel="stylesheet" href="../../css/cadastro_autores/gerenciar.css">
</head>
<body>
<main class="conteudo">
    <p><a href="../painel/index.php">← Painel</a> | <a href="cadastrar.php">Cadastrar novo autor</a></p>
    <h1>Autores cadastrados</h1>
    <?php if ($erro): ?><p class="erro"><?= limparSaida($erro) ?></p><?php endif; ?>

    <?php if ($itemEdicao): ?>
        <h2>Editar autor</h2>
        <form method="POST" class="form-edicao">
            <input type="hidden" name="token" value="<?= limparSaida(criarToken()) ?>">
            <input type="hidden" name="acao" value="editar">
            <input type="hidden" name="id" value="<?= (int)$itemEdicao["id"] ?>">
            <label>Nome</label>
            <input name="nome" value="<?= limparSaida($itemEdicao["nome"]) ?>" required>
            <label>Biografia</label>
            <textarea name="biografia" rows="4"><?= limparSaida($itemEdicao["biografia"] ?? "") ?></textarea>
            <button type="submit">Salvar alterações</button>
            <a href="gerenciar.php">Cancelar</a>
        </form>
    <?php endif; ?>

    <table>
        <thead><tr><th>ID</th><th>Nome</th><th>Biografia</th><th>Ações</th></tr></thead>
        <tbody>
        <?php if ($autores): foreach ($autores as $item): ?>
            <tr>
                <td><?= (int)$item["id"] ?></td>
                <td><?= limparSaida($item["nome"]) ?></td>
                <td><?= nl2br(limparSaida($item["biografia"] ?? "")) ?></td>
                <td class="acoes">
                    <a href="gerenciar.php?editar=<?= (int)$item["id"] ?>">Editar</a>
                    <form method="POST" onsubmit="return confirm('Deseja excluir este autor?');">
                        <input type="hidden" name="token" value="<?= limparSaida(criarToken()) ?>">
                        <input type="hidden" name="acao" value="excluir">
                        <input type="hidden" name="id" value="<?= (int)$item["id"] ?>">
                        <button type="submit">Excluir</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; else: ?>
            <tr><td colspan="4">Nenhum autor cadastrado.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</main>
</body>
</html>
