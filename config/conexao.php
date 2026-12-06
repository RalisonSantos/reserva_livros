<?php

$host = "127.0.0.1";
$porta = "3306";
$banco = "biblioteca_digital";
$usuario = "root";
$senha = "";

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$porta;dbname=$banco;charset=utf8mb4",
        $usuario,
        $senha
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    return $pdo;

} catch (PDOException $erro) {
    error_log($erro->getMessage());
    throw new RuntimeException("Não foi possível conectar ao banco de dados.");
}

?>