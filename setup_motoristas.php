<?php
require_once 'config/db_alice.php';

try {
    // 1. Tabela Motoristas
    $sqlMotoristas = "CREATE TABLE IF NOT EXISTS motoristas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nome VARCHAR(100) NOT NULL,
        telefone VARCHAR(20),
        cnh VARCHAR(20),
        status ENUM('ativo', 'inativo') DEFAULT 'ativo',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sqlMotoristas);
    echo "Tabela 'motoristas' criada.\n";

    // 2. Adicionar Coluna motorista_id em OS (se não existir)
    try {
        $pdo->exec("ALTER TABLE ordens_servico ADD COLUMN motorista_id INT NULL AFTER veiculo_id");
        $pdo->exec("ALTER TABLE ordens_servico ADD CONSTRAINT fk_os_motorista FOREIGN KEY (motorista_id) REFERENCES motoristas(id) ON DELETE SET NULL");
        echo "Coluna 'motorista_id' adicionada em 'ordens_servico'.\n";
    } catch (Exception $e) {
        echo "Coluna 'motorista_id' provavelmente já existe.\n";
    }

} catch (PDOException $e) {
    die("Erro: " . $e->getMessage());
}
?>