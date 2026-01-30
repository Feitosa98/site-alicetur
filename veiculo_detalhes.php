<?php
require_once 'auth_check.php';
require_once 'config/db_alice.php';

if (!isset($_GET['id'])) {
    header('Location: frota.php');
    exit;
}

$id = $_GET['id'];

// 1. Dados do Veículo
$stmt = $pdo->prepare("SELECT * FROM veiculos WHERE id = ?");
$stmt->execute([$id]);
$veiculo = $stmt->fetch();

if (!$veiculo) {
    die("Veículo não encontrado.");
}

// 2. Receita (Ordens de Serviço) - Status concluida ou orçamento (vendas confirmadas, excluindo canceladas)
$stmtRec = $pdo->prepare("SELECT SUM(valor) FROM ordens_servico WHERE veiculo_id = ? AND status != 'cancelada'");
$stmtRec->execute([$id]);
$receita_total = $stmtRec->fetchColumn() ?: 0;

// 3. Despesa Manutenção
$stmtMan = $pdo->prepare("SELECT SUM(valor) FROM manutencoes WHERE veiculo_id = ?");
$stmtMan->execute([$id]);
$gasto_manutencao = $stmtMan->fetchColumn() ?: 0;

// 4. Despesa Abastecimento
$stmtAbs = $pdo->prepare("SELECT SUM(valor_total) FROM abastecimentos WHERE veiculo_id = ?");
$stmtAbs->execute([$id]);
$gasto_abastecimento = $stmtAbs->fetchColumn() ?: 0;

// Totais
$despesa_total = $gasto_manutencao + $gasto_abastecimento;
$lucro = $receita_total - $despesa_total;

// --- LISTAGENS ---

// Últimas Viagens
$stmtOS = $pdo->prepare("SELECT * FROM ordens_servico WHERE veiculo_id = ? ORDER BY data_saida DESC LIMIT 20");
$stmtOS->execute([$id]);
$viagens = $stmtOS->fetchAll();

// Manutenções
$stmtMaint = $pdo->prepare("SELECT * FROM manutencoes WHERE veiculo_id = ? ORDER BY data_manutencao DESC LIMIT 20");
$stmtMaint->execute([$id]);
$manutencoes = $stmtMaint->fetchAll();

// Abastecimentos
$stmtFuel = $pdo->prepare("SELECT * FROM abastecimentos WHERE veiculo_id = ? ORDER BY data_abastecimento DESC LIMIT 20");
$stmtFuel->execute([$id]);
$abastecimentos = $stmtFuel->fetchAll();

