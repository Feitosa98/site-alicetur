<?php
// Configurações do Banco de Dados Alicetur
$host = 'localhost';
$dbname = 'alicetur_db';
$username = 'root';
$password = '';

try {
    // Configurações Regionais (Correção)
    setlocale(LC_TIME, 'pt_BR', 'pt_BR.utf-8', 'pt_BR.utf-8', 'portuguese');
    date_default_timezone_set('America/Manaus');

    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);

    // Configurações de erro e fetch
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Em produção, não exibir detalhes do erro
    die("Erro de conexão: " . $e->getMessage());
}
?>