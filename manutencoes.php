<?php
require_once 'auth_check.php';
require_once 'config/db_alice.php';

$msg = '';

// Adicionar Manutenção
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['acao']) && $_POST['acao'] == 'adicionar') {
    $veiculo_id = $_POST['veiculo_id'];
    $tipo = $_POST['tipo'];
    $descricao = $_POST['descricao'];
    $valor = str_replace(',', '.', $_POST['valor']);
    $km = $_POST['km'];
    $data = $_POST['data'];

    try {
        $stmt = $pdo->prepare("INSERT INTO manutencoes (veiculo_id, tipo, descricao, valor, km_realizado, data_manutencao) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$veiculo_id, $tipo, $descricao, $valor, $km, $data]);

        // Atualizar KM do veículo se for maior
        $pdo->prepare("UPDATE veiculos SET km_atual = GREATEST(km_atual, ?) WHERE id = ?")->execute([$km, $veiculo_id]);

        $msg = '<div class="alert alert-success alert-dismissible fade show">Manutenção registrada! <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    } catch (PDOException $e) {
        $msg = '<div class="alert alert-danger alert-dismissible fade show">Erro: ' . $e->getMessage() . ' <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

// Buscar Veículos
$veiculos = $pdo->query("SELECT * FROM veiculos ORDER BY modelo")->fetchAll();

// Listar Manutenções
$stmtList = $pdo->query("
    SELECT m.*, v.placa, v.modelo 
    FROM manutencoes m 
    JOIN veiculos v ON m.veiculo_id = v.id 
    ORDER BY m.data_manutencao DESC
");
$manutencoes = $stmtList->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manutenções - Alicetur</title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 -->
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

        .card-custom {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s;
        }

        .badge-tipo {
            font-weight: 500;
            font-size: 0.85em;
            padding: 0.5em 0.8em;
        }
    </style>
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-premium mb-4">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-arrow-left me-2"></i> Alicetur
            </a>
            <span class="navbar-text fw-bold text-dark">Gestão de Manutenções</span>
        </div>
    </nav>

    <div class="container">

        <?php echo $msg; ?>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="h4 fw-bold text-dark">Histórico de Manutenções</h2>
            <button class="btn btn-warning text-dark fw-bold shadow-sm" data-bs-toggle="modal"
                data-bs-target="#modalManutencao">
                <i class="fas fa-wrench me-2"></i> Nova Manutenção
            </button>
        </div>

        <div class="row g-4">
            <?php foreach ($manutencoes as $m): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm hover-shadow transition-all">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="d-flex align-items-center">
                                    <div
                                        class="rounded-circle bg-light p-3 me-3 text-<?php echo ($m['tipo'] == 'preventiva') ? 'success' : 'danger'; ?>">
                                        <i
                                            class="fas fa-<?php echo ($m['tipo'] == 'preventiva') ? 'check-circle' : 'tools'; ?> fa-lg"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($m['modelo']); ?>
                                        </h6>
                                        <small class="text-muted"><?php echo htmlspecialchars($m['placa']); ?></small>
                                    </div>
                                </div>
                                <span
                                    class="badge rounded-pill bg-<?php echo ($m['tipo'] == 'preventiva') ? 'success' : 'danger'; ?> bg-opacity-10 text-<?php echo ($m['tipo'] == 'preventiva') ? 'success' : 'danger'; ?> px-3 py-2">
                                    <?php echo ucfirst($m['tipo']); ?>
                                </span>
                            </div>

                            <p class="text-muted fs-6 mb-3 border-bottom pb-3">
                                <?php echo htmlspecialchars($m['descricao']); ?>
                            </p>

                            <div class="d-flex justify-content-between align-items-end">
                                <div>
                                    <div class="small text-muted mb-1"><i class="far fa-calendar-alt me-1"></i>
                                        <?php echo date('d/m/Y', strtotime($m['data_manutencao'])); ?></div>
                                    <div class="small text-muted"><i class="fas fa-road me-1"></i>
                                        <?php echo number_format($m['km_realizado'], 0, ',', '.'); ?> km</div>
                                </div>
                                <div class="text-end">
                                    <small class="text-muted d-block">Valor Total</small>
                                    <span class="h5 fw-bold text-dark mb-0">R$
                                        <?php echo number_format($m['valor'], 2, ',', '.'); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (count($manutencoes) == 0): ?>
                <div class="col-12 text-center py-5">
                    <i class="fas fa-tools fa-3x text-muted mb-3 opacity-25"></i>
                    <p class="text-muted">Nenhum registro de manutenção encontrado.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Nova Manutenção -->
    <div class="modal fade" id="modalManutencao" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title fw-bold text-dark">Registrar Manutenção</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <form method="POST">
                        <input type="hidden" name="acao" value="adicionar">

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-uppercase text-muted">Veículo</label>
                            <select name="veiculo_id" class="form-select" required>
                                <option value="">Selecione...</option>
                                <?php foreach ($veiculos as $v): ?>
                                    <option value="<?php echo $v['id']; ?>">
                                        <?php echo htmlspecialchars($v['modelo'] . ' - ' . $v['placa']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label fw-bold small text-uppercase text-muted">Data</label>
                                <input type="date" name="data" class="form-control" required
                                    value="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label fw-bold small text-uppercase text-muted">Tipo</label>
                                <select name="tipo" class="form-select" required>
                                    <option value="preventiva">Preventiva (Revisão)</option>
                                    <option value="corretiva">Corretiva (Conserto)</option>
                                    <option value="outros">Outros</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-uppercase text-muted">Descrição / Peças</label>
                            <textarea name="descricao" class="form-control" rows="3" required
                                placeholder="Ex: Troca de óleo, pastilhas, filtros..."></textarea>
                        </div>

                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label fw-bold small text-uppercase text-muted">KM Atual</label>
                                <input type="number" name="km" class="form-control" placeholder="Ex: 50000">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label fw-bold small text-uppercase text-muted">Valor Total
                                    (R$)</label>
                                <input type="number" step="0.01" name="valor" class="form-control" required
                                    placeholder="0.00">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-warning w-100 fw-bold py-2 mt-2">Salvar Registro</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>