?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório Veículo - Alicetur</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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

        .card-dash {
            border: none;
            border-radius: 12px;
            background: white;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            height: 100%;
        }

        .metric-label {
            font-size: 0.875rem;
            color: #6c757d;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .metric-value {
            font-size: 1.75rem;
            font-weight: 700;
        }

        .nav-tabs .nav-link {
            color: #495057;
            font-weight: 500;
        }

        .nav-tabs .nav-link.active {
            color: #0d6efd;
            font-weight: 600;
            border-bottom: 2px solid #0d6efd;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-premium mb-4">
        <div class="container">
            <a class="navbar-brand text-decoration-none fw-bold text-primary" href="frota.php">
                <i class="fas fa-arrow-left me-2"></i> Voltar para Frota
            </a>
            <span class="navbar-text fw-bold text-dark">
                <?php echo htmlspecialchars($veiculo['modelo']); ?> <span class="badge bg-secondary ms-2">
                    <?php echo htmlspecialchars($veiculo['placa']); ?>
                </span>
            </span>
        </div>
    </nav>

    <div class="container pb-5">

        <!-- KPIs Financeiros -->
        <h5 class="fw-bold mb-3 text-secondary">Visão Geral Financeira</h5>
        <div class="row g-4 mb-5">
            <!-- Receita -->
            <div class="col-md-3">
                <div class="card-dash border-start border-4 border-success">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="metric-label text-success">Receita Total</div>
                            <div class="metric-value text-success">R$
                                <?php echo number_format($receita_total, 2, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="text-success opacity-25"><i class="fas fa-coins fa-2x"></i></div>
                    </div>
                </div>
            </div>

            <!-- Despesas -->
            <div class="col-md-3">
                <div class="card-dash border-start border-4 border-danger">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="metric-label text-danger">Total Gastos</div>
                            <div class="metric-value text-danger">R$
                                <?php echo number_format($despesa_total, 2, ',', '.'); ?>
                            </div>
                            <div class="small text-muted mt-1">
                                <span title="Manutenção"><i class="fas fa-wrench me-1"></i>
                                    <?php echo number_format($gasto_manutencao, 0, ',', '.'); ?>
                                </span> •
                                <span title="Abastecimento"><i class="fas fa-gas-pump me-1"></i>
                                    <?php echo number_format($gasto_abastecimento, 0, ',', '.'); ?>
                                </span>
                            </div>
                        </div>
                        <div class="text-danger opacity-25"><i class="fas fa-arrow-down fa-2x"></i></div>
                    </div>
                </div>
            </div>

            <!-- Lucro -->
            <div class="col-md-3">
                <div class="card-dash bg-<?php echo $lucro >= 0 ? 'success' : 'danger'; ?> text-white">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="metric-label text-white opacity-75">Lucro Líquido</div>
                            <div class="metric-value">R$
                                <?php echo number_format($lucro, 2, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="opacity-50"><i class="fas fa-chart-line fa-2x"></i></div>
                    </div>
                </div>
            </div>

            <!-- KM -->
            <div class="col-md-3">
                <div class="card-dash">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="metric-label">KM Atual</div>
                            <div class="metric-value text-dark">
                                <?php echo number_format($veiculo['km_atual'], 0, ',', '.'); ?>
                            </div>
                            <small class="text-muted">Quilometragem Registrada</small>
                        </div>
                        <div class="text-secondary opacity-25"><i class="fas fa-tachometer-alt fa-2x"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Abas Detalhadas -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom-0 pt-3 px-4">
                <ul class="nav nav-tabs card-header-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" data-bs-toggle="tab" href="#viagens"><i
                                class="fas fa-route me-2"></i>Viagens (OS)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#manutencao"><i
                                class="fas fa-wrench me-2"></i>Manutenções</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#abastecimento"><i
                                class="fas fa-gas-pump me-2"></i>Abastecimentos</a>
                    </li>
                </ul>
            </div>

            <div class="card-body p-0">
                <div class="tab-content">

                    <!-- Aba Viagens -->
                    <div class="tab-pane fade show active" id="viagens">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="ps-4">OS #</th>
                                        <th>Data Saída</th>
                                        <th>Rota</th>
                                        <th>Status</th>
                                        <th class="text-end pe-4">Valor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($viagens as $v): ?>
                                        <tr>
                                            <td class="ps-4 fw-bold">#
                                                <?php echo $v['id']; ?>
                                            </td>
                                            <td>
                                                <?php echo date('d/m/Y', strtotime($v['data_saida'])); ?>
                                            </td>
                                            <td>
                                                <?php echo $v['origem'] . ' <i class="fas fa-arrow-right mx-1 small text-muted"></i> ' . $v['destino']; ?>
                                            </td>
                                            <td>
                                                <?php
                                                $badge = $v['status'] == 'concluida' ? 'success' : ($v['status'] == 'cancelada' ? 'danger' : 'warning');
                                                echo "<span class='badge bg-{$badge} bg-opacity-10 text-{$badge}'>" . ucfirst($v['status']) . "</span>";
                                                ?>
                                            </td>
                                            <td class="text-end pe-4 text-success fw-medium">+ R$
                                                <?php echo number_format($v['valor'], 2, ',', '.'); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($viagens))
                                        echo '<tr><td colspan="5" class="text-center py-4 text-muted">Nenhuma viagem registrada.</td></tr>'; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Aba Manutenção -->
                    <div class="tab-pane fade" id="manutencao">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="ps-4">Data</th>
                                        <th>Serviço</th>
                                        <th>Tipo</th>
                                        <th class="text-end pe-4">Custo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($manutencoes as $m): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <?php echo date('d/m/Y', strtotime($m['data_manutencao'])); ?>
                                            </td>
                                            <td>
                                                <?php echo $m['descricao']; ?>
                                            </td>
                                            <td>
                                                <?php echo ucfirst($m['tipo']); ?>
                                            </td>
                                            <td class="text-end pe-4 text-danger fw-medium">- R$
                                                <?php echo number_format($m['valor'], 2, ',', '.'); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($manutencoes))
                                        echo '<tr><td colspan="4" class="text-center py-4 text-muted">Nenhuma manutenção registrada.</td></tr>'; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Aba Abastecimento -->
                    <div class="tab-pane fade" id="abastecimento">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="ps-4">Data</th>
                                        <th>Posto</th>
                                        <th>Litros</th>
                                        <th class="text-end pe-4">Custo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($abastecimentos as $a): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <?php echo date('d/m/Y H:i', strtotime($a['data_abastecimento'])); ?>
                                            </td>
                                            <td>
                                                <?php echo $a['posto']; ?>
                                            </td>
                                            <td>
                                                <?php echo number_format($a['litros'], 2, ',', '.') . ' L (' . $a['tipo_combustivel'] . ')'; ?>
                                            </td>
                                            <td class="text-end pe-4 text-danger fw-medium">- R$
                                                <?php echo number_format($a['valor_total'], 2, ',', '.'); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($abastecimentos))
                                        echo '<tr><td colspan="4" class="text-center py-4 text-muted">Nenhum abastecimento registrado.</td></tr>'; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>