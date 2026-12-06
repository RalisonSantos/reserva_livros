<?php

namespace App\Models;

use PDO;

class Emprestimo
{
    private PDO $conexao;

    public function __construct(PDO $pdo)
    {
        $this->conexao = $pdo;
    }

    // Registrar a retirada de um livro
    public function registrarRetirada(
        int $reservaId,
        int $diasEmprestimo = 7
    ): bool {

        if ($diasEmprestimo <= 0) {
            throw new \InvalidArgumentException(
                "O prazo de empréstimo deve ser maior que zero."
            );
        }

        try {
            $this->conexao->beginTransaction();

            // Localiza e bloqueia a reserva
            $sql = $this->conexao->prepare(
                "SELECT usuario_id, livro_id
                 FROM reservas
                 WHERE id = :id
                 AND status = 'APROVADA'
                 FOR UPDATE"
            );

            $sql->execute([":id" => $reservaId]);

            $reserva = $sql->fetch(PDO::FETCH_ASSOC);

            if (!$reserva) {
                throw new \RuntimeException(
                    "Reserva não encontrada ou não está aprovada."
                );
            }

            $usuarioId = (int) $reserva["usuario_id"];
            $livroId = (int) $reserva["livro_id"];

            // Bloqueia o livro
            $sql = $this->conexao->prepare(
                "SELECT id FROM livros
                 WHERE id = :livro_id
                 FOR UPDATE"
            );

            $sql->execute([":livro_id" => $livroId]);

            if (!$sql->fetch()) {
                throw new \RuntimeException("Livro não encontrado.");
            }

            // Verifica empréstimos ativos ou atrasados
            $sql = $this->conexao->prepare(
                "SELECT id FROM emprestimos
                 WHERE livro_id = :livro_id
                 AND status IN ('ATIVO', 'ATRASADO')
                 LIMIT 1"
            );

            $sql->execute([":livro_id" => $livroId]);

            if ($sql->fetch()) {
                throw new \RuntimeException(
                    "Este livro já possui um empréstimo em andamento."
                );
            }

            // Calcula o prazo previsto de devolução
            $dataPrevistaDevolucao = new \DateTime();
            $dataPrevistaDevolucao->modify("+{$diasEmprestimo} days");

            // Registra o empréstimo
            $sql = $this->conexao->prepare(
                "INSERT INTO emprestimos
                    (
                        usuario_id,
                        livro_id,
                        reserva_id,
                        data_prevista_devolucao,
                        status
                    )
                 VALUES
                    (
                        :usuario_id,
                        :livro_id,
                        :reserva_id,
                        :data_prevista_devolucao,
                        'ATIVO'
                    )"
            );

            $sql->execute([
                ":usuario_id" => $usuarioId,
                ":livro_id" => $livroId,
                ":reserva_id" => $reservaId,
                ":data_prevista_devolucao" =>
                    $dataPrevistaDevolucao->format("Y-m-d H:i:s")
            ]);

            // Atualiza o status da reserva
            $sql = $this->conexao->prepare(
                "UPDATE reservas
                 SET status = 'ATIVA'
                 WHERE id = :id AND status = 'APROVADA'"
            );

            $sql->execute([":id" => $reservaId]);

            if ($sql->rowCount() === 0) {
                throw new \RuntimeException(
                    "Não foi possível atualizar a reserva."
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

    // Registrar a devolução de um livro
    public function registrarDevolucao(int $emprestimoId): bool
    {
        try {
            $this->conexao->beginTransaction();

            $sql = $this->conexao->prepare(
                "SELECT reserva_id
                 FROM emprestimos
                 WHERE id = :id
                 AND status IN ('ATIVO', 'ATRASADO')
                 FOR UPDATE"
            );

            $sql->execute([":id" => $emprestimoId]);

            $emprestimo = $sql->fetch(PDO::FETCH_ASSOC);

            if (!$emprestimo) {
                throw new \RuntimeException(
                    "Empréstimo não encontrado ou já devolvido."
                );
            }

            // Registra a data real da devolução
            $sql = $this->conexao->prepare(
                "UPDATE emprestimos
                 SET status = 'DEVOLVIDO',
                     data_devolucao = NOW()
                 WHERE id = :id
                 AND status IN ('ATIVO', 'ATRASADO')"
            );

            $sql->execute([":id" => $emprestimoId]);

            if ($sql->rowCount() === 0) {
                throw new \RuntimeException(
                    "Não foi possível registrar a devolução."
                );
            }

            // Conclui a reserva relacionada
            if ($emprestimo["reserva_id"] !== null) {
                $sql = $this->conexao->prepare(
                    "UPDATE reservas
                     SET status = 'CONCLUIDA'
                     WHERE id = :id AND status = 'ATIVA'"
                );

                $sql->execute([
                    ":id" => $emprestimo["reserva_id"]
                ]);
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


    // Listar livros que o aluno já retirou, indicando se já foram avaliados
    public function listarLivrosParaAvaliacao(int $usuarioId): array
    {
        $sql = $this->conexao->prepare(
            "SELECT DISTINCT
            livros.id AS livro_id,
            livros.titulo AS titulo_livro,
            avaliacoes.id AS avaliacao_id,
            avaliacoes.nota,
            avaliacoes.comentario
         FROM emprestimos
         INNER JOIN livros
            ON emprestimos.livro_id = livros.id
         LEFT JOIN avaliacoes
            ON avaliacoes.livro_id = livros.id
            AND avaliacoes.usuario_id = emprestimos.usuario_id
         WHERE emprestimos.usuario_id = :usuario_id
         AND emprestimos.status IN ('ATIVO', 'ATRASADO', 'DEVOLVIDO')
         ORDER BY livros.titulo ASC"
        );

        $sql->execute([
            ":usuario_id" => $usuarioId
        ]);

        return $sql->fetchAll(PDO::FETCH_ASSOC);
    }

    // Listar empréstimos
    public function listarTodos(): array
    {
        $sql = $this->conexao->query(
            "SELECT
                emprestimos.*,
                usuarios.nome AS nome_usuario,
                livros.titulo AS titulo_livro
             FROM emprestimos
             INNER JOIN usuarios
                ON emprestimos.usuario_id = usuarios.id
             INNER JOIN livros
                ON emprestimos.livro_id = livros.id
             ORDER BY emprestimos.data_inicio DESC"
        );

        return $sql->fetchAll(PDO::FETCH_ASSOC);
    }
}

?>