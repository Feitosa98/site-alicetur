<?php
require_once 'config/db_alice.php';

try {
    $pdo->exec("ALTER TABLE veiculos ADD COLUMN km_atual INT DEFAULT 0");
    echo "Coluna 'km_atual' adicionada com sucesso.\n";
} catch (PDOException $e) {
    if ($e->getCode() == '42S21') { // Duplicate column
        echo "Coluna 'km_atual' já existe.\n";
    } else {
        echo "Erro: " . $e->getMessage() . "\n";
    }
}
?>