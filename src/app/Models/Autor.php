<?php

namespace App\Models;

use PDO;

class Autor
{
    private PDO $conexao;

    public function __construct(PDO $pdo)
    {
        $this->conexao = $pdo;
    }

    public function listar(): array
    {
        $sql = $this->conexao->query(
            "SELECT * FROM autores ORDER BY id DESC"
        );

        return $sql->fetchAll();
    }

    public function buscar(int $id): array|false
    {
        $sql = $this->conexao->prepare(
            "SELECT * FROM autores WHERE id = :id"
        );

        $sql->execute([":id" => $id]);

        return $sql->fetch();
    }

    public function cadastrar(string $nome, ?string $biografia): bool
    {
        $nome = trim($nome);
        $biografia = $biografia !== null ? trim($biografia) : null;

        if ($nome === "") {
            throw new \InvalidArgumentException(
                "O nome do autor é obrigatório."
            );
        }

        $sql = $this->conexao->prepare(
            "INSERT INTO autores (nome, biografia)
             VALUES (:nome, :biografia)"
        );

        return $sql->execute([
            ":nome" => $nome,
            ":biografia" => $biografia
        ]);
    }

    public function editar(int $id, string $nome, ?string $biografia): bool
    {
        $nome = trim($nome);
        $biografia = $biografia !== null ? trim($biografia) : null;

        if ($id <= 0 || $nome === "") {
            throw new \InvalidArgumentException(
                "Não foi possível. Verifique os dados informados."
            );
        }

        $sql = $this->conexao->prepare(
            "UPDATE autores
             SET nome = :nome, biografia = :biografia
             WHERE id = :id"
        );

        return $sql->execute([
            ":nome" => $nome,
            ":biografia" => $biografia,
            ":id" => $id
        ]);
    }

    public function excluir(int $id): bool
    {
        if ($id <= 0) {
            throw new \InvalidArgumentException(
                "ID de autor inválido."
            );
        }

        $sql = $this->conexao->prepare(
            "DELETE FROM autores WHERE id = :id"
        );

        return $sql->execute([":id" => $id]);
    }
}
