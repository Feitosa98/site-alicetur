<?php
require_once 'config/db_alice.php';

try {
    // 1. Tabela MANUTENCOES
    $sqlManutencoes = "CREATE TABLE IF NOT EXISTS manutencoes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        veiculo_id INT NOT NULL,
        tipo ENUM('preventiva', 'corretiva', 'outros') NOT NULL,
        descricao TEXT,
        valor DECIMAL(10,2) NOT NULL,
        km_realizado INT,
        data_manutencao DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (veiculo_id) REFERENCES veiculos(id)
    )";
    $pdo->exec($sqlManutencoes);
    echo "Tabela 'manutencoes' verificada.\n";

    // 2. Tabela CATEGORIAS (para Financeiro)
    $sqlCategorias = "CREATE TABLE IF NOT EXISTS categorias (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nome VARCHAR(50) NOT NULL,
        tipo ENUM('entrada', 'saida') NOT NULL,
        cor VARCHAR(20) DEFAULT 'secondary'
    )";
    $pdo->exec($sqlCategorias);
    echo "Tabela 'categorias' verificada.\n";

    // Inserir categorias padrão se vazia
    $countCat = $pdo->query("SELECT COUNT(*) FROM categorias")->fetchColumn();
    if ($countCat == 0) {
        $pdo->exec("INSERT INTO categorias (nome, tipo, cor) VALUES 
            ('Serviços Prestados', 'entrada', 'success'),
            ('Locação', 'entrada', 'primary'),
            ('Combustível', 'saida', 'warning'),
            ('Manutenção', 'saida', 'danger'),
            ('Salários', 'saida', 'info'),
            ('Administrativo', 'saida', 'secondary')
        ");
        echo "Categorias padrão inseridas.\n";
    }

    // 3. Tabela FINANCEIRO
    $sqlFinanceiro = "CREATE TABLE IF NOT EXISTS financeiro (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tipo ENUM('entrada', 'saida') NOT NULL,
        descricao VARCHAR(255) NOT NULL,
        valor DECIMAL(10,2) NOT NULL,
        data_registro DATETIME DEFAULT CURRENT_TIMESTAMP,
        categoria_id INT,
        ordem_servico_id INT,
        FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL
        -- FOREIGN KEY (ordem_servico_id) REFERENCES ordens_servico(id) ON DELETE SET NULL -- Opcional, pode ser só referência lógica
    )";
    $pdo->exec($sqlFinanceiro);
    echo "Tabela 'financeiro' verificada.\n";

    // 4. Tabela ANEXOS (para Financeiro)
    $sqlAnexos = "CREATE TABLE IF NOT EXISTS anexos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        financeiro_id INT NOT NULL,
        caminho_arquivo VARCHAR(255) NOT NULL,
        nome_original VARCHAR(255),
        tipo_arquivo VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (financeiro_id) REFERENCES financeiro(id) ON DELETE CASCADE
    )";
    $pdo->exec($sqlAnexos);
    echo "Tabela 'anexos' verificada.\n";

} catch (PDOException $e) {
    die("Erro: " . $e->getMessage());
}
?>