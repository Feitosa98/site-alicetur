<?php
require_once 'auth_check.php';
require_once 'config/db_alice.php';

// --- DATA FETCHING ---

// 1. KPIs Financeiros (Mês Atual)
$mes = date('m');
$ano = date('Y');

// Saldo Mês
$stmtSaldo = $pdo->prepare("
    SELECT 
        COALESCE(SUM(CASE WHEN tipo = 'entrada' THEN valor ELSE 0 END), 0) as entradas,
        COALESCE(SUM(CASE WHEN tipo = 'saida' THEN valor ELSE 0 END), 0) as saidas
    FROM financeiro 
    WHERE MONTH(data_registro) = ? AND YEAR(data_registro) = ?
");
$stmtSaldo->execute([$mes, $ano]);
$fin = $stmtSaldo->fetch();
$saldo_mes = $fin['entradas'] - $fin['saidas'];

// 2. OS Abertas
$os_abertas = $pdo->query("SELECT COUNT(*) FROM ordens_servico WHERE status != 'concluida' AND status != 'cancelada'")->fetchColumn();

// 3. Veículos Ativos
$veiculos_ativos = $pdo->query("SELECT COUNT(*) FROM veiculos WHERE status = 'ativo'")->fetchColumn();

// 4. Manutenções no Mês
$manutencoes_mes = $pdo->prepare("SELECT COUNT(*) FROM manutencoes WHERE MONTH(data_manutencao) = ? AND YEAR(data_manutencao) = ?");
$manutencoes_mes->execute([$mes, $ano]);
$qtd_manutencao = $manutencoes_mes->fetchColumn();

// --- Lógica de Alertas de Manutenção ---
$alertas_manutencao = $pdo->query("
    SELECT v.id, v.modelo, v.placa, v.km_atual, 
           MAX(m.km_realizado) as ultima_km
    FROM veiculos v
    LEFT JOIN manutencoes m ON v.id = m.veiculo_id
    WHERE v.status = 'ativo'
    GROUP BY v.id
    HAVING (v.km_atual - COALESCE(MAX(m.km_realizado), 0)) >= 10000
    ORDER BY (v.km_atual - COALESCE(MAX(m.km_realizado), 0)) DESC
    LIMIT 3
")->fetchAll(PDO::FETCH_ASSOC);

// 5. Chart Data (Last 6 Months)
$labels = [];
$data_entrada = [];
$data_saida = [];

for ($i = 5; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i months"));
    $m = date('m', strtotime($date));
    $y = date('Y', strtotime($date));
    $labels[] = date('M', strtotime($date)); // Jan, Feb...

    $stmtChart = $pdo->prepare("
        SELECT 
            COALESCE(SUM(CASE WHEN tipo = 'entrada' THEN valor ELSE 0 END), 0) as ent,
            COALESCE(SUM(CASE WHEN tipo = 'saida' THEN valor ELSE 0 END), 0) as sai
        FROM financeiro 
        WHERE MONTH(data_registro) = ? AND YEAR(data_registro) = ?
    ");
    $stmtChart->execute([$m, $y]);
    $res = $stmtChart->fetch();

    $data_entrada[] = $res['ent'];
    $data_saida[] = $res['sai'];
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Alicetur</title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="style.css" rel="stylesheet">
    <link href="style_premium.css" rel="stylesheet"> <!-- Premium Theme Override -->
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="favicon.png">

    <style>
        :root {
            --primary-rgb: 13, 110, 253;
            --success-rgb: 25, 135, 84;
            --danger-rgb: 220, 53, 69;
            --bg-body: #f3f4f6;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            color: #1f2937;
        }

        /* Navbar */
        .navbar-custom {
            background: #ffffff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            padding: 0.75rem 0;
        }

        .navbar-brand {
            font-weight: 800;
            color: #0d6efd !important;
            letter-spacing: -0.02em;
        }

        .navbar-brand img {
            height: 45px;
            margin-right: 10px;
        }

        /* Cards */
        .card-dash {
            background: white;
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02), 0 2px 4px -1px rgba(0, 0, 0, 0.02);
            transition: all 0.3s ease;
            height: 100%;
            overflow: hidden;
        }

        .card-dash:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
        }

        /* KPI Specifics */
        .kpi-icon-box {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-right: 1rem;
        }

        .kpi-label {
            font-size: 0.875rem;
            color: #6b7280;
            font-weight: 500;
        }

        .kpi-value {
            font-size: 1.75rem;
            font-weight: 700;
            line-height: 1.2;
            color: #111827;
        }

        /* Action Grid */
        .module-header {
            padding: 1.5rem 1.5rem 1rem;
            border-bottom: 1px solid #f3f4f6;
            font-weight: 600;
            color: #374151;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .shortcut-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            padding: 1.5rem;
        }

        .shortcut-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 1.25rem 0.5rem;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            text-decoration: none;
            color: #4b5563;
            transition: all 0.2s;
        }

        .shortcut-btn:hover {
            background: #ffffff;
            border-color: #0d6efd;
            color: #0d6efd;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.02);
        }

        .shortcut-btn i {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: inherit;
            opacity: 0.8;
        }

        .shortcut-btn span {
            font-size: 0.85rem;
            font-weight: 600;
        }

        .shortcut-full {
            grid-column: span 2;
            background: #eff6ff;
            border-color: #bfdbfe;
            color: #1d4ed8;
        }

        .shortcut-full:hover {
            background: #dbeafe;
        }

        /* Chart Section */
        .chart-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.02);
            margin-bottom: 2rem;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-custom sticky-top mb-4">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="#">
                <img src="logo_alicetur_v3.png" alt="Alicetur">
            </a>

            <div class="d-flex align-items-center gap-3">
                <div class="d-none d-md-block text-end lh-1">
                    <div class="fw-bold small"><?php echo htmlspecialchars($_SESSION['usuario_nome'] ?? 'Admin'); ?>
                    </div>
                    <small class="text-muted" style="font-size: 0.75rem;">Administrador</small>
                </div>
                <a href="logout.php" class="btn btn-light btn-sm rounded-circle border" title="Sair"><i
                        class="fas fa-sign-out-alt"></i></a>
            </div>
        </div>
    </nav>

    <div class="container pb-5">

        <!-- Welcome -->
        <div class="mb-4">
            <h1 class="h3 fw-bold text-dark">Visão Geral</h1>
            <p class="text-muted">Desempenho financeiro e operacional deste mês.</p>
        </div>

        <!-- Alertas de Manutenção -->
        <?php if (!empty($alertas_manutencao)): ?>
            <div class="alert alert-warning border-0 shadow-sm mb-4" role="alert">
                <div class="d-flex align-items-center">
                    <div class="fs-1 me-3 text-warning"><i class="fas fa-exclamation-triangle"></i></div>
                    <div>
                        <h5 class="alert-heading fw-bold mb-1">Atenção: Manutenção Necessária!</h5>
                        <p class="mb-0">Alguns veículos ultrapassaram o limite de segurança (10.000 km sem revisão).</p>
                    </div>
                </div>
                <hr>
                <div class="row g-2">
                    <?php foreach ($alertas_manutencao as $a): ?>
                        <?php $km_pendente = $a['km_atual'] - ($a['ultima_km'] ?? 0); ?>
                        <div class="col-md-4">
                            <div class="bg-white p-2 rounded shadow-sm d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?php echo $a['modelo']; ?></strong> <small
                                        class="text-muted">(<?php echo $a['placa']; ?>)</small>
                                    <div class="text-danger small fw-bold">
                                        +<?php echo number_format($km_pendente, 0, ',', '.'); ?> km sem revisão</div>
                                </div>
                                <a href="manutencoes.php?veiculo=<?php echo $a['id']; ?>" class="btn btn-sm btn-outline-danger">
                                    <i class="fas fa-tools"></i> Revisar
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- KPIs -->
        <div class="row g-4 mb-4">
            <!-- Saldo -->
            <div class="col-md-3">
                <div class="card-dash p-3">
                    <div class="d-flex align-items-center">
                        <div class="kpi-icon-box bg-success bg-opacity-10 text-success">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <div>
                            <div class="kpi-label">Saldo (Mês)</div>
                            <div class="kpi-value text-<?php echo $saldo_mes >= 0 ? 'success' : 'danger'; ?>">
                                <small style="font-size: 1rem">R$</small>
                                <?php echo number_format($saldo_mes, 0, ',', '.'); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- OS Abertas -->
            <div class="col-md-3">
                <div class="card-dash p-3">
                    <div class="d-flex align-items-center">
                        <div class="kpi-icon-box bg-primary bg-opacity-10 text-primary">
                            <i class="fas fa-file-contract"></i>
                        </div>
                        <div>
                            <div class="kpi-label">OS Abertas</div>
                            <div class="kpi-value"><?php echo $os_abertas; ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Veículos -->
            <div class="col-md-3">
                <div class="card-dash p-3">
                    <div class="d-flex align-items-center">
                        <div class="kpi-icon-box bg-warning bg-opacity-10 text-warning">
                            <i class="fas fa-bus"></i>
                        </div>
                        <div>
                            <div class="kpi-label">Veículos Ativos</div>
                            <div class="kpi-value"><?php echo $veiculos_ativos; ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Manutenção -->
            <div class="col-md-3">
                <div class="card-dash p-3">
                    <div class="d-flex align-items-center">
                        <div class="kpi-icon-box bg-danger bg-opacity-10 text-danger">
                            <i class="fas fa-tools"></i>
                        </div>
                        <div>
                            <div class="kpi-label">Manutenções</div>
                            <div class="kpi-value"><?php echo $qtd_manutencao; ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Grid -->
        <div class="row g-4">

            <!-- Left Column: Operations -->
            <div class="col-lg-8">
                <div class="row g-4">

                    <!-- Operacional -->
                    <div class="col-md-6">
                        <div class="card-dash h-100">
                            <div class="module-header text-primary">
                                <i class="fas fa- briefcase"></i> Operacional
                            </div>
                            <div class="shortcut-grid">
                                <a href="ordens_servico.php?nova=true" class="shortcut-btn shortcut-full">
                                    <i class="fas fa-plus-circle"></i> <span>Nova Ordem de Serviço</span>
                                </a>
                                <a href="ordens_servico.php" class="shortcut-btn">
                                    <i class="fas fa-list-alt"></i> <span>Ver Todas OS</span>
                                </a>
                                <a href="clientes.php" class="shortcut-btn">
                                    <i class="fas fa-users"></i> <span>Clientes</span>
                                </a>
                                <a href="motoristas.php" class="shortcut-btn">
                                    <i class="fas fa-id-card"></i> <span>Motoristas</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Frota -->
                    <div class="col-md-6">
                        <div class="card-dash h-100">
                            <div class="module-header text-warning">
                                <i class="fas fa-truck-moving"></i> Frota
                            </div>
                            <div class="shortcut-grid">
                                <a href="frota.php" class="shortcut-btn">
                                    <i class="fas fa-bus"></i> <span>Meus Veículos</span>
                                </a>
                                <a href="manutencoes.php" class="shortcut-btn">
                                    <i class="fas fa-wrench"></i> <span>Manutenções</span>
                                </a>
                                <!-- Future/Placeholder -->
                                <a href="agenda.php" class="shortcut-btn">
                                    <i class="fas fa-calendar-alt"></i> <span>Agenda</span>
                                </a>
                                <a href="abastecimentos.php" class="shortcut-btn">
                                    <i class="fas fa-gas-pump"></i> <span>Abastecimento</span>
                                </a>
                                <a href="#" class="shortcut-btn text-muted" style="opacity: 0.6; cursor: not-allowed;">
                                    <i class="fas fa-route"></i> <span>Rotas</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Financeiro Chart -->
                    <div class="col-12">
                        <div class="card-dash p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="fw-bold m-0"><i class="fas fa-chart-line me-2 text-success"></i>Fluxo de
                                    Caixa</h5>
                                <a href="financeiro.php"
                                    class="btn btn-sm btn-outline-success rounded-pill px-3 fw-bold">Ver
                                    Detalhes</a>
                            </div>
                            <div class="chart-container">
                                <canvas id="financeChart"></canvas>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Right Column: Admin & Quick Actions -->
            <div class="col-lg-4">

                <!-- Financeiro Shortcuts -->
                <div class="card-dash mb-4">
                    <div class="module-header text-success">
                        <i class="fas fa-coins"></i> Acesso Rápido Financeiro
                    </div>
                    <div class="shortcut-grid">
                        <a href="financeiro.php" class="shortcut-btn shortcut-full">
                            <i class="fas fa-cash-register"></i> <span>Gerenciar Financeiro</span>
                        </a>
                        <a href="relatorios.php" class="shortcut-btn shortcut-full mt-2"
                            style="background: #e6f9ee; border-color: #a3cfbb; color: #198754;">
                            <i class="fas fa-chart-pie"></i> <span>Relatórios Avançados</span>
                        </a>
                    </div>
                    <div class="px-4 pb-4">
                        <div class="d-flex justify-content-between text-muted small mt-2">
                            <span>Entradas (Mês):</span>
                            <span class="fw-bold text-success">R$
                                <?php echo number_format($fin['entradas'], 2, ',', '.'); ?></span>
                        </div>
                        <div class="d-flex justify-content-between text-muted small mt-1">
                            <span>Saídas (Mês):</span>
                            <span class="fw-bold text-danger">R$
                                <?php echo number_format($fin['saidas'], 2, ',', '.'); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Admin Tools -->
                <div class="card-dash">
                    <div class="module-header text-dark">
                        <i class="fas fa-cogs"></i> Sistema
                    </div>
                    <div class="list-group list-group-flush">
                        <?php if (isset($_SESSION['usuario_nivel']) && $_SESSION['usuario_nivel'] == 'admin'): ?>
                            <a href="usuarios.php" class="list-group-item list-group-item-action py-3 px-4 border-light">
                                <i class="fas fa-user-shield me-2 text-primary"></i> Usuários do Sistema
                            </a>
                            <a href="setup_extra.php" class="list-group-item list-group-item-action py-3 px-4 border-light"
                                target="_blank">
                                <i class="fas fa-database me-2 text-warning"></i> Verificar Tabelas (Setup)
                            </a>
                            <a href="backup.php"
                                class="list-group-item list-group-item-action py-3 px-4 border-light text-primary fw-bold">
                                <i class="fas fa-cloud-download-alt me-2"></i> Realizar Backup / Restore
                            </a>
                        <?php endif; ?>
                        <a href="logout.php"
                            class="list-group-item list-group-item-action py-3 px-4 border-light text-danger">
                            <i class="fas fa-power-off me-2"></i> Sair do Sistema
                        </a>
                    </div>
                </div>

            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const ctx = document.getElementById('financeChart');
            if (ctx) {
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: <?php echo json_encode($labels); ?>,
                        datasets: [
                            {
                                label: 'Entradas (R$)',
                                data: <?php echo json_encode($data_entrada); ?>,
                                backgroundColor: 'rgba(25, 135, 84, 0.7)',
                                borderColor: 'rgba(25, 135, 84, 1)',
                                borderWidth: 1,
                                borderRadius: 4
                            },
                            {
                                label: 'Saídas (R$)',
                                data: <?php echo json_encode($data_saida); ?>,
                                backgroundColor: 'rgba(220, 53, 69, 0.7)',
                                borderColor: 'rgba(220, 53, 69, 1)',
                                borderWidth: 1,
                                borderRadius: 4
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'top' },
                            tooltip: {
                                callbacks: {
                                    label: function (context) {
                                        return context.dataset.label + ': R$ ' + context.raw.toLocaleString('pt-BR', { minimumFractionDigits: 2 });
                                    }
                                }
                            }
                        },
                        scales: {
                            y: { beginAtZero: true }
                        }
                    }
                });
            }
        });
    </script>
</body>

</html>