<?php
require_once 'auth_check.php';
require_once 'config/db_alice.php';
// session_start(); // Já iniciado no auth_check

// Processar Formulário (Create / Update)
$mensagem = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        if ($_POST['action'] == 'create') {
            $sql = "INSERT INTO ordens_servico (cliente_id, veiculo_id, motorista_id, origem, destino, data_saida, valor, status, observacoes) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'orcamento', ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $_POST['cliente_id'],
                $_POST['veiculo_id'],
                !empty($_POST['motorista_id']) ? $_POST['motorista_id'] : null,
                $_POST['origem'],
                $_POST['destino'],
                $_POST['data_saida'],
                str_replace(',', '.', $_POST['valor']),
                $_POST['observacoes']
            ]);
            $mensagem = '<div class="alert alert-success alert-dismissible fade show">Ordem de Serviço criada! <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';

        } elseif ($_POST['action'] == 'update') {
            $sql = "UPDATE ordens_servico SET cliente_id=?, veiculo_id=?, motorista_id=?, origem=?, destino=?, data_saida=?, valor=?, status=?, observacoes=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $_POST['cliente_id'],
                $_POST['veiculo_id'],
                !empty($_POST['motorista_id']) ? $_POST['motorista_id'] : null,
                $_POST['origem'],
                $_POST['destino'],
                $_POST['data_saida'],
                str_replace(',', '.', $_POST['valor']),
                $_POST['status'], // Add status field to form for editing
                $_POST['observacoes'],
                $_POST['id']
            ]);
            $mensagem = '<div class="alert alert-success alert-dismissible fade show">Ordem de Serviço atualizada! <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        }
    } catch (Exception $e) {
        $mensagem = '<div class="alert alert-danger alert-dismissible fade show">Erro: ' . $e->getMessage() . ' <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

// Buscar Dados para Dropdowns
$clientes = $pdo->query("SELECT id, nome FROM clientes ORDER BY nome")->fetchAll();
$veiculos = $pdo->query("SELECT id, modelo, placa FROM veiculos WHERE status = 'ativo' ORDER BY modelo")->fetchAll();
$motoristas = $pdo->query("SELECT id, nome FROM motoristas WHERE status = 'ativo' ORDER BY nome")->fetchAll();

// Buscar Lista de OS
// Buscar Lista de OS com Filtros
$where = "WHERE 1=1";
$params = [];

// Filtro Cliente
if (!empty($_GET['cliente_id'])) {
    $where .= " AND os.cliente_id = ?";
    $params[] = $_GET['cliente_id'];
}

// Filtro Motorista
if (!empty($_GET['motorista_id'])) {
    $where .= " AND os.motorista_id = ?";
    $params[] = $_GET['motorista_id'];
}

// Filtro Status
if (!empty($_GET['status'])) {
    $where .= " AND os.status = ?";
    $params[] = $_GET['status'];
}

// Filtro Data
if (!empty($_GET['data_inicio'])) {
    $where .= " AND os.data_saida >= ?";
    $params[] = $_GET['data_inicio'];
}
if (!empty($_GET['data_fim'])) {
    $where .= " AND os.data_saida <= ?";
    $params[] = $_GET['data_fim'];
}

$sql_list = "SELECT os.*, c.nome as cliente_nome, v.modelo as veiculo_modelo, v.placa, m.nome as motorista_nome 
             FROM ordens_servico os 
             LEFT JOIN clientes c ON os.cliente_id = c.id 
             LEFT JOIN veiculos v ON os.veiculo_id = v.id 
             LEFT JOIN motoristas m ON os.motorista_id = m.id 
             $where
             ORDER BY os.data_saida DESC, os.created_at DESC";
$stmt = $pdo->prepare($sql_list);
$stmt->execute($params);
$ordens = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ordens de Serviço - Alicetur</title>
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

        .table th {
            font-weight: 600;
            color: #6c757d;
            font-size: 0.85rem;
            text-transform: uppercase;
        }

        .status-badge {
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 700;
            border-radius: 0.25rem;
        }

        .status-orcamento {
            background-color: #ffc107;
            color: #000;
        }

        .status-agendado {
            background-color: #0d6efd;
            color: #fff;
        }

        .status-em_andamento {
            background-color: #17a2b8;
            color: #fff;
        }

        .status-concluido {
            background-color: #198754;
            color: #fff;
        }

        .status-cancelado {
            background-color: #dc3545;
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

            .container {
                max-width: 100%;
                padding: 0;
            }

            .badge {
                border: 1px solid #000;
                color: #000 !important;
            }
        }
    </style>
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-premium mb-4">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-arrow-left me-2"></i> Alicetur</a>
            <span class="navbar-text fw-bold">Gestão de Ordens de Serviço</span>
        </div>
    </nav>

    <div class="container">

        <?php echo $mensagem; ?>

        <!-- Filtros Avançados -->
        <div class="accordion mb-4" id="accordionFiltros">
            <div class="accordion-item shadow-sm border-0 rounded overflow-hidden">
                <h2 class="accordion-header" id="headingOne">
                    <button class="accordion-button collapsed fw-bold text-primary bg-light" type="button"
                        data-bs-toggle="collapse" data-bs-target="#collapseFiltros" aria-expanded="false"
                        aria-controls="collapseFiltros">
                        <i class="fas fa-filter me-2"></i> Filtros de Pesquisa
                    </button>
                </h2>
                <div id="collapseFiltros" class="accordion-collapse collapse <?php echo !empty($_GET) ? 'show' : ''; ?>"
                    aria-labelledby="headingOne" data-bs-parent="#accordionFiltros">
                    <div class="accordion-body bg-white">
                        <form method="GET" action="ordens_servico.php" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Cliente</label>
                                <select name="cliente_id" class="form-select form-select-sm">
                                    <option value="">Todos</option>
                                    <?php foreach ($clientes as $c): ?>
                                        <option value="<?php echo $c['id']; ?>" <?php echo (isset($_GET['cliente_id']) && $_GET['cliente_id'] == $c['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($c['nome']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Motorista</label>
                                <select name="motorista_id" class="form-select form-select-sm">
                                    <option value="">Todos</option>
                                    <?php foreach ($motoristas as $m): ?>
                                        <option value="<?php echo $m['id']; ?>" <?php echo (isset($_GET['motorista_id']) && $_GET['motorista_id'] == $m['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($m['nome']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">Status</label>
                                <select name="status" class="form-select form-select-sm">
                                    <option value="">Todos</option>
                                    <option value="orcamento" <?php echo (isset($_GET['status']) && $_GET['status'] == 'orcamento') ? 'selected' : ''; ?>>Orçamento</option>
                                    <option value="agendado" <?php echo (isset($_GET['status']) && $_GET['status'] == 'agendado') ? 'selected' : ''; ?>>Agendado</option>
                                    <option value="em_andamento" <?php echo (isset($_GET['status']) && $_GET['status'] == 'em_andamento') ? 'selected' : ''; ?>>Em Andamento</option>
                                    <option value="concluido" <?php echo (isset($_GET['status']) && $_GET['status'] == 'concluido') ? 'selected' : ''; ?>>Concluído</option>
                                    <option value="cancelada" <?php echo (isset($_GET['status']) && $_GET['status'] == 'cancelada') ? 'selected' : ''; ?>>Cancelada</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">De (Data)</label>
                                <input type="date" name="data_inicio" class="form-control form-control-sm"
                                    value="<?php echo $_GET['data_inicio'] ?? ''; ?>">
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-sm btn-primary w-100"><i
                                        class="fas fa-search me-1"></i> Filtrar</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="h4 mb-0 fw-bold text-dark">Serviços Recentes</h2>
            <button class="btn btn-primary" onclick="openCreateModal()">
                <i class="fas fa-plus me-2"></i> Nova OS
            </button>
        </div>

        <!-- Tabela de OS -->
        <div class="row g-4">
            <?php foreach ($ordens as $os): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm hover-shadow transition-all">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <!-- Status Badge -->
                                <?php
                                $badgeClass = match ($os['status']) {
                                    'concluida' => 'success',
                                    'em_andamento' => 'primary',
                                    'cancelada' => 'danger',
                                    default => 'warning'
                                };
                                ?>
                                <span
                                    class="badge bg-<?php echo $badgeClass; ?> bg-opacity-10 text-<?php echo $badgeClass; ?> px-3 py-2 rounded-pill">
                                    <?php echo ucfirst(str_replace('_', ' ', $os['status'])); ?>
                                </span>

                                <!-- Actions Dropdown -->
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-light rounded-circle" type="button"
                                        data-bs-toggle="dropdown">
                                        <i class="fas fa-ellipsis-v text-muted"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow">
                                        <li>
                                            <a class="dropdown-item" href="recibo.php?id=<?php echo $os['id']; ?>"
                                                target="_blank">
                                                <i class="fas fa-receipt me-2 text-secondary"></i> Recibo
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="imprimir_os.php?id=<?php echo $os['id']; ?>"
                                                target="_blank">
                                                <i class="fas fa-print me-2 text-primary"></i> Imprimir OS
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="#"
                                                onclick='openEditModal(<?php echo json_encode($os); ?>)'>
                                                <i class="fas fa-edit me-2 text-warning"></i> Editar
                                            </a>
                                        </li>
                                        <li>
                                            <hr class="dropdown-divider">
                                        </li>
                                        <li><a class="dropdown-item text-danger" href="#"><i class="fas fa-trash me-2"></i>
                                                Excluir</a></li>
                                    </ul>
                                </div>
                            </div>

                            <h5 class="fw-bold text-dark mb-2 text-truncate"
                                title="<?php echo htmlspecialchars($os['cliente_nome']); ?>">
                                <?php echo htmlspecialchars($os['cliente_nome'] ?? 'Cliente N/A'); ?>
                            </h5>

                            <div class="d-flex align-items-center text-muted mb-3 small">
                                <i class="fas fa-map-marker-alt me-2 text-danger"></i>
                                <span class="text-truncate fw-medium" style="max-width: 100px;"
                                    title="<?php echo htmlspecialchars($os['origem']); ?>"><?php echo htmlspecialchars($os['origem']); ?></span>
                                <i class="fas fa-arrow-right mx-2 text-secondary opacity-50"></i>
                                <i class="fas fa-map-marker-alt me-2 text-success"></i>
                                <span class="text-truncate fw-medium" style="max-width: 100px;"
                                    title="<?php echo htmlspecialchars($os['destino']); ?>"><?php echo htmlspecialchars($os['destino']); ?></span>
                            </div>

                            <div class="d-flex align-items-center bg-light rounded-3 p-3 mb-3">
                                <div class="me-3 text-center" style="width: 40px;">
                                    <i class="fas fa-bus text-secondary fa-xl"></i>
                                </div>
                                <div class="lh-1">
                                    <div class="fw-bold text-dark mb-1 text-truncate">
                                        <?php echo htmlspecialchars($os['veiculo_modelo'] ?? 'Veículo N/A'); ?>
                                    </div>
                                    <div class="small text-muted"><?php echo htmlspecialchars($os['placa'] ?? ''); ?></div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-end border-top pt-3 mt-auto">
                                <div>
                                    <div class="small text-muted mb-1"><i class="far fa-calendar-alt me-2"></i>
                                        <?php echo date('d/m/Y H:i', strtotime($os['data_saida'])); ?></div>
                                    <?php if ($os['motorista_nome']): ?>
                                        <div class="small text-muted"><i class="far fa-user me-2"></i>
                                            <?php echo explode(' ', $os['motorista_nome'])[0]; ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="text-end">
                                    <small class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem;">Valor
                                        Total</small>
                                    <div class="h5 fw-bold text-success mb-0">R$
                                        <?php echo number_format($os['valor'], 2, ',', '.'); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($ordens)): ?>
                <div class="col-12 text-center py-5">
                    <div class="mb-3">
                        <i class="fas fa-road fa-3x text-light bg-secondary p-4 rounded-circle"></i>
                    </div>
                    <h5 class="text-muted fw-bold">Nenhuma ordem de serviço encontrada</h5>
                    <p class="text-muted">Clique em "Nova OS" para começar.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal OS -->
    <div class="modal fade" id="modalOS" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="formOS">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="id" id="osId" value="">

                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="modalTitle">Nova Ordem de Serviço</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Cliente</label>
                                <select class="form-select" name="cliente_id" id="clienteId" required>
                                    <option value="">Selecione...</option>
                                    <?php foreach ($clientes as $c): ?>
                                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['nome']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Veículo</label>
                                <select class="form-select" name="veiculo_id" id="veiculoId" required>
                                    <option value="">Selecione...</option>
                                    <?php foreach ($veiculos as $v): ?>
                                        <option value="<?php echo $v['id']; ?>">
                                            <?php echo htmlspecialchars($v['modelo']) . ' (' . $v['placa'] . ')'; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Motorista</label>
                                <select class="form-select" name="motorista_id" id="motoristaId">
                                    <option value="">Selecione um motorista...</option>
                                    <?php foreach ($motoristas as $m): ?>
                                        <option value="<?php echo $m['id']; ?>"><?php echo htmlspecialchars($m['nome']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Origem</label>
                                <input type="text" class="form-control" name="origem" id="origem" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Destino</label>
                                <input type="text" class="form-control" name="destino" id="destino" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Data e Hora de Saída</label>
                                <input type="datetime-local" class="form-control" name="data_saida" id="dataSaida"
                                    required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Valor (R$)</label>
                                <input type="number" step="0.01" class="form-control" name="valor" id="valor" required>
                            </div>

                            <!-- Status visible only on Edit -->
                            <div class="col-md-6 d-none" id="divStatus">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status" id="status">
                                    <option value="orcamento">Orçamento</option>
                                    <option value="agendado">Agendado</option>
                                    <option value="em_andamento">Em Andamento</option>
                                    <option value="concluido">Concluído</option>
                                    <option value="cancelado">Cancelado</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Observações</label>
                                <textarea class="form-control" name="observacoes" id="observacoes" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary" id="btnSave">Salvar OS</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const modalOS = new bootstrap.Modal(document.getElementById('modalOS'));

        function openCreateModal() {
            document.getElementById('formOS').reset();
            document.getElementById('formAction').value = 'create';
            document.getElementById('osId').value = '';
            document.getElementById('modalTitle').innerText = 'Nova Ordem de Serviço';
            document.getElementById('btnSave').innerText = 'Salvar OS';
            document.getElementById('divStatus').classList.add('d-none');
            modalOS.show();
        }

        function openEditModal(data) {
            document.getElementById('formOS').reset();
            document.getElementById('formAction').value = 'update';
            document.getElementById('osId').value = data.id;
            document.getElementById('modalTitle').innerText = 'Editar Ordem de Serviço';
            document.getElementById('btnSave').innerText = 'Atualizar';

            // Populate fields
            document.getElementById('clienteId').value = data.cliente_id;
            document.getElementById('veiculoId').value = data.veiculo_id;
            document.getElementById('motoristaId').value = data.motorista_id || '';
            document.getElementById('origem').value = data.origem;
            document.getElementById('destino').value = data.destino;
            document.getElementById('dataSaida').value = data.data_saida.replace(' ', 'T'); // Format for datetime-local
            document.getElementById('valor').value = data.valor;
            document.getElementById('observacoes').value = data.observacoes || '';

            // Show and set Status
            document.getElementById('divStatus').classList.remove('d-none');
            document.getElementById('status').value = data.status;

            modalOS.show();
        }
    </script>
</body>

</html>