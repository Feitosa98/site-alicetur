<?php
require_once 'config/db_alice.php';

try {
    // 1. Tabela Usuarios
    $sqlUsuarios = "CREATE TABLE IF NOT EXISTS usuarios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario VARCHAR(50) NOT NULL UNIQUE,
        senha VARCHAR(255) NOT NULL,
        nivel ENUM('admin', 'colaborador') DEFAULT 'colaborador',
        ativo TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sqlUsuarios);
    echo "Tabela 'usuarios' verificada/criada.\n";

    // 2. Criar Admin Padrão
    $stmt = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE usuario = 'admin'");
    if ($stmt->fetchColumn() == 0) {
        $senhaHash = password_hash('admin', PASSWORD_DEFAULT);
        $pdo->exec("INSERT INTO usuarios (usuario, senha, nivel) VALUES ('admin', '$senhaHash', 'admin')");
        echo "Usuário 'admin' criado com a senha padrão 'admin'.\n";
    } else {
        echo "Usuário 'admin' já existe.\n";
    }

} catch (PDOException $e) {
    die("Erro: " . $e->getMessage());
}
?>