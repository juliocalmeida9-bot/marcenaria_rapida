<?php

require_once __DIR__ . '/config.php';

$host = DB_HOST;
$user = DB_USER;
$pass = DB_PASS;
$dbName = 'marcenaria_rapida';

try {
    // 1. Connect without database selecting
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 2. Create Database
    echo "Criando banco de dados '$dbName'...<br>";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Banco de dados criado com sucesso!<br>";

    // 3. Connect to the new database
    $pdo->exec("USE `$dbName`;");
    $pdo = new PDO("mysql:host=$host;dbname=$dbName", $user, $pass);

    // 4. Run Schema
    $schemaFile = __DIR__ . '/database/schema.sql';
    if (file_exists($schemaFile)) {
        echo "Executando schema.sql...<br>";
        $sql = file_get_contents($schemaFile);
        
        // Remove the CREATE DATABASE and USE lines from schema if they exist to avoid conflicts
        $sql = preg_replace('/CREATE DATABASE IF NOT EXISTS.*;/i', '', $sql);
        $sql = preg_replace('/USE .*; /i', '', $sql);
        
        $pdo->exec($sql);
        echo "Tabelas criadas com sucesso!<br>";
    } else {
        echo "Aviso: arquivo database/schema.sql não encontrado.<br>";
    }

    echo "<strong>Tudo pronto!</strong> Agora você pode testar o projeto no index.html.";

} catch (PDOException $e) {
    echo "Erro: " . $e->getMessage();
}
