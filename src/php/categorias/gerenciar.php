<?php
require_once __DIR__ . "/../seguranca/seguranca.php";
protegerPagina();
require_once __DIR__ . "/../conexao/conexao.php";
require_once __DIR__ . "/Categoria.php";

$categoria = new Categoria($pdo);
$erro = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    validarToken();
    $acao = $_POST["acao"] ?? "";
    $id = filter_var($_POST["id"] ?? null, FILTER_VALIDATE_INT);

    try {
        if ($acao === "excluir" && $id) {
            $categoria->excluir($id);
            header("Location: gerenciar.php");
            exit;
        }

        if ($acao === "editar" && $id) {
            $nome = trim($_POST["nome"] ?? "");
            $descricao = trim($_POST["descricao"] ?? "");
            if ($nome === "") {
                $erro = "O nome da categoria é obrigatório.";
            } else {
                $categoria->editar($id, $nome, $descricao);
                header("Location: gerenciar.php");
                exit;
            }
        }
    } catch (PDOException $e) {
        $erro = "Não foi possível concluir. Verifique se a categoria está relacionada a outros registros.";
    }
}

$itemEdicao = null;
if (isset($_GET["editar"])) {
    $idEdicao = filter_var($_GET["editar"], FILTER_VALIDATE_INT);
    if ($idEdicao) {
        $itemEdicao = $categoria->buscar($idEdicao);
    }
}
$categorias = $categoria->listar();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gerenciar categorias</title><link rel="stylesheet" href="../../css/cadastro_categorias/gerenciar.css"></head>
<body>
<main class="conteudo">
    <p><a href="../painel/index.php">← Painel</a> | <a href="cadastrar.php">Cadastrar nova categoria</a></p>
    <h1>Categorias cadastradas</h1>
    <?php if ($erro): ?><p class="erro"><?= limparSaida($erro) ?></p><?php endif; ?>

    <?php if ($itemEdicao): ?>
        <h2>Editar categoria</h2>
        <form method="POST" class="form-edicao">
            <input type="hidden" name="token" value="<?= limparSaida(criarToken()) ?>">
            <input type="hidden" name="acao" value="editar">
            <input type="hidden" name="id" value="<?= (int)$itemEdicao["id"] ?>">
            <label>Nome</label>
            <input name="nome" value="<?= limparSaida($itemEdicao["nome"]) ?>" required>
            <label>Descrição</label>
            <textarea name="descricao" rows="4"><?= limparSaida($itemEdicao["descricao"] ?? "") ?></textarea>
            <button type="submit">Salvar alterações</button>
            <a href="gerenciar.php">Cancelar</a>
        </form>
    <?php endif; ?>

    <table>
        <thead><tr><th>ID</th><th>Nome</th><th>Descrição</th><th>Ações</th></tr></thead>
        <tbody>
        <?php if ($categorias): foreach ($categorias as $item): ?>
            <tr>
                <td><?= (int)$item["id"] ?></td>
                <td><?= limparSaida($item["nome"]) ?></td>
                <td><?= nl2br(limparSaida($item["descricao"] ?? "")) ?></td>
                <td class="acoes">
                    <a href="gerenciar.php?editar=<?= (int)$item["id"] ?>">Editar</a>
                    <form method="POST" onsubmit="return confirm('Deseja excluir esta categoria?');">
                        <input type="hidden" name="token" value="<?= limparSaida(criarToken()) ?>">
                        <input type="hidden" name="acao" value="excluir">
                        <input type="hidden" name="id" value="<?= (int)$item["id"] ?>">
                        <button type="submit">Excluir</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; else: ?>
            <tr><td colspan="4">Nenhuma categoria cadastrada.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</main>
</body>
</html>
