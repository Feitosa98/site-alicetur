<?php
require_once 'config/db_alice.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS abastecimentos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        veiculo_id INT NOT NULL,
        motorista_id INT DEFAULT NULL,
        data_abastecimento DATETIME DEFAULT CURRENT_TIMESTAMP,
        litros DECIMAL(10,2) NOT NULL,
        valor_litro DECIMAL(10,3) NOT NULL,
        valor_total DECIMAL(10,2) NOT NULL,
        tipo_combustivel ENUM('diesel', 'gasolina', 'etanol', 'gnv', 'arla') DEFAULT 'diesel',
        km_momento INT NOT NULL,
        posto VARCHAR(100),
        observacoes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (veiculo_id) REFERENCES veiculos(id) ON DELETE CASCADE,
        FOREIGN KEY (motorista_id) REFERENCES motoristas(id) ON DELETE SET NULL
    )";

    $pdo->exec($sql);
    echo "Tabela 'abastecimentos' criada com sucesso.\n";

} catch (PDOException $e) {
    echo "Erro: " . $e->getMessage() . "\n";
}
?>