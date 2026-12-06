<?php

namespace App\Models;

use PDO;

class Categoria
{
    private PDO $conexao;

    public function __construct(PDO $pdo)
    {
        $this->conexao = $pdo;
    }

    public function listar(): array
    {
        $sql = $this->conexao->query(
            "SELECT * FROM categorias ORDER BY id DESC"
        );

        return $sql->fetchAll();
    }

    public function buscar(int $id): array|false
    {
        $sql = $this->conexao->prepare(
            "SELECT * FROM categorias WHERE id = :id"
        );

        $sql->execute([":id" => $id]);

        return $sql->fetch();
    }

    public function cadastrar(string $nome, ?string $descricao): bool
    {
        $nome = trim($nome);
        $descricao = $descricao !== null ? trim($descricao) : null;

        if ($nome === "") {
            throw new \InvalidArgumentException(
                "O nome da categoria é obrigatório."
            );
        }

        $sql = $this->conexao->prepare(
            "INSERT INTO categorias (nome, descricao)
             VALUES (:nome, :descricao)"
        );

        return $sql->execute([
            ":nome" => $nome,
            ":descricao" => $descricao
        ]);
    }

    public function editar(int $id, string $nome, ?string $descricao): bool
    {
        $nome = trim($nome);
        $descricao = $descricao !== null ? trim($descricao) : null;

        if ($id <= 0 || $nome === "") {
            throw new \InvalidArgumentException(
                "Não foi possível. Verifique os dados informados."
            );
        }

        $sql = $this->conexao->prepare(
            "UPDATE categorias
             SET nome = :nome, descricao = :descricao
             WHERE id = :id"
        );

        return $sql->execute([
            ":nome" => $nome,
            ":descricao" => $descricao,
            ":id" => $id
        ]);
    }

    public function excluir(int $id): bool
    {
        if ($id <= 0) {
            throw new \InvalidArgumentException(
                "ID de categoria inválido."
            );
        }

        $sql = $this->conexao->prepare(
            "DELETE FROM categorias WHERE id = :id"
        );

        return $sql->execute([":id" => $id]);
    }
}
?>