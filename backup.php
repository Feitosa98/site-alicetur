<?php
// session_start(); // Removido pois auth_check já inicia
require_once 'auth_check.php'; // Inverter ordem para garantir sessão primeiro
require_once 'config/db_alice.php';

// Criar pasta de backups se não existir
if (!file_exists('backups')) {
    mkdir('backups', 0777, true);
}

$message = '';

// --- LÓGICA DE BACKUP (PDO Version) ---
if (isset($_POST['backup'])) {
    try {
        $tables = array();
        $query = $pdo->query("SHOW TABLES");
        while ($row = $query->fetch(PDO::FETCH_NUM)) {
            $tables[] = $row[0];
        }

        $return = "";
        foreach ($tables as $table) {
            $stmt = $pdo->query("SELECT * FROM " . $table);
            $num_fields = $stmt->columnCount();

            $return .= "DROP TABLE IF EXISTS " . $table . ";";
            $row2 = $pdo->query("SHOW CREATE TABLE " . $table)->fetch(PDO::FETCH_NUM);
            $return .= "\n\n" . $row2[1] . ";\n\n";

            while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
                $return .= "INSERT INTO " . $table . " VALUES(";
                for ($j = 0; $j < $num_fields; $j++) {
                    $row[$j] = addslashes($row[$j]);
                    $row[$j] = str_replace("\n", "\\n", $row[$j]);
                    if (isset($row[$j])) {
                        $return .= '"' . $row[$j] . '"';
                    } else {
                        $return .= '""';
                    }
                    if ($j < ($num_fields - 1)) {
                        $return .= ',';
                    }
                }
                $return .= ");\n";
            }
            $return .= "\n\n\n";
        }

        $filename = 'backups/backup_alicetur_' . date("Y-m-d_H-i-s") . '.sql';
        $handle = fopen($filename, 'w+');
        fwrite($handle, $return);
        fclose($handle);

        $message = "<div class='alert alert-success'>Backup criado com sucesso: <strong>" . basename($filename) . "</strong></div>";
    } catch (Exception $e) {
        $message = "<div class='alert alert-danger'>Erro ao criar backup: " . $e->getMessage() . "</div>";
    }
}

// --- LÓGICA DE RESTORE (PDO Version) ---
if (isset($_POST['restore']) && isset($_FILES['sql_file'])) {
    $file = $_FILES['sql_file'];

    if ($file['error'] === UPLOAD_ERR_OK) {
        $filename = $file['tmp_name'];
        $sqlContent = file_get_contents($filename);

        try {
            // Desativar checks de chave estrangeira temporariamente
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

            $sqlQueries = explode(';', $sqlContent);

            foreach ($sqlQueries as $query) {
                $query = trim($query);
                if (!empty($query)) {
                    $pdo->exec($query);
                }
            }

            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            $message = "<div class='alert alert-success'>Banco de dados restaurado com sucesso!</div>";
        } catch (PDOException $e) {
            $message = "<div class='alert alert-danger'>Erro ao restaurar: " . $e->getMessage() . "</div>";
        }
    } else {
        $message = "<div class='alert alert-danger'>Erro no upload do arquivo.</div>";
    }
}

// --- DELETAR BACKUP ---
if (isset($_GET['delete'])) {
    $fileToDelete = 'backups/' . basename($_GET['delete']);
    if (file_exists($fileToDelete)) {
        unlink($fileToDelete);
        $message = "<div class='alert alert-success'>Arquivo deletado com sucesso.</div>";
    }
}

// Listar arquivos
$backupFiles = glob('backups/*.sql');
rsort($backupFiles); // Mais recentes primeiro
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Backup - Alicetur</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="style_premium.css" rel="stylesheet">

    <style>
        .backup-card {
            border-left: 5px solid #0d6efd;
            transition: transform 0.2s;
        }

        .backup-card:hover {
            transform: translateX(5px);
        }

        .btn-restore {
            background-color: #dc3545;
            color: white;
        }

        .btn-restore:hover {
            background-color: #bb2d3b;
            color: white;
        }
    </style>
</head>

<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-custom sticky-top mb-4">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="dashboard.php">
                <img src="logo_alicetur_v3.png" alt="Alicetur" height="40" class="me-2">
                Painel Administrativo
            </a>
            <a href="dashboard.php" class="btn btn-outline-primary"><i class="fas fa-arrow-left me-2"></i> Voltar</a>
        </div>
    </nav>

    <div class="container py-4">
        <h2 class="mb-4 fw-bold text-primary"><i class="fas fa-database me-2"></i> Backup & Restore</h2>

        <?php echo $message; ?>

        <div class="row g-4">
            <!-- Coluna Gerar Backup -->
            <div class="col-md-5">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0 fw-bold"><i class="fas fa-save me-2"></i> Novo Backup</h5>
                    </div>
                    <div class="card-body text-center d-flex flex-column justify-content-center p-5">
                        <p class="text-muted mb-4">Clique abaixo para gerar um backup completo instantâneo do banco de
                            dados.</p>
                        <form method="POST">
                            <button type="submit" name="backup"
                                class="btn btn-primary btn-lg w-100 py-3 rounded-pill shadow">
                                <i class="fas fa-cloud-download-alt me-2 fs-4"></i><br>Gerar Backup Agora
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Coluna Restaurar -->
            <div class="col-md-7">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0 fw-bold"><i class="fas fa-history me-2"></i> Restaurar Banco</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center">
                            <i class="fas fa-exclamation-triangle fs-3 me-3 text-warning"></i>
                            <div>
                                <strong>Atenção!</strong> A restauração irá substituir TODAS as informações atuais pelos
                                dados do arquivo selecionado.
                            </div>
                        </div>

                        <form method="POST" enctype="multipart/form-data" class="mb-4 border p-4 rounded bg-white"
                            onsubmit="return confirm('ATENÇÃO EXTREMA: Você tem certeza que deseja restaurar? Todos os dados atuais serão PERDIDOS e substituídos pelo backup. Continuar?');">
                            <label class="form-label fw-bold">Carregar arquivo .sql:</label>
                            <div class="input-group">
                                <input type="file" name="sql_file" class="form-control" accept=".sql" required>
                                <button type="submit" name="restore" class="btn btn-danger">
                                    <i class="fas fa-upload me-2"></i> Restaurar
                                </button>
                            </div>
                        </form>

                        <h6 class="fw-bold mt-4 mb-3 ps-2 border-start border-3 border-primary">Histórico de Backups
                            Locais</h6>
                        <div class="list-group">
                            <?php if (empty($backupFiles)): ?>
                                <div class="text-center text-muted py-3">Nenhum backup encontrado.</div>
                            <?php else: ?>
                                <?php foreach ($backupFiles as $file): ?>
                                    <div
                                        class="list-group-item list-group-item-action d-flex justify-content-between align-items-center bg-white border-bottom py-3">
                                        <div>
                                            <i class="fas fa-file-invoice text-muted me-3"></i>
                                            <strong><?php echo basename($file); ?></strong>
                                            <div class="small text-muted mt-1">
                                                <i class="far fa-clock me-1"></i>
                                                <?php echo date("d/m/Y H:i", filemtime($file)); ?> |
                                                <i class="fas fa-weight-hanging me-1"></i>
                                                <?php echo round(filesize($file) / 1024, 2) . ' KB'; ?>
                                            </div>
                                        </div>
                                        <div class="btn-group">
                                            <a href="<?php echo $file; ?>" download class="btn btn-sm btn-outline-success"
                                                title="Baixar">
                                                <i class="fas fa-download"></i>
                                            </a>
                                            <a href="?delete=<?php echo basename($file); ?>"
                                                class="btn btn-sm btn-outline-danger" title="Excluir"
                                                onclick="return confirm('Tem certeza que deseja excluir este arquivo?');">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>