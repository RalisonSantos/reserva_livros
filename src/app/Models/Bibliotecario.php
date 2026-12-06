<?php

namespace App\Models;
use PDO;
class Bibliotecario
{
    private PDO $conexao;

    public function __construct(PDO $pdo)
    {
        $this->conexao = $pdo;
    }
    public function contar(): int
    {
        $sql = $this->conexao->query(
            "SELECT COUNT(*) FROM bibliotecarios"
        );

        return (int) $sql->fetchColumn();
    }

    public function cadastrarComControle(
        string $nome,
        string $email,
        string $senha,
        bool $autenticado
    ): bool {
        try {
            $this->conexao->beginTransaction();

            // Verifica quantos bibliotecários existem
            $quantidade = $this->contar();

            // Se já existe algum bibliotecário,
            // somente um usuário autenticado pode cadastrar outro
            if (!$autenticado && $quantidade > 0) {
                throw new \RuntimeException(
                    "É necessário estar autenticado para cadastrar."
                );
            }

            // Realiza o cadastro
            $resultado = $this->cadastrar($nome, $email, $senha);

            $this->conexao->commit();

            return $resultado;

        } catch (\Throwable $erro) {
            if ($this->conexao->inTransaction()) {
                $this->conexao->rollBack();
            }

            throw $erro;
        }
    }


    public function cadastrar($nome, $email, $senha)
    {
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

    public function login($email, $senha)
    {
        $sql = $this->conexao->prepare(
            "SELECT id, nome, email, senha FROM bibliotecarios
                WHERE email = :email LIMIT 1"
        );
        $sql->execute([":email" => $email]);
        $bibliotecario = $sql->fetch();

        if ($bibliotecario && password_verify($senha, $bibliotecario["senha"])) {
            // Encerra a autenticação do aluno
            unset($_SESSION["usuario_id"]);
            unset($_SESSION["usuario_nome"]);
            session_regenerate_id(true);
            $_SESSION["bibliotecario_id"] = $bibliotecario["id"];
            $_SESSION["bibliotecario_nome"] = $bibliotecario["nome"];
            return true;
        }
        return false;
    }

    public function buscarPorId($id)
    {
        $sql = $this->conexao->prepare(
            "SELECT id, nome, email, senha FROM bibliotecarios WHERE id = :id"
        );
        $sql->execute([":id" => $id]);
        return $sql->fetch();
    }

    public function atualizar($id, $nome, $email, $novaSenha = "")
    {
        if ($novaSenha !== "") {
            $sql = $this->conexao->prepare(
                "UPDATE bibliotecarios SET nome = :nome, email = :email,
                    senha = :senha WHERE id = :id"
            );
            return $sql->execute([
                ":nome" => $nome,
                ":email" => $email,
                ":senha" => password_hash($novaSenha, PASSWORD_DEFAULT),
                ":id" => $id
            ]);
        }

        $sql = $this->conexao->prepare(
            "UPDATE bibliotecarios SET nome = :nome, email = :email WHERE id = :id"
        );
        return $sql->execute([":nome" => $nome, ":email" => $email, ":id" => $id]);
    }

    public function excluirPropriaConta($id, $senhaAtual)
    {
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