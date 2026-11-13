<?php
class Categoria {
    private $conexao;

    public function __construct($pdo) {
        $this->conexao = $pdo;
    }

    public function listar() {
        return $this->conexao
            ->query("SELECT * FROM categorias ORDER BY id DESC")
            ->fetchAll();
    }

    public function buscar($id) {
        $sql = $this->conexao->prepare("SELECT * FROM categorias WHERE id = :id");
        $sql->execute([":id" => $id]);
        return $sql->fetch();
    }

    public function cadastrar($nome, $descricao) {
        $sql = $this->conexao->prepare(
            "INSERT INTO categorias (nome, descricao)
             VALUES (:nome, :descricao)"
        );
        return $sql->execute([
            ":nome" => $nome,
            ":descricao" => $descricao
        ]);
    }

    public function editar($id, $nome, $descricao) {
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

    public function excluir($id) {
        $sql = $this->conexao->prepare("DELETE FROM categorias WHERE id = :id");
        return $sql->execute([":id" => $id]);
    }
}
?>
