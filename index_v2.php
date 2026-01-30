<?php
require_once 'auth_check.php';
require_once '../config/db.php';

// Dados para os cards KPI (Simulados ou Reais)
$mes_atual = date('m');
$ano_atual = date('Y');

// 1. Financeiro
$stmt = $pdo->prepare("SELECT tipo, SUM(valor) as total FROM financeiro WHERE MONTH(data_registro) = ? AND YEAR(data_registro) = ? GROUP BY tipo");
$stmt->execute([$mes_atual, $ano_atual]);
$resumo = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
$entrada_mes = $resumo['entrada'] ?? 0;
$saida_mes = $resumo['saida'] ?? 0;
$saldo_mes = $entrada_mes - $saida_mes;

// 2. OS Abertas
$stmt_os = $pdo->query("SELECT COUNT(*) FROM ordens_servico WHERE status = 'aberta'");
$os_abertas = $stmt_os->fetchColumn();

// 3. Veículos Ativos
$stmt_veiculos = $pdo->query("SELECT COUNT(*) FROM veiculos WHERE status = 'ativo'");
$veiculos_ativos = $stmt_veiculos->fetchColumn();

// 4. Gráfico (Dados)
$stmt_chart = $pdo->query("
    SELECT 
        DATE_FORMAT(data_registro, '%Y-%m') as mes, 
        tipo, 
        SUM(valor) as total 
    FROM financeiro 
    WHERE data_registro >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY mes, tipo 
    ORDER BY mes ASC
");
$dados_brutos = $stmt_chart->fetchAll(PDO::FETCH_ASSOC);

$chart_data = [];
foreach ($dados_brutos as $d) {
    $mes_ano = date('M/Y', strtotime($d['mes'] . '-01'));
    if (!isset($chart_data[$mes_ano])) {
        $chart_data[$mes_ano] = ['entrada' => 0, 'saida' => 0];
    }
    $chart_data[$mes_ano][$d['tipo']] = (float) $d['total'];
}
$labels = array_keys($chart_data);
$data_entrada = array_column($chart_data, 'entrada');
$data_saida = array_column($chart_data, 'saida');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Administrativo - El Shadai</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #4F46E5;
            --secondary-color: #64748B;
            --success-color: #10B981;
            --bg-color: #F3F4F6;
            --card-bg: #FFFFFF;
            --text-main: #1F2937;
            --text-muted: #6B7280;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-color);
            color: var(--text-main);
        }

        /* Navbar Modern */
        .navbar-premium {
            background: var(--card-bg);
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            padding: 1rem 2rem;
        }
        .navbar-brand {
            font-weight: 700;
            color: var(--primary-color) !important;
            letter-spacing: -0.5px;
        }

        /* Cards Gerais */
        .card-premium {
            background: var(--card-bg);
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            transition: transform 0.2s, box-shadow 0.2s;
            height: 100%;
            overflow: hidden;
        }
        .card-premium:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
        }

        /* KPI Cards */
        .kpi-card {
            display: flex;
            align-items: center;
            padding: 1.5rem;
        }
        .kpi-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-right: 1rem;
        }
        .kpi-value {
            font-size: 1.5rem;
            font-weight: 700;
            line-height: 1.2;
        }
        .kpi-label {
            color: var(--text-muted);
            font-size: 0.875rem;
            font-weight: 500;
        }

        /* Action Grid */
        .action-header {
            padding: 1.5rem;
            border-bottom: 1px solid #F3F4F6;
        }
        .action-title {
            font-weight: 600;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .grid-buttons {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            padding: 1.5rem;
        }
        
        .btn-tile {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 1.25rem 0.5rem;
            border-radius: 12px;
            border: 1px solid #E5E7EB;
            background: #FFFFFF;
            color: var(--text-main);
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-tile:hover {
            background: #F9FAFB;
            border-color: var(--primary-color);
            color: var(--primary-color);
        }
        .btn-tile i {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: var(--primary-color);
        }
        .btn-tile span {
            font-size: 0.85rem;
            font-weight: 500;
        }

        /* Destaque para Nova OS */
        .btn-feature {
            background: linear-gradient(135deg, #4F46E5 0%, #4338CA 100%);
            color: white !important;
            border: none;
            grid-column: span 2; /* Ocupa largura total */
            display: flex;
            flex-direction: row;
            gap: 0.5rem;
        }
        .btn-feature:hover {
            opacity: 0.95;
            transform: scale(1.02);
            color: white;
        }
        .btn-feature i {
            color: white;
            margin-bottom: 0;
        }

    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-premium sticky-top">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-cubes me-2"></i>El Shadai Manager
            </a>
            
            <div class="d-flex align-items-center gap-3">
                <div class="d-none d-md-block text-end">
                    <span class="d-block fw-bold text-dark"><?php echo htmlspecialchars($_SESSION['usuario_nome'] ?? 'Admin'); ?></span>
                    <small class="text-muted"><?php echo ucfirst($_SESSION['usuario_nivel'] ?? 'Colaborador'); ?></small>
                </div>
                <a href="logout.php" class="btn btn-light border rounded-circle" style="width: 40px; height: 40px;">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        
        <!-- Header Section -->
        <div class="text-center mb-5">
            <h1 class="fw-bold mb-2">Visão Geral</h1>
            <p class="text-muted">Acompanhe métricas e acesse ferramentas rápidas.</p>
        </div>

        <!-- KPI Row -->
        <div class="row g-4 mb-5">
            <!-- Saldo -->
            <div class="col-md-3">
                <div class="card-premium kpi-card">
                    <div class="kpi-icon bg-light text-success">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-success">R$ <?php echo number_format($saldo_mes, 2, ',', '.'); ?></div>
                        <div class="kpi-label">Saldo (Mês)</div>
                    </div>
                </div>
            </div>
            <!-- OS Abertas -->
            <div class="col-md-3">
                <div class="card-premium kpi-card">
                    <div class="kpi-icon bg-light text-primary">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-primary"><?php echo $os_abertas; ?></div>
                        <div class="kpi-label">OS em Aberto</div>
                    </div>
                </div>
            </div>
            <!-- Veículos -->
            <div class="col-md-3">
                <div class="card-premium kpi-card">
                    <div class="kpi-icon bg-light text-warning">
                        <i class="fas fa-bus"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-warning"><?php echo $veiculos_ativos; ?></div>
                        <div class="kpi-label">Veículos Ativos</div>
                    </div>
                </div>
            </div>
            <!-- Data -->
            <div class="col-md-3">
                <div class="card-premium kpi-card">
                    <div class="kpi-icon bg-light text-secondary">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark"><?php echo date('d/m'); ?></div>
                        <div class="kpi-label"><?php echo date('Y'); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="row g-4">
            
            <!-- Coluna Esquerda: Ações (Modules) -->
            <div class="col-lg-8">
                <div class="row g-4">
                    
                    <!-- Operacional Module -->
                    <div class="col-md-6">
                        <div class="card-premium">
                            <div class="action-header">
                                <div class="action-title text-primary">
                                    <i class="fas fa-file-contract"></i> Operacional
                                </div>
                            </div>
                            <div class="grid-buttons">
                                <a href="ordens_servico.php?nova=true" class="btn-tile btn-feature">
                                    <i class="fas fa-plus-circle"></i> <span>Nova Ordem de Serviço</span>
                                </a>
                                <a href="ordens_servico.php" class="btn-tile">
                                    <i class="fas fa-list"></i> <span>Ver Lista</span>
                                </a>
                                <a href="clientes.php" class="btn-tile">
                                    <i class="fas fa-users"></i> <span>Clientes</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Frota Module -->
                    <div class="col-md-6">
                        <div class="card-premium">
                            <div class="action-header">
                                <div class="action-title text-secondary">
                                    <i class="fas fa-bus"></i> Frota & Veículos
                                </div>
                            </div>
                            <div class="grid-buttons">
                                <a href="frota.php" class="btn-tile">
                                    <i class="fas fa-truck"></i> <span>Meus Veículos</span>
                                </a>
                                <a href="manutencoes.php" class="btn-tile">
                                    <i class="fas fa-tools"></i> <span>Manutenções</span>
                                </a>
                                <?php if(file_exists('rotas.php')): ?>
                                <a href="rotas.php" class="btn-tile">
                                    <i class="fas fa-route"></i> <span>Rotas</span>
                                </a>
                                <?php else: ?>
                                <a href="#" class="btn-tile text-muted disabled">
                                    <i class="fas fa-route"></i> <span>Rotas</span>
                                </a>
                                <?php endif; ?>
                                
                                <a href="#" class="btn-tile text-muted disabled">
                                    <i class="fas fa-gas-pump"></i> <span>Abastecimento</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Financeiro Module -->
                    <div class="col-12">
                        <div class="card-premium">
                            <div class="action-header d-flex justify-content-between align-items-center">
                                <div class="action-title text-success">
                                    <i class="fas fa-chart-line"></i> Desempenho Financeiro
                                </div>
                                <a href="financeiro.php" class="btn btn-sm btn-outline-success rounded-pill px-3">Ver Completo</a>
                            </div>
                            <div class="card-body">
                                <canvas id="fluxoCaixaChart" height="80"></canvas>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Coluna Direita: Admin Tools -->
            <div class="col-lg-4">
                 <div class="card-premium mb-4">
                    <div class="action-header">
                        <div class="action-title text-dark">
                            <i class="fas fa-cog"></i> Administrativo
                        </div>
                    </div>
                    <?php if (isset($_SESSION['usuario_nivel']) && $_SESSION['usuario_nivel'] == 'admin'): ?>
                    <div class="p-3">
                        <div class="list-group list-group-flush border-0">
                             <a href="usuarios.php" class="list-group-item list-group-item-action d-flex align-items-center py-3 border-0 rounded mb-1">
                                <span class="bg-light p-2 rounded me-3 text-dark"><i class="fas fa-users"></i></span>
                                Equipe
                                <i class="fas fa-chevron-right ms-auto text-muted small"></i>
                             </a>
                             <a href="logs.php" class="list-group-item list-group-item-action d-flex align-items-center py-3 border-0 rounded mb-1">
                                <span class="bg-light p-2 rounded me-3 text-dark"><i class="fas fa-history"></i></span>
                                Logs de Atividade
                                <i class="fas fa-chevron-right ms-auto text-muted small"></i>
                             </a>
                             <a href="config_email.php" class="list-group-item list-group-item-action d-flex align-items-center py-3 border-0 rounded mb-1">
                                <span class="bg-light p-2 rounded me-3 text-dark"><i class="fas fa-envelope"></i></span>
                                Configurações
                                <i class="fas fa-chevron-right ms-auto text-muted small"></i>
                             </a>
                             <a href="backup.php" class="list-group-item list-group-item-action d-flex align-items-center py-3 border-0 rounded text-warning bg-warning-subtle mt-2">
                                <span class="p-2 rounded me-3 text-warning"><i class="fas fa-database"></i></span>
                                Fazer Backup
                                <i class="fas fa-download ms-auto small"></i>
                             </a>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="p-4 text-center text-muted">
                        <i class="fas fa-lock fa-2x mb-2"></i>
                        <p class="small">Acesso restrito a administradores.</p>
                    </div>
                    <?php endif; ?>
                 </div>
            </div>

        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const ctx = document.getElementById('fluxoCaixaChart').getContext('2d');
        const fluxoCaixaChart = new Chart(ctx, {
            type: 'line', 
            data: {
                labels: <?php echo json_encode($labels); ?>,
                datasets: [{
                    label: 'Entrada',
                    data: <?php echo json_encode($data_entrada); ?>,
                    borderColor: '#10B981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.4,
                    fill: true
                },
                {
                    label: 'Saída',
                    data: <?php echo json_encode($data_saida); ?>,
                    borderColor: '#EF4444',
                    backgroundColor: 'rgba(239, 68, 68, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'top', align: 'end' } },
                scales: {
                    y: { 
                        beginAtZero: true, 
                        grid: { borderDash: [2, 4] } 
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    </script>
</body>
</html>