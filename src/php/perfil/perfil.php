<?php
require_once __DIR__ . "/../seguranca/seguranca.php";
protegerPagina();
require_once __DIR__ . "/../conexao/conexao.php";
require_once __DIR__ . "/../bibliotecario/Bibliotecario.php";

$conta = new Bibliotecario($pdo);
$id = (int)$_SESSION["bibliotecario_id"];
$dados = $conta->buscarPorId($id);
$erro = "";
$sucesso = "";

if (!$dados) {
    $_SESSION = [];
    session_destroy();
    header("Location: ../login/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    validarToken();
    $acao = $_POST["acao"] ?? "";

    if ($acao === "atualizar") {
        $nome = trim($_POST["nome"] ?? "");
        $email = filter_var(trim($_POST["email"] ?? ""), FILTER_VALIDATE_EMAIL);
        $senhaAtual = $_POST["senha_atual"] ?? "";
        $novaSenha = $_POST["nova_senha"] ?? "";
        $confirmar = $_POST["confirmar_senha"] ?? "";

        if ($nome === "" || !$email) {
            $erro = "Informe um nome e e-mail válidos.";
        } elseif (!password_verify($senhaAtual, $dados["senha"])) {
            $erro = "A senha atual está incorreta.";
        } elseif ($novaSenha !== "" && strlen($novaSenha) < 8) {
            $erro = "A nova senha deve ter pelo menos 8 caracteres.";
        } elseif ($novaSenha !== $confirmar) {
            $erro = "A confirmação da nova senha não corresponde.";
        } else {
            try {
                $conta->atualizar($id, $nome, $email, $novaSenha);
                $_SESSION["bibliotecario_nome"] = $nome;
                $dados = $conta->buscarPorId($id);
                $sucesso = "Seus dados foram atualizados.";
            } catch (PDOException $e) {
                $erro = "Não foi possível atualizar. Verifique se o e-mail já está em uso.";
            }
        }
    } elseif ($acao === "excluir") {
        try {
            if ($conta->excluirPropriaConta($id, $_POST["senha_excluir"] ?? "")) {
                $_SESSION = [];
                if (ini_get("session.use_cookies")) {
                    $cookie = session_get_cookie_params();
                    setcookie(session_name(), "", time() - 42000, $cookie["path"], $cookie["domain"], $cookie["secure"], $cookie["httponly"]);
                }
                session_destroy();
                header("Location: ../login/login.php?conta_excluida=1");
                exit;
            }
            $erro = "Senha incorreta. A conta não foi excluída.";
        } catch (PDOException $e) {
            $erro = "A conta pode estar vinculada a livros cadastrados. Transfira ou remova esses vínculos antes de excluí-la.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Meu perfil</title>
<link rel="stylesheet" href="../../css/perfil/perfil.css">
</head>
<body>
<main class="conteudo">
    <p><a href="../painel/index.php">← Voltar ao painel</a></p>
    <h1>Meu perfil</h1>
    <p>Você pode alterar somente os dados da sua própria conta.</p>

    <?php if ($erro): ?><p class="erro"><?= limparSaida($erro) ?></p><?php endif; ?>
    <?php if ($sucesso): ?><p class="sucesso"><?= limparSaida($sucesso) ?></p><?php endif; ?>

    <h2>Editar informações</h2>
    <form method="POST">
        <input type="hidden" name="token" value="<?= limparSaida(criarToken()) ?>">
        <input type="hidden" name="acao" value="atualizar">
        <label for="nome">Nome</label>
        <input id="nome" name="nome" value="<?= limparSaida($dados["nome"]) ?>" required>
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" value="<?= limparSaida($dados["email"]) ?>" required>
        <label for="senha_atual">Senha atual (necessária para salvar)</label>
        <input type="password" id="senha_atual" name="senha_atual" required>
        <label for="nova_senha">Nova senha (opcional)</label>
        <input type="password" id="nova_senha" name="nova_senha" minlength="8">
        <label for="confirmar_senha">Confirmar nova senha</label>
        <input type="password" id="confirmar_senha" name="confirmar_senha" minlength="8">
        <button type="submit">Salvar alterações</button>
    </form>

    <section class="excluir">
        <h2>Excluir meu acesso</h2>
        <p>A conta será removida e você será desconectado. Essa ação não pode ser desfeita.</p>
        <form method="POST" onsubmit="return confirm('Deseja realmente excluir sua conta?');">
            <input type="hidden" name="token" value="<?= limparSaida(criarToken()) ?>">
            <input type="hidden" name="acao" value="excluir">
            <label for="senha_excluir">Confirme sua senha atual</label>
            <input type="password" id="senha_excluir" name="senha_excluir" required>
            <button class="botao-excluir" type="submit">Excluir minha conta</button>
        </form>
    </section>
</main>
</body>
</html>