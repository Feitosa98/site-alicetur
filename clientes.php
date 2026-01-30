<?php
require_once 'auth_check.php';
require_once 'config/db_alice.php';
// session_start(); // Já iniciado no auth_check

// Processar Formulário de Novo Cliente
$mensagem = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'create') {
    try {
        $sql = "INSERT INTO clientes (nome, telefone, email) VALUES (?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $_POST['nome'],
            $_POST['telefone'],
            $_POST['email']
        ]);
        $mensagem = '<div class="alert alert-success alert-dismissible fade show">Cliente cadastrado com sucesso! <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    } catch (PDOException $e) {
        $mensagem = '<div class="alert alert-danger alert-dismissible fade show">Erro ao cadastrar: ' . $e->getMessage() . ' <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

// Buscar Lista de Clientes
$clientes = $pdo->query("SELECT * FROM clientes ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clientes - Alicetur</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style_premium.css" rel="stylesheet"> <!-- Premium Theme -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
        }

        .navbar-premium {
            background: #fff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .navbar-brand {
            color: #0d6efd !important;
            font-weight: 700;
        }

        .card-premium {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .avatar-initial {
            width: 40px;
            height: 40px;
            background-color: #e9ecef;
            color: #495057;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            border-radius: 50%;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-premium mb-4">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-arrow-left me-2"></i> Alicetur</a>
            <span class="navbar-text fw-bold">Gestão de Clientes</span>
        </div>
    </nav>

    <div class="container">

        <?php echo $mensagem; ?>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="h4 mb-0 fw-bold text-dark">Carteira de Clientes</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNovoCliente">
                <i class="fas fa-plus me-2"></i> Novo Cliente
            </button>
        </div>

        <div class="row g-4">
            <?php foreach ($clientes as $c): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm hover-shadow transition-all">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center mb-4">
                                <div class="avatar-circle me-3 bg-primary bg-opacity-10 text-primary fw-bold d-flex align-items-center justify-content-center"
                                    style="width: 50px; height: 50px; font-size: 1.2rem; border-radius: 50%;">
                                    <?php echo strtoupper(substr($c['nome'], 0, 1)); ?>
                                </div>
                                <div class="overflow-hidden">
                                    <h5 class="card-title fw-bold mb-0 text-truncate"
                                        title="<?php echo htmlspecialchars($c['nome']); ?>">
                                        <?php echo htmlspecialchars($c['nome']); ?>
                                    </h5>
                                    <small class="text-muted">Cliente desde
                                        <?php echo date('Y', strtotime($c['created_at'])); ?></small>
                                </div>
                            </div>

                            <div class="mb-4">
                                <div class="d-flex align-items-center mb-2 text-muted">
                                    <i class="fas fa-phone-alt me-3 text-secondary" style="width: 20px;"></i>
                                    <span><?php echo htmlspecialchars($c['telefone']); ?></span>
                                </div>
                                <div class="d-flex align-items-center text-muted">
                                    <i class="fas fa-envelope me-3 text-secondary" style="width: 20px;"></i>
                                    <span class="text-truncate"><?php echo htmlspecialchars($c['email']); ?></span>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                                <small class="text-muted">
                                    <i class="far fa-calendar me-1"></i>
                                    <?php echo date('d/m/Y', strtotime($c['created_at'])); ?>
                                </small>
                                <div class="d-flex gap-2">
                                    <a href="cliente_detalhes.php?id=<?php echo $c['id']; ?>"
                                        class="btn btn-sm btn-light text-primary border" title="Ver Histórico">
                                        <i class="fas fa-chart-line"></i>
                                    </a>
                                    <button class="btn btn-sm btn-light text-secondary border"
                                        onclick="editCliente(<?php echo htmlspecialchars(json_encode($c)); ?>)">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (count($clientes) == 0): ?>
                <div class="col-12 text-center py-5">
                    <div class="mb-3">
                        <i class="fas fa-users fa-3x text-muted opacity-25"></i>
                    </div>
                    <h5 class="text-muted">Nenhum cliente cadastrado</h5>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- Modal Novo Cliente -->
    <div class="modal fade" id="modalNovoCliente" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="create">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Cadastrar Cliente</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nome Completo</label>
                            <input type="text" class="form-control" name="nome" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Telefone / WhatsApp</label>
                            <input type="text" class="form-control" name="telefone" placeholder="(92) 99999-9999">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" placeholder="cliente@exemplo.com">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Salvar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>