<?php
class Bibliotecario {
    private $conexao;

    public function __construct($pdo) {
        $this->conexao = $pdo;
    }

    public function cadastrar($nome, $email, $senha) {
        $sql = $this->conexao->prepare(
            "INSERT INTO bibliotecarios (nome, email, senha)
             VALUES (:nome, :email, :senha)"
        );
        return $sql->execute([
            ":nome" => $nome,
            ":email" => $email,
            ":senha" => password_hash($senha, PASSWORD_DEFAULT)
        ]);
    }

    public function login($email, $senha) {
        $sql = $this->conexao->prepare(
            "SELECT id, nome, email, senha FROM bibliotecarios
             WHERE email = :email LIMIT 1"
        );
        $sql->execute([":email" => $email]);
        $bibliotecario = $sql->fetch();

        if ($bibliotecario && password_verify($senha, $bibliotecario["senha"])) {
            session_regenerate_id(true);
            $_SESSION["bibliotecario_id"] = $bibliotecario["id"];
            $_SESSION["bibliotecario_nome"] = $bibliotecario["nome"];
            return true;
        }
        return false;
    }

    public function buscarPorId($id) {
        $sql = $this->conexao->prepare(
            "SELECT id, nome, email, senha FROM bibliotecarios WHERE id = :id"
        );
        $sql->execute([":id" => $id]);
        return $sql->fetch();
    }

    public function atualizar($id, $nome, $email, $novaSenha = "") {
        if ($novaSenha !== "") {
            $sql = $this->conexao->prepare(
                "UPDATE bibliotecarios SET nome = :nome, email = :email,
                 senha = :senha WHERE id = :id"
            );
            return $sql->execute([
                ":nome" => $nome, ":email" => $email,
                ":senha" => password_hash($novaSenha, PASSWORD_DEFAULT), ":id" => $id
            ]);
        }

        $sql = $this->conexao->prepare(
            "UPDATE bibliotecarios SET nome = :nome, email = :email WHERE id = :id"
        );
        return $sql->execute([":nome" => $nome, ":email" => $email, ":id" => $id]);
    }

    public function excluirPropriaConta($id, $senhaAtual) {
        $dados = $this->buscarPorId($id);
        if (!$dados || !password_verify($senhaAtual, $dados["senha"])) {
            return false;
        }

        $sql = $this->conexao->prepare("DELETE FROM bibliotecarios WHERE id = :id");
        $sql->execute([":id" => $id]);
        return true;
    }
}
?>