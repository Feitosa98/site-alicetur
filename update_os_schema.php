<?php
require_once 'config/db_alice.php';

try {
    $pdo->exec("ALTER TABLE ordens_servico ADD COLUMN numero_nf VARCHAR(50) DEFAULT NULL");
    $pdo->exec("ALTER TABLE ordens_servico ADD COLUMN data_nf DATE DEFAULT NULL");
    echo "Colunas 'numero_nf' e 'data_nf' adicionadas com sucesso.\n";
} catch (PDOException $e) {
    echo "Erro (pode já existir): " . $e->getMessage() . "\n";
}
?>