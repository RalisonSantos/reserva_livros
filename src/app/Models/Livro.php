<?php

namespace App\Models;

use PDO;
use InvalidArgumentException;

class Livro
{
    private PDO $conexao;

    public function __construct(PDO $pdo)
    {
        $this->conexao = $pdo;
    }

    public function listar(): array
    {
        $sql = "SELECT
                    livros.*,
                    autores.nome AS nome_autor,
                    categorias.nome AS nome_categoria,
                    bibliotecarios.nome AS nome_bibliotecario
                FROM livros
                INNER JOIN autores ON livros.autor_id = autores.id
                INNER JOIN categorias ON livros.categoria_id = categorias.id
                INNER JOIN bibliotecarios ON livros.bibliotecario_id = bibliotecarios.id
                ORDER BY livros.id DESC";

        return $this->conexao->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buscarParaConsulta(string $termo): array
    {
        $termo = trim($termo);

        if ($termo === "") {
            return $this->listar();
        }

        $sql = "SELECT
                    livros.*,
                    autores.nome AS nome_autor,
                    categorias.nome AS nome_categoria,
                    bibliotecarios.nome AS nome_bibliotecario
                FROM livros
                INNER JOIN autores ON livros.autor_id = autores.id
                INNER JOIN categorias ON livros.categoria_id = categorias.id
                INNER JOIN bibliotecarios ON livros.bibliotecario_id = bibliotecarios.id
                WHERE livros.titulo LIKE :titulo
                   OR autores.nome LIKE :autor
                   OR categorias.nome LIKE :categoria
                ORDER BY livros.id DESC";

        $consulta = $this->conexao->prepare($sql);
        $busca = "%" . $termo . "%";

        $consulta->execute([
            "titulo" => $busca,
            "autor" => $busca,
            "categoria" => $busca
        ]);

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buscar(int $id): array|false
    {
        $sql = "SELECT * FROM livros WHERE id = :id";

        $consulta = $this->conexao->prepare($sql);
        $consulta->execute(['id' => $id]);

        return $consulta->fetch(PDO::FETCH_ASSOC);
    }

    public function cadastrar(
        string $titulo,
        int $autorId,
        int $categoriaId,
        int $bibliotecarioId,
        ?string $isbn,
        ?int $anoPublicacao,
        ?string $descricao,
        ?string $arquivo
    ): bool {
        $titulo = trim($titulo);
        $isbn = $isbn !== null ? trim($isbn) : null;
        $descricao = $descricao !== null ? trim($descricao) : null;
        $arquivo = $arquivo !== null ? trim($arquivo) : null;

        $this->validarDados(
            $titulo,
            $autorId,
            $categoriaId,
            $bibliotecarioId,
            $isbn,
            $anoPublicacao,
            $arquivo
        );

        $sql = "INSERT INTO livros
                (titulo, autor_id, categoria_id, bibliotecario_id,
                 isbn, ano_publicacao, descricao, arquivo)
                VALUES
                (:titulo, :autor_id, :categoria_id, :bibliotecario_id,
                 :isbn, :ano_publicacao, :descricao, :arquivo)";

        $consulta = $this->conexao->prepare($sql);

        return $consulta->execute([
            'titulo' => $titulo,
            'autor_id' => $autorId,
            'categoria_id' => $categoriaId,
            'bibliotecario_id' => $bibliotecarioId,
            'isbn' => $isbn ?: null,
            'ano_publicacao' => $anoPublicacao,
            'descricao' => $descricao ?: null,
            'arquivo' => $arquivo ?: null
        ]);
    }

    public function editar(
        int $id,
        string $titulo,
        int $autorId,
        int $categoriaId,
        ?string $isbn,
        ?int $anoPublicacao,
        ?string $descricao,
        ?string $arquivo
    ): bool {
        $titulo = trim($titulo);
        $isbn = $isbn !== null ? trim($isbn) : null;
        $descricao = $descricao !== null ? trim($descricao) : null;
        $arquivo = $arquivo !== null ? trim($arquivo) : null;

        $this->validarDados(
            $titulo,
            $autorId,
            $categoriaId,
            1,
            $isbn,
            $anoPublicacao,
            $arquivo
        );

        if ($id <= 0) {
            throw new InvalidArgumentException("ID do livro inválido.");
        }

        $sql = "UPDATE livros SET
                    titulo = :titulo,
                    autor_id = :autor_id,
                    categoria_id = :categoria_id,
                    isbn = :isbn,
                    ano_publicacao = :ano_publicacao,
                    descricao = :descricao,
                    arquivo = :arquivo
                WHERE id = :id";

        $consulta = $this->conexao->prepare($sql);

        return $consulta->execute([
            'id' => $id,
            'titulo' => $titulo,
            'autor_id' => $autorId,
            'categoria_id' => $categoriaId,
            'isbn' => $isbn ?: null,
            'ano_publicacao' => $anoPublicacao,
            'descricao' => $descricao ?: null,
            'arquivo' => $arquivo ?: null
        ]);
    }

    public function excluir(int $id): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException("ID do livro inválido.");
        }

        $consulta = $this->conexao->prepare(
            "DELETE FROM livros WHERE id = :id"
        );

        return $consulta->execute(['id' => $id]);
    }

    private function validarDados(
        string $titulo,
        int $autorId,
        int $categoriaId,
        int $bibliotecarioId,
        ?string $isbn,
        ?int $anoPublicacao,
        ?string $arquivo
    ): void {
        if ($titulo === "") {
            throw new InvalidArgumentException("O título do livro é obrigatório.");
        }

        if (mb_strlen($titulo) > 150) {
            throw new InvalidArgumentException("O título deve ter no máximo 150 caracteres.");
        }

        if ($autorId <= 0 || $categoriaId <= 0 || $bibliotecarioId <= 0) {
            throw new InvalidArgumentException("Selecione um autor e uma categoria válidos.");
        }

        if ($isbn !== null && mb_strlen($isbn) > 20) {
            throw new InvalidArgumentException("O ISBN deve ter no máximo 20 caracteres.");
        }

        if (
            $anoPublicacao !== null &&
            ($anoPublicacao < 1901 || $anoPublicacao > 2155)
        ) {
            throw new InvalidArgumentException("O ano de publicação é inválido.");
        }

        if ($arquivo !== null && mb_strlen($arquivo) > 255) {
            throw new InvalidArgumentException("O caminho do arquivo é muito longo.");
        }
    }
}
?>