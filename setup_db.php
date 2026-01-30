<?php
$host = 'localhost';
$user = 'root';
$pass = '';

try {
    // Conexão inicial sem banco para criar o Schema
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Conectado ao MySQL com sucesso.\n";

    // 1. Criar Banco
    $pdo->exec("CREATE DATABASE IF NOT EXISTS alicetur_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Banco de dados 'alicetur_db' verificado/criado.\n";

    // Conectar ao banco criado
    $pdo->exec("USE alicetur_db");

    // 2. Tabela Clientes
    $sqlClientes = "CREATE TABLE IF NOT EXISTS clientes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nome VARCHAR(100) NOT NULL,
        telefone VARCHAR(20),
        email VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sqlClientes);
    echo "Tabela 'clientes' verificada/criada.\n";

    // 3. Tabela Veículos
    $sqlVeiculos = "CREATE TABLE IF NOT EXISTS veiculos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        modelo VARCHAR(100) NOT NULL,
        placa VARCHAR(20) NOT NULL UNIQUE,
        capacidade INT,
        status ENUM('ativo', 'manutencao', 'viagem') DEFAULT 'ativo',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sqlVeiculos);
    echo "Tabela 'veiculos' verificada/criada.\n";

    // 4. Tabela Ordens de Serviço
    $sqlOS = "CREATE TABLE IF NOT EXISTS ordens_servico (
        id INT AUTO_INCREMENT PRIMARY KEY,
        cliente_id INT,
        veiculo_id INT,
        origem VARCHAR(150) NOT NULL,
        destino VARCHAR(150) NOT NULL,
        data_saida DATETIME,
        data_retorno DATETIME,
        valor DECIMAL(10, 2),
        status ENUM('orcamento', 'agendado', 'em_andamento', 'concluido', 'cancelado') DEFAULT 'orcamento',
        observacoes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL,
        FOREIGN KEY (veiculo_id) REFERENCES veiculos(id) ON DELETE SET NULL
    )";
    $pdo->exec($sqlOS);
    echo "Tabela 'ordens_servico' verificada/criada.\n";

    // 5. Inserir Dados Iniciais (Seed) se tabelas estiverem vazias

    // Check Clientes
    $stmt = $pdo->query("SELECT COUNT(*) FROM clientes");
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO clientes (nome, telefone, email) VALUES 
            ('Maria Silva', '(11) 99999-1234', 'maria@email.com'),
            ('João Souza', '(21) 98888-5678', 'joao@email.com')");
        echo "Dados iniciais de Clientes inseridos.\n";
    }

    // Check Veiculos
    $stmt = $pdo->query("SELECT COUNT(*) FROM veiculos");
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO veiculos (modelo, placa, capacidade, status) VALUES 
            ('Van Mercedes Sprinter', 'ABC-1234', 15, 'ativo'),
            ('Ônibus Volvo B7R', 'XYZ-9876', 44, 'ativo')");
        echo "Dados iniciais de Veículos inseridos.\n";
    }

    echo "\n--- Configuração concluída com sucesso! ---\n";

} catch (PDOException $e) {
    die("Erro: " . $e->getMessage());
}
?>