<?php

namespace App\Models;

use PDO;

class Reserva
{
    private PDO $conexao;

    public function __construct(PDO $pdo)
    {
        $this->conexao = $pdo;
    }

    // Verifica se o livro possui empréstimo ativo ou atrasado
    private function possuiEmprestimoAtivo(int $livroId): bool
    {
        $sql = $this->conexao->prepare(
            "SELECT id FROM emprestimos
             WHERE livro_id = :livro_id
             AND status IN ('ATIVO', 'ATRASADO')
             LIMIT 1"
        );

        $sql->execute([":livro_id" => $livroId]);

        return (bool) $sql->fetch();
    }

    // Verifica se outro aluno já possui uma reserva ativa
    private function possuiOutraReserva(
        int $livroId,
        ?int $reservaIgnorada = null
    ): bool {

        $sql = $this->conexao->prepare(
            "SELECT id FROM reservas
             WHERE livro_id = :livro_id
             AND status IN ('PENDENTE', 'APROVADA', 'ATIVA')
             AND (
                 :reserva_ignorada_check_null IS NULL
                 OR id <> :reserva_ignorada_compare
             )
             LIMIT 1"
        );

        $sql->execute([
            ":livro_id" => $livroId,
            ":reserva_ignorada_check_null" => $reservaIgnorada,
            ":reserva_ignorada_compare" => $reservaIgnorada
        ]);

        return (bool) $sql->fetch();
    }

    // Cadastrar uma solicitação de reserva
    public function cadastrar(int $usuarioId, int $livroId): bool
    {
        try {
            $this->conexao->beginTransaction();

            // Verifica se o usuário está ativo.
            $sql = $this->conexao->prepare(
                "SELECT id FROM usuarios
                 WHERE id = :usuario_id AND ativo = 1
                 FOR UPDATE"
            );

            $sql->execute([":usuario_id" => $usuarioId]);

            if (!$sql->fetch()) {
                throw new \RuntimeException(
                    "Não é possível solicitar uma reserva com uma conta desativada."
                );
            }

            // Verifica se o livro existe.
            $sql = $this->conexao->prepare(
                "SELECT id FROM livros
                 WHERE id = :livro_id
                 FOR UPDATE"
            );

            $sql->execute([":livro_id" => $livroId]);

            if (!$sql->fetch()) {
                throw new \RuntimeException("Livro não encontrado.");
            }

            // Verifica se o aluno já possui reserva para este livro.
            $sql = $this->conexao->prepare(
                "SELECT id FROM reservas
                 WHERE usuario_id = :usuario_id
                 AND livro_id = :livro_id
                 AND status IN ('PENDENTE', 'APROVADA', 'ATIVA')
                 LIMIT 1"
            );

            $sql->execute([
                ":usuario_id" => $usuarioId,
                ":livro_id" => $livroId
            ]);

            if ($sql->fetch()) {
                throw new \RuntimeException(
                    "Você já possui uma reserva para este livro."
                );
            }

            // Verifica se existe empréstimo ativo.
            if ($this->possuiEmprestimoAtivo($livroId)) {
                throw new \RuntimeException(
                    "Este livro está emprestado e não está disponível."
                );
            }

            // Verifica se outro aluno já reservou o livro.
            if ($this->possuiOutraReserva($livroId)) {
                throw new \RuntimeException(
                    "Este livro já possui uma reserva em andamento."
                );
            }

            // Registra a solicitação.
            $sql = $this->conexao->prepare(
                "INSERT INTO reservas (usuario_id, livro_id, status)
                 VALUES (:usuario_id, :livro_id, 'PENDENTE')"
            );

            $resultado = $sql->execute([
                ":usuario_id" => $usuarioId,
                ":livro_id" => $livroId
            ]);

            $this->conexao->commit();

            return $resultado;

        } catch (\Throwable $e) {
            if ($this->conexao->inTransaction()) {
                $this->conexao->rollBack();
            }

            throw $e;
        }
    }

    // Listar as reservas de um aluno
    public function listarPorUsuario(int $usuarioId): array
    {
        $sql = $this->conexao->prepare(
            "SELECT
                reservas.*,
                livros.titulo AS titulo_livro
             FROM reservas
             INNER JOIN livros ON reservas.livro_id = livros.id
             WHERE reservas.usuario_id = :usuario_id
             ORDER BY reservas.data_reserva DESC"
        );

        $sql->execute([
            ":usuario_id" => $usuarioId
        ]);

        return $sql->fetchAll();
    }

    // Listar todas as reservas para o bibliotecário
    public function listarTodas(): array
    {
        $sql = $this->conexao->query(
            "SELECT
                reservas.*,
                usuarios.nome AS nome_usuario,
                livros.titulo AS titulo_livro
             FROM reservas
             INNER JOIN usuarios ON reservas.usuario_id = usuarios.id
             INNER JOIN livros ON reservas.livro_id = livros.id
             ORDER BY reservas.data_reserva DESC"
        );

        return $sql->fetchAll();
    }

