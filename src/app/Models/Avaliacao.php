<?php

namespace App\Models;

use PDO;
use InvalidArgumentException;
use RuntimeException;

class Avaliacao
{
    private PDO $conexao;

    public function __construct(PDO $pdo)
    {
        $this->conexao = $pdo;
    }

    public function cadastrar(
        int $usuarioId,
        int $livroId,
        int $nota,
        ?string $comentario
    ): bool {

        if ($nota < 1 || $nota > 5) {
            throw new InvalidArgumentException(
                "A nota deve estar entre 1 e 5."
            );
        }

        // Verifica se o aluno já retirou o livro
        $sql = $this->conexao->prepare(
            "SELECT id
             FROM emprestimos
             WHERE usuario_id = :usuario_id
             AND livro_id = :livro_id
             AND status IN ('ATIVO', 'ATRASADO', 'DEVOLVIDO')
             LIMIT 1"
        );

        $sql->execute([
            ":usuario_id" => $usuarioId,
            ":livro_id" => $livroId
        ]);

        if (!$sql->fetch()) {
            throw new RuntimeException(
                "Você precisa ter retirado este livro antes de avaliá-lo."
            );
        }

        // Verifica se já existe uma avaliação
        $sql = $this->conexao->prepare(
            "SELECT id
             FROM avaliacoes
             WHERE usuario_id = :usuario_id
             AND livro_id = :livro_id
             LIMIT 1"
        );

        $sql->execute([
            ":usuario_id" => $usuarioId,
            ":livro_id" => $livroId
        ]);

        if ($sql->fetch()) {
            throw new RuntimeException(
                "Você já avaliou este livro."
            );
        }

        // Cadastra a avaliação
        $sql = $this->conexao->prepare(
            "INSERT INTO avaliacoes
                (usuario_id, livro_id, nota, comentario)
             VALUES
                (:usuario_id, :livro_id, :nota, :comentario)"
        );

        return $sql->execute([
            ":usuario_id" => $usuarioId,
            ":livro_id" => $livroId,
            ":nota" => $nota,
            ":comentario" => $comentario
        ]);
    }

    public function listarRecentes(int $limite = 6): array
    {
        $limite = max(1, min($limite, 50));

        $sql = "SELECT
                    avaliacoes.id,
                    avaliacoes.nota,
                    avaliacoes.comentario,
                    avaliacoes.data_avaliacao,
                    usuarios.nome AS nome_usuario,
                    livros.titulo AS titulo_livro
                FROM avaliacoes
                INNER JOIN usuarios
                    ON usuarios.id = avaliacoes.usuario_id
                INNER JOIN livros
                    ON livros.id = avaliacoes.livro_id
                ORDER BY avaliacoes.data_avaliacao DESC
                LIMIT $limite";

        $stmt = $this->conexao->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function excluir(int $avaliacaoId, int $usuarioId): bool
    {
        $sql = $this->conexao->prepare(
            "DELETE FROM avaliacoes
             WHERE id = :id
             AND usuario_id = :usuario_id"
        );

        $sql->execute([
            ":id" => $avaliacaoId,
            ":usuario_id" => $usuarioId
        ]);

        return $sql->rowCount() > 0;
    }
}
?>