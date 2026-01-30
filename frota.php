<?php
require_once 'auth_check.php';
require_once 'config/db_alice.php';
// session_start(); // Já iniciado no auth_check

// Processar Formulário de Novo Veículo
$mensagem = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'create') {
    try {
        $sql = "INSERT INTO veiculos (modelo, placa, capacidade, status) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $_POST['modelo'],
            strtoupper($_POST['placa']),
            $_POST['capacidade'],
            $_POST['status']
        ]);
        $mensagem = '<div class="alert alert-success alert-dismissible fade show">Veículo cadastrado com sucesso! <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) { // Duplicata
            $mensagem = '<div class="alert alert-warning alert-dismissible fade show">Erro: Placa já cadastrada. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        } else {
            $mensagem = '<div class="alert alert-danger alert-dismissible fade show">Erro ao cadastrar: ' . $e->getMessage() . ' <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        }
    }
}

// Buscar Lista de Veículos
$veiculos = $pdo->query("SELECT * FROM veiculos ORDER BY status, modelo")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Frota - Alicetur</title>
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

        .status-badge {
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 700;
            border-radius: 0.25rem;
        }

        .status-ativo {
            background-color: #198754;
            color: #fff;
        }

        .status-manutencao {
            background-color: #ffc107;
            color: #000;
        }

        .status-viagem {
            background-color: #0d6efd;
            color: #fff;
        }

        @media print {

            .navbar-premium,
            .btn,
            .modal,
            .alert {
                display: none !important;
            }

            body {
                background: white;
            }
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-premium mb-4">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-arrow-left me-2"></i> Alicetur</a>
            <span class="navbar-text fw-bold">Gestão de Frota</span>
        </div>
    </nav>

    <div class="container">

        <?php echo $mensagem; ?>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="h4 mb-0 fw-bold text-dark">Meus Veículos</h2>
            <div>
                <button onclick="window.print()" class="btn btn-outline-secondary me-2"><i class="fas fa-print"></i>
                    Lista</button>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNovoVeiculo">
                    <i class="fas fa-plus me-2"></i> Novo Veículo
                </button>
            </div>
        </div>

        <div class="row g-4">
            <?php foreach ($veiculos as $v): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card card-premium h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="icon-box bg-light p-3 rounded-circle text-primary">
                                    <i class="fas fa-bus fa-lg"></i>
                                </div>
                                <span class="status-badge status-<?php echo $v['status']; ?>">
                                    <?php echo strtoupper($v['status']); ?>
                                </span>
                            </div>
                            <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($v['modelo']); ?></h5>
                            <p class="text-muted mb-3"><?php echo htmlspecialchars($v['placa']); ?></p>

                            <div class="d-flex justify-content-between text-muted small border-top pt-3">
                                <span><i class="fas fa-users me-1"></i> <?php echo $v['capacidade']; ?> Lugares</span>
                                <a href="veiculo_detalhes.php?id=<?php echo $v['id']; ?>"
                                    class="btn btn-sm btn-outline-primary py-0" title="Ver Relatório Financeiro">
                                    <i class="fas fa-chart-pie me-1"></i> Detalhes
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    </div>

    <!-- Modal Novo Veículo -->
    <div class="modal fade" id="modalNovoVeiculo" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="create">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Cadastrar Veículo</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Modelo</label>
                            <input type="text" class="form-control" name="modelo" placeholder="Ex: Van Sprinter"
                                required>
                        </div>
                        <div class="row g-3">
                            <div class="col-6">
                                <label class="form-label">Placa</label>
                                <input type="text" class="form-control" name="placa" placeholder="ABC-1234" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Capacidade</label>
                                <input type="number" class="form-control" name="capacidade" placeholder="15" required>
                            </div>
                        </div>
                        <div class="mb-3 mt-3">
                            <label class="form-label">Status Inicial</label>
                            <select class="form-select" name="status">
                                <option value="ativo">Ativo</option>
                                <option value="manutencao">Em Manutenção</option>
                                <option value="viagem">Em Viagem</option>
                            </select>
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