<?php
class Autor {
    private $conexao;

    public function __construct($pdo) {
        $this->conexao = $pdo;
    }

    public function listar() {
        return $this->conexao
            ->query("SELECT * FROM autores ORDER BY id DESC")
            ->fetchAll();
    }

    public function buscar($id) {
        $sql = $this->conexao->prepare("SELECT * FROM autores WHERE id = :id");
        $sql->execute([":id" => $id]);
        return $sql->fetch();
    }

    public function cadastrar($nome, $biografia) {
        $sql = $this->conexao->prepare(
            "INSERT INTO autores (nome, biografia)
             VALUES (:nome, :biografia)"
        );
        return $sql->execute([
            ":nome" => $nome,
            ":biografia" => $biografia
        ]);
    }

    public function editar($id, $nome, $biografia) {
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

    public function excluir($id) {
        $sql = $this->conexao->prepare("DELETE FROM autores WHERE id = :id");
        return $sql->execute([":id" => $id]);
    }
}
?>
