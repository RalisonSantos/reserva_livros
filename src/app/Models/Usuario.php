<?php

namespace App\Models;

use PDO;

class Usuario
{
    private PDO $conexao;

    public function __construct(PDO $pdo)
    {
        $this->conexao = $pdo;
    }

    public function cadastrar(
        string $nome,
        string $email,
        string $senha
    ): bool {
        if (
            trim($nome) === "" ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($senha) < 8
        ) {
            throw new \InvalidArgumentException(
                "Dados inválidos para cadastro."
            );
        }

        $sql = $this->conexao->prepare(
            "INSERT INTO usuarios (nome, email, senha)
             VALUES (:nome, :email, :senha)"
        );

        return $sql->execute([
            ":nome" => trim($nome),
            ":email" => trim($email),
            ":senha" => password_hash($senha, PASSWORD_DEFAULT)
        ]);
    }

    public function login(string $email, string $senha): bool
    {
        $sql = $this->conexao->prepare(
            "SELECT id, nome, email, senha
            FROM usuarios
            WHERE email = :email AND ativo = 1
            LIMIT 1"
        );

        $sql->execute([
            ":email" => $email
        ]);

        $usuario = $sql->fetch();

        if ($usuario && password_verify($senha, $usuario["senha"])) {

            // Encerra a sessão do bibliotecário
            unset($_SESSION["bibliotecario_id"]);
            unset($_SESSION["bibliotecario_nome"]);

            session_regenerate_id(true);

            $_SESSION["usuario_id"] = $usuario["id"];
            $_SESSION["usuario_nome"] = $usuario["nome"];

            return true;
        }
        return false;


    }

    public function buscarPorId(int $id): array|false
    {
        $sql = $this->conexao->prepare(
            "SELECT id, nome, email
             FROM usuarios
             WHERE id = :id"
        );

        $sql->execute([
            ":id" => $id
        ]);

        return $sql->fetch();
    }


    public function atualizarCadastro(
        int $id,
        string $nome,
        string $email,
        string $senha = ""
    ): bool {

        $nome = trim($nome);
        $email = trim($email);

        if ($nome === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException("Informe um nome e um e-mail válido.");
        }

        if ($senha !== "" && strlen($senha) < 8) {
            throw new \InvalidArgumentException("A senha precisa ter pelo menos 8 caracteres.");
        }

        $sql = $this->conexao->prepare(
            "SELECT id FROM usuarios
         WHERE email = :email AND id <> :id
         LIMIT 1"
        );

        $sql->execute([
            ":email" => $email,
            ":id" => $id
        ]);

        if ($sql->fetch()) {
            throw new \InvalidArgumentException("Este e-mail já está sendo utilizado.");
        }

        if ($senha !== "") {

            $sql = $this->conexao->prepare(
                "UPDATE usuarios
             SET nome = :nome, email = :email, senha = :senha
             WHERE id = :id"
            );

            return $sql->execute([
                ":nome" => $nome,
                ":email" => $email,
                ":senha" => password_hash($senha, PASSWORD_DEFAULT),
                ":id" => $id
            ]);
        }

        $sql = $this->conexao->prepare(
            "UPDATE usuarios
         SET nome = :nome, email = :email
         WHERE id = :id"
        );

        return $sql->execute([
            ":nome" => $nome,
            ":email" => $email,
            ":id" => $id
        ]);
    }


    /**
     * Verifica se o usuário possui registros vinculados.
     */
    public function verificarVinculos(int $id): array
    {
        $tabelas = [
            "reservas",
            "emprestimos",
            "avaliacoes"
        ];

        $vinculos = [];

        foreach ($tabelas as $tabela) {
            $sql = $this->conexao->prepare(
                "SELECT COUNT(*) FROM {$tabela} WHERE usuario_id = :id"
            );

            $sql->execute([":id" => $id]);

            $quantidade = (int) $sql->fetchColumn();

            if ($quantidade > 0) {
                $vinculos[$tabela] = $quantidade;
            }
        }

        return $vinculos;
    }

    /**
     * Exclui a própria conta após validar a senha
     * e verificar se existem registros vinculados.
     */
    public function excluirPropriaConta(int $id, string $senha): bool
    {
        if (trim($senha) === "") {
            throw new \InvalidArgumentException("Informe sua senha.");
        }

        try {
            $this->conexao->beginTransaction();

            // Bloqueia o usuário durante a verificação.
            $sql = $this->conexao->prepare(
                "SELECT senha, ativo
             FROM usuarios
             WHERE id = :id
             FOR UPDATE"
            );

            $sql->execute([":id" => $id]);
            $usuario = $sql->fetch(PDO::FETCH_ASSOC);

            if (!$usuario || (int) $usuario["ativo"] !== 1) {
                throw new \RuntimeException(
                    "Esta conta já está desativada ou não existe."
                );
            }

            if (!password_verify($senha, $usuario["senha"])) {
                throw new \InvalidArgumentException("Senha incorreta.");
            }

            // Verifica reservas em andamento.
            $sql = $this->conexao->prepare(
                "SELECT COUNT(*)
             FROM reservas
             WHERE usuario_id = :id
             AND status IN ('PENDENTE', 'APROVADA', 'ATIVA')"
            );

            $sql->execute([":id" => $id]);
            $reservasEmAndamento = (int) $sql->fetchColumn();

            // Verifica empréstimos ativos ou atrasados.
            $sql = $this->conexao->prepare(
                "SELECT COUNT(*)
             FROM emprestimos
             WHERE usuario_id = :id
             AND status IN ('ATIVO', 'ATRASADO')"
            );

            $sql->execute([":id" => $id]);
            $emprestimosEmAndamento = (int) $sql->fetchColumn();

            if ($reservasEmAndamento > 0 || $emprestimosEmAndamento > 0) {
                throw new \RuntimeException(
                    "Não é possível desativar sua conta enquanto houver reservas pendentes, aprovadas ou ativas, ou empréstimos ativos ou atrasados. Resolva essas pendências primeiro."
                );
            }

            // Desativa a conta sem apagar os registros.
            $sql = $this->conexao->prepare(
                "UPDATE usuarios
             SET ativo = 0
             WHERE id = :id AND ativo = 1"
            );

            $sql->execute([":id" => $id]);

            if ($sql->rowCount() !== 1) {
                throw new \RuntimeException(
                    "Não foi possível desativar sua conta."
                );
            }

            $this->conexao->commit();

            return true;

        } catch (\Throwable $e) {
            if ($this->conexao->inTransaction()) {
                $this->conexao->rollBack();
            }

            throw $e;
        }
    }


}
?>