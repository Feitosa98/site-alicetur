<?php
require_once 'auth_check.php';
require_once 'config/db_alice.php';

// Filtros
$inicio = $_GET['inicio'] ?? date('Y-m-01');
$fim = $_GET['fim'] ?? date('Y-m-t');

// 1. Dados para o Gráfico (Agrupado por Mês)
// Se o período for curto (dentro do mesmo mês), agrupa por dia? Não, vamos manter mensal/geral por enquanto ou Categoria.
// Vamos fazer um gráfico de Linha (Evolução) e um de Pizza (Categorias).

// Gráfico 1: Evolução Receitas x Despesas
$sqlChart = "
    SELECT 
        DATE_FORMAT(data_registro, '%Y-%m') as mes_ano,
        SUM(CASE WHEN tipo = 'entrada' THEN valor ELSE 0 END) as receitas,
        SUM(CASE WHEN tipo = 'saida' THEN valor ELSE 0 END) as despesas
    FROM financeiro
    WHERE data_registro BETWEEN ? AND ?
    GROUP BY DATE_FORMAT(data_registro, '%Y-%m')
    ORDER BY mes_ano ASC
";
$stmt = $pdo->prepare($sqlChart);
$stmt->execute([$inicio, $fim]);
$chartData = $stmt->fetchAll(PDO::FETCH_ASSOC);

$labels = [];
$receitas = [];
$despesas = [];
foreach ($chartData as $d) {
    $labels[] = date('m/Y', strtotime($d['mes_ano'] . '-01'));
    $receitas[] = $d['receitas'];
    $despesas[] = $d['despesas'];
}

// Gráfico 2: Despesas por Categoria
$sqlCat = "
    SELECT c.nome, SUM(f.valor) as total
    FROM financeiro f
    JOIN categorias c ON f.categoria_id = c.id
    WHERE f.tipo = 'saida' AND f.data_registro BETWEEN ? AND ?
    GROUP BY c.id
    ORDER BY total DESC
";
$stmtCat = $pdo->prepare($sqlCat);
$stmtCat->execute([$inicio, $fim]);
$catData = $stmtCat->fetchAll(PDO::FETCH_ASSOC);

$catLabels = [];
$catValues = [];
foreach ($catData as $c) {
    $catLabels[] = $c['nome'];
    $catValues[] = $c['total'];
}

// Resumo Total
$total_rec = array_sum($receitas);
$total_desp = array_sum($despesas);
$saldo_periodo = $total_rec - $total_desp;
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatórios Avançados - Alicetur</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style_premium.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-premium mb-4">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-arrow-left me-2"></i> Voltar</a>
            <span class="navbar-text fw-bold">Relatórios Gerenciais</span>
        </div>
    </nav>

    <div class="container pb-5">

        <!-- Filtros -->
        <div class="card card-premium mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Data Início</label>
                        <input type="date" name="inicio" class="form-control" value="<?php echo $inicio; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Data Fim</label>
                        <input type="date" name="fim" class="form-control" value="<?php echo $fim; ?>">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100 fw-bold">
                            <i class="fas fa-sync-alt me-2"></i> Atualizar
                        </button>
                    </div>
                    <div class="col-md-3">
                        <a href="exportar_xls.php?inicio=<?php echo $inicio; ?>&fim=<?php echo $fim; ?>" target="_blank"
                            class="btn btn-success w-100 fw-bold">
                            <i class="fas fa-file-excel me-2"></i> Baixar Excel
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Resumo Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card card-premium p-3 text-center">
                    <div class="text-muted small fw-bold">RECEITAS DO PERÍODO</div>
                    <div class="h3 text-success fw-bold mb-0">R$
                        <?php echo number_format($total_rec, 2, ',', '.'); ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-premium p-3 text-center">
                    <div class="text-muted small fw-bold">DESPESAS DO PERÍODO</div>
                    <div class="h3 text-danger fw-bold mb-0">R$
                        <?php echo number_format($total_desp, 2, ',', '.'); ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-premium p-3 text-center">
                    <div class="text-muted small fw-bold">SALDO LÍQUIDO</div>
                    <div class="h3 text-primary fw-bold mb-0">R$
                        <?php echo number_format($saldo_periodo, 2, ',', '.'); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row g-4">
            <div class="col-md-8">
                <div class="card card-premium h-100">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-4">Evolução Financeira</h5>
                        <canvas id="evolutionChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-premium h-100">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-4">Despesas por Categoria</h5>
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script>
        // Chart 1: Evolution
        new Chart(document.getElementById('evolutionChart'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($labels); ?>,
                datasets: [
                    { label: 'Receitas', data: <?php echo json_encode($receitas); ?>, backgroundColor: '#198754' },
                    { label: 'Despesas', data: <?php echo json_encode($despesas); ?>, backgroundColor: '#dc3545' }
                ]
            },
            options: { responsive: true }
        });

        // Chart 2: Categories
        new Chart(document.getElementById('categoryChart'), {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($catLabels); ?>,
                datasets: [{
                    data: <?php echo json_encode($catValues); ?>,
                    backgroundColor: ['#0d6efd', '#6610f2', '#6f42c1', '#d63384', '#dc3545', '#fd7e14', '#ffc107', '#198754', '#20c997', '#0dcaf0']
                }]
            },
            options: { responsive: true }
        });
    </script>
</body>

</html>