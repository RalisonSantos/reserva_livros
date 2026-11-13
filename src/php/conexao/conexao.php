<?php
$host = "127.0.0.1";
$porta = "3306";
$banco = "biblioteca_digital";
$usuario = "root";
$senha = ""; // Informe a senha do MySQL, se houver.

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$porta;dbname=$banco;charset=utf8mb4",
        $usuario,
        $senha
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $erro) {
    die("Erro na conexão. Confira os dados de php/conexao/conexao.php.");
}
?>