    // Aprovar uma reserva
    public function aprovar(
        int $id,
        string $localRetirada,
        string $dataRetirada
    ): bool {

        if (trim($localRetirada) === "") {
            throw new \InvalidArgumentException(
                "Informe o local de retirada."
            );
        }

        $data = \DateTime::createFromFormat(
            "Y-m-d\TH:i",
            $dataRetirada
        );

        if (!$data || $data->format("Y-m-d\TH:i") !== $dataRetirada) {
            throw new \InvalidArgumentException(
                "Data de retirada inválida."
            );
        }

        if ($data <= new \DateTime()) {
            throw new \InvalidArgumentException(
                "A retirada deve ser agendada para uma data futura."
            );
        }

        try {
            $this->conexao->beginTransaction();

            // Busca o usuário e o livro da reserva.
            $sql = $this->conexao->prepare(
                "SELECT usuario_id, livro_id
                 FROM reservas
                 WHERE id = :id AND status = 'PENDENTE'"
            );

            $sql->execute([":id" => $id]);
            $reserva = $sql->fetch(PDO::FETCH_ASSOC);

            if (!$reserva) {
                throw new \RuntimeException(
                    "Reserva não encontrada ou já processada."
                );
            }

            $usuarioId = (int) $reserva["usuario_id"];
            $livroId = (int) $reserva["livro_id"];

            // Impede aprovação para usuários desativados.
            $sql = $this->conexao->prepare(
                "SELECT id FROM usuarios
                 WHERE id = :usuario_id AND ativo = 1
                 FOR UPDATE"
            );

            $sql->execute([":usuario_id" => $usuarioId]);

            if (!$sql->fetch()) {
                throw new \RuntimeException(
                    "Não é possível aprovar esta reserva: a conta do usuário está desativada."
                );
            }

            // Bloqueia o livro durante a aprovação.
            $sql = $this->conexao->prepare(
                "SELECT id FROM livros
                 WHERE id = :livro_id
                 FOR UPDATE"
            );

            $sql->execute([":livro_id" => $livroId]);

            if (!$sql->fetch()) {
                throw new \RuntimeException("Livro não encontrado.");
            }

            // Confirma que a reserva continua pendente.
            $sql = $this->conexao->prepare(
                "SELECT id FROM reservas
                 WHERE id = :id AND status = 'PENDENTE'
                 FOR UPDATE"
            );

            $sql->execute([":id" => $id]);

            if (!$sql->fetch()) {
                throw new \RuntimeException(
                    "Esta reserva já foi processada."
                );
            }

            if ($this->possuiEmprestimoAtivo($livroId)) {
                throw new \RuntimeException(
                    "Não é possível aprovar: o livro está emprestado."
                );
            }

            if ($this->possuiOutraReserva($livroId, $id)) {
                throw new \RuntimeException(
                    "Não é possível aprovar: outro aluno já possui uma reserva para este livro."
                );
            }

            // Aprova a reserva.
            $sql = $this->conexao->prepare(
                "UPDATE reservas
                 SET status = 'APROVADA',
                     local_retirada = :local,
                     data_retirada = :data
                 WHERE id = :id AND status = 'PENDENTE'"
            );

            $sql->execute([
                ":local" => trim($localRetirada),
                ":data" => $data->format("Y-m-d H:i:s"),
                ":id" => $id
            ]);

            if ($sql->rowCount() === 0) {
                throw new \RuntimeException(
                    "Não foi possível aprovar a reserva."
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

    // Recusar uma reserva
    public function recusar(int $id): bool
    {
        $sql = $this->conexao->prepare(
            "UPDATE reservas
             SET status = 'RECUSADA'
             WHERE id = :id AND status = 'PENDENTE'"
        );

        $sql->execute([":id" => $id]);

        return $sql->rowCount() > 0;
    }

    // Listar reservas aprovadas que aguardam retirada
    public function listarAprovadas(): array
    {
        $sql = $this->conexao->query(
            "SELECT
                reservas.*,
                usuarios.nome AS nome_usuario,
                livros.titulo AS titulo_livro
             FROM reservas
             INNER JOIN usuarios
                ON reservas.usuario_id = usuarios.id
             INNER JOIN livros
                ON reservas.livro_id = livros.id
             WHERE reservas.status = 'APROVADA'
             ORDER BY reservas.data_retirada ASC"
        );

        return $sql->fetchAll(PDO::FETCH_ASSOC);
    }

    // Cancelar uma reserva pendente ou aprovada
    public function cancelar(int $id): bool
    {
        try {
            $this->conexao->beginTransaction();

            // Descobre o livro relacionado à reserva.
            $sql = $this->conexao->prepare(
                "SELECT livro_id FROM reservas WHERE id = :id"
            );

            $sql->execute([":id" => $id]);
            $reserva = $sql->fetch(PDO::FETCH_ASSOC);

            if (!$reserva) {
                throw new \RuntimeException("Reserva não encontrada.");
            }

            $livroId = (int) $reserva["livro_id"];

            // Bloqueia o livro durante o cancelamento.
            $sql = $this->conexao->prepare(
                "SELECT id FROM livros
                 WHERE id = :livro_id
                 FOR UPDATE"
            );

            $sql->execute([":livro_id" => $livroId]);

            // Bloqueia e verifica novamente a reserva.
            $sql = $this->conexao->prepare(
                "SELECT status FROM reservas
                 WHERE id = :id
                 FOR UPDATE"
            );

            $sql->execute([":id" => $id]);
            $reserva = $sql->fetch(PDO::FETCH_ASSOC);

            if (
                !$reserva ||
                !in_array($reserva["status"], ["PENDENTE", "APROVADA"], true)
            ) {
                throw new \RuntimeException(
                    "Esta reserva não pode mais ser cancelada."
                );
            }

            // Impede cancelar uma reserva que já virou empréstimo.
            if ($this->possuiEmprestimoAtivo($livroId)) {
                throw new \RuntimeException(
                    "Não é possível cancelar: existe um empréstimo ativo para este livro."
                );
            }

            $sql = $this->conexao->prepare(
                "UPDATE reservas
                 SET status = 'CANCELADA'
                 WHERE id = :id"
            );

            $sql->execute([":id" => $id]);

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