<?php
require_once 'auth_check.php';
require_once 'config/db_alice.php';

// Filtros
$mes = $_GET['mes'] ?? date('m');
$ano = $_GET['ano'] ?? date('Y');
$tipo = $_GET['tipo'] ?? 'todos';

// Processar Novo Lançamento
$msg = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['acao']) && $_POST['acao'] == 'adicionar') {
    $tipo_lan = $_POST['tipo'];
    $descricao = $_POST['descricao'];
    $valor = str_replace(',', '.', $_POST['valor']);
    $categoria = $_POST['categoria_id'];
    $data_reg = $_POST['data_registro'];

    try {
        $stmt = $pdo->prepare("INSERT INTO financeiro (tipo, descricao, valor, categoria_id, data_registro) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$tipo_lan, $descricao, $valor, $categoria, $data_reg]);
        $msg = '<div class="alert alert-success alert-dismissible fade show">Lançamento adicionado! <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    } catch (PDOException $e) {
        $msg = '<div class="alert alert-danger alert-dismissible fade show">Erro: ' . $e->getMessage() . ' <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

// Consultas KPI
$where = "WHERE MONTH(data_registro) = ? AND YEAR(data_registro) = ?";
$params = [$mes, $ano];

if ($tipo != 'todos') {
    $where .= " AND tipo = ?";
    $params[] = $tipo;
}

// Entradas
$stmtEnt = $pdo->prepare("SELECT SUM(valor) FROM financeiro WHERE tipo='entrada' AND MONTH(data_registro)=? AND YEAR(data_registro)=?");
$stmtEnt->execute([$mes, $ano]);
$total_entrada = $stmtEnt->fetchColumn() ?: 0;

// Saídas
$stmtSai = $pdo->prepare("SELECT SUM(valor) FROM financeiro WHERE tipo='saida' AND MONTH(data_registro)=? AND YEAR(data_registro)=?");
$stmtSai->execute([$mes, $ano]);
$total_saida = $stmtSai->fetchColumn() ?: 0;

$saldo = $total_entrada - $total_saida;

// Lista de Lançamentos
$sql = "SELECT f.*, c.nome as categoria_nome, c.cor as categoria_cor 
        FROM financeiro f 
        LEFT JOIN categorias c ON f.categoria_id = c.id 
        $where 
        ORDER BY f.data_registro DESC";
$stmtList = $pdo->prepare($sql);
$stmtList->execute($params);
$lancamentos = $stmtList->fetchAll();

// Categorias para Modal
$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nome")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financeiro - Alicetur</title>
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="style_premium.css" rel="stylesheet"> <!-- Premium Theme -->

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

        .card-kpi {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.02);
            transition: transform 0.2s;
        }

        .card-kpi:hover {
            transform: translateY(-2px);
        }

        .kpi-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .table-custom th {
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            color: #6c757d;
            letter-spacing: 0.5px;
        }

        .badge-cat {
            font-weight: 500;
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            border-radius: 6px;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-premium mb-4">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-arrow-left me-2"></i> Alicetur</a>
            <span class="navbar-text fw-bold text-dark">Controle Financeiro</span>
        </div>
    </nav>

    <div class="container">

        <?php echo $msg; ?>

        <!-- KPI Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card card-kpi h-100 p-3">
                    <div class="d-flex align-items-center">
                        <div class="kpi-icon bg-success bg-opacity-10 text-success me-3"><i class="fas fa-arrow-up"></i>
                        </div>
                        <div>
                            <div class="text-muted small fw-bold">RECEITAS</div>
                            <div class="h4 mb-0 text-success fw-bold">R$
                                <?php echo number_format($total_entrada, 2, ',', '.'); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-kpi h-100 p-3">
                    <div class="d-flex align-items-center">
                        <div class="kpi-icon bg-danger bg-opacity-10 text-danger me-3"><i class="fas fa-arrow-down"></i>
                        </div>
                        <div>
                            <div class="text-muted small fw-bold">DESPESAS</div>
                            <div class="h4 mb-0 text-danger fw-bold">R$
                                <?php echo number_format($total_saida, 2, ',', '.'); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-kpi h-100 p-3">
                    <div class="d-flex align-items-center">
                        <div class="kpi-icon bg-primary bg-opacity-10 text-primary me-3"><i class="fas fa-wallet"></i>
                        </div>
                        <div>
                            <div class="text-muted small fw-bold">SALDO DO MÊS</div>
                            <div class="h4 mb-0 text-dark fw-bold">R$ <?php echo number_format($saldo, 2, ',', '.'); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Botões de Ação -->
    <div class="d-flex justify-content-end mb-4 gap-2">
        <a href="imprimir_financeiro.php?mes=<?php echo $mes; ?>&ano=<?php echo $ano; ?>" target="_blank"
            class="btn btn-outline-dark">
            <i class="fas fa-print me-2"></i> Imprimir Relatório
        </a>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalLancamento">
            <i class="fas fa-plus me-2"></i> Novo Lançamento
        </button>
    </div>

    <!-- Filters & Actions -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-auto">
                    <select name="mes" class="form-select border-0 bg-light fw-bold" onchange="this.form.submit()">
                        <?php for ($i = 1; $i <= 12; $i++):
                            $sel = ($i == $mes) ? 'selected' : ''; ?>
                            <option value="<?php echo $i; ?>" <?php echo $sel; ?>>
                                <?php echo strftime('%B', mktime(0, 0, 0, $i, 1)); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <select name="ano" class="form-select border-0 bg-light fw-bold" onchange="this.form.submit()">
                        <option value="2025" <?php echo ($ano == 2025) ? 'selected' : ''; ?>>2025</option>
                        <option value="2026" <?php echo ($ano == 2026) ? 'selected' : ''; ?>>2026</option>
                    </select>
                </div>
                <div class="col-auto ms-auto">
                    <button type="button" class="btn btn-primary fw-bold" data-bs-toggle="modal"
                        data-bs-target="#modalFinanceiro">
                        <i class="fas fa-plus me-1"></i> Novo Lançamento
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Transactions List -->
    <!-- Transactions List (Modern List) -->
    <h5 class="fw-bold text-dark mb-3"><i class="fas fa-list-ul me-2"></i>Extrato das Movimentações</h5>
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="list-group list-group-flush">
                <?php foreach ($lancamentos as $l): ?>
                    <div class="list-group-item p-3 border-0 border-bottom hover-bg-light transition-all">
                        <div class="d-flex align-items-center justify-content-between">

                            <!-- Left: Icon & Date -->
                            <div class="d-flex align-items-center" style="min-width: 200px;">
                                <?php
                                $icon = match ($l['categoria_nome']) {
                                    'Manutenção' => 'tools',
                                    'Abastecimento' => 'gas-pump',
                                    'Viagem' => 'bus',
                                    'Receita' => 'hand-holding-usd',
                                    default => 'dollar-sign'
                                };
                                $bg = $l['categoria_cor'] ?? 'primary';
                                ?>
                                <div class="rounded-circle bg-<?php echo $bg; ?> bg-opacity-10 text-<?php echo $bg; ?> p-3 d-flex align-items-center justify-content-center me-3"
                                    style="width: 48px; height: 48px;">
                                    <i class="fas fa-<?php echo $icon; ?>"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark">
                                        <?php echo date('d/m/Y', strtotime($l['data_registro'])); ?>
                                    </div>
                                    <small
                                        class="text-muted"><?php echo date('H:i', strtotime($l['data_registro'])); ?></small>
                                </div>
                            </div>

                            <!-- Center: Description & Category -->
                            <div class="flex-grow-1 px-4">
                                <div class="d-flex align-items-center mb-1">
                                    <span
                                        class="fw-bold text-dark me-2"><?php echo htmlspecialchars($l['descricao']); ?></span>
                                    <?php if ($l['ordem_servico_id']): ?>
                                        <a href="imprimir_os.php?id=<?php echo $l['ordem_servico_id']; ?>" target="_blank"
                                            class="badge bg-light text-primary border text-decoration-none">
                                            <i class="fas fa-link me-1"></i> OS #<?php echo $l['ordem_servico_id']; ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <span
                                    class="badge rounded-pill bg-<?php echo $bg; ?> bg-opacity-10 text-<?php echo $bg; ?> fw-normal border border-<?php echo $bg; ?> border-opacity-25">
                                    <?php echo htmlspecialchars($l['categoria_nome'] ?? 'Geral'); ?>
                                </span>
                            </div>

                            <!-- Right: Value & Actions -->
                            <div class="text-end" style="min-width: 150px;">
                                <div
                                    class="h5 fw-bold mb-1 <?php echo ($l['tipo'] == 'entrada') ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo ($l['tipo'] == 'entrada') ? '+' : '-'; ?> R$
                                    <?php echo number_format($l['valor'], 2, ',', '.'); ?>
                                </div>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-link text-muted p-0 text-decoration-none"
                                        data-bs-toggle="dropdown">
                                        <i class="fas fa-ellipsis-h"></i> Opções
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow">
                                        <li><a class="dropdown-item text-danger" href="#"><i class="fas fa-trash me-2"></i>
                                                Excluir</a></li>
                                    </ul>
                                </div>
                            </div>

                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (count($lancamentos) == 0): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-receipt fa-3x text-muted opacity-25 mb-3"></i>
                        <h5 class="text-muted">Nenhum lançamento encontrado.</h5>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    </div>

    <!-- Modal Financeiro -->
    <div class="modal fade" id="modalFinanceiro" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Novo Lançamento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST">
                        <input type="hidden" name="acao" value="adicionar">

                        <div class="btn-group w-100 mb-3" role="group">
                            <input type="radio" class="btn-check" name="tipo" id="ent" value="entrada" checked>
                            <label class="btn btn-outline-success" for="ent">Entrada</label>

                            <input type="radio" class="btn-check" name="tipo" id="sai" value="saida">
                            <label class="btn btn-outline-danger" for="sai">Saída</label>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Descrição</label>
                            <input type="text" name="descricao" class="form-control" required
                                placeholder="Ex: Pagamento Cliente X">
                        </div>

                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label">Valor (R$)</label>
                                <input type="number" step="0.01" name="valor" class="form-control" required>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Data</label>
                                <input type="datetime-local" name="data_registro" class="form-control" required
                                    value="<?php echo date('Y-m-d\TH:i'); ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Categoria</label>
                            <select name="categoria_id" class="form-select" required>
                                <?php foreach ($categorias as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['nome']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Salvar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>