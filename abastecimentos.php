<?php
require_once 'auth_check.php';
require_once 'config/db_alice.php';

$msg = '';

// Processar Formulário
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['acao']) && $_POST['acao'] == 'adicionar') {
    $veiculo_id = $_POST['veiculo_id'];
    $motorista_id = !empty($_POST['motorista_id']) ? $_POST['motorista_id'] : null;
    $data = $_POST['data'];
    $litros = str_replace(',', '.', $_POST['litros']);
    $valor_litro = str_replace(',', '.', $_POST['valor_litro']);
    $valor_total = str_replace(',', '.', $_POST['valor_total']);
    $km = $_POST['km'];
    $tipo = $_POST['tipo_combustivel'];
    $posto = $_POST['posto'];

    // Se valor total não foi preenchido, calcula
    if (empty($valor_total)) {
        $valor_total = $litros * $valor_litro;
    }

    try {
        $pdo->beginTransaction();

        $sql = "INSERT INTO abastecimentos (veiculo_id, motorista_id, data_abastecimento, litros, valor_litro, valor_total, tipo_combustivel, km_momento, posto) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$veiculo_id, $motorista_id, $data, $litros, $valor_litro, $valor_total, $tipo, $km, $posto]);

        // Atualizar KM do veículo
        $pdo->prepare("UPDATE veiculos SET km_atual = GREATEST(km_atual, ?) WHERE id = ?")->execute([$km, $veiculo_id]);

        $pdo->commit();
        $msg = '<div class="alert alert-success alert-dismissible fade show">Abastecimento registrado! <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    } catch (PDOException $e) {
        $pdo->rollBack();
        $msg = '<div class="alert alert-danger alert-dismissible fade show">Erro: ' . $e->getMessage() . ' <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

// Buscar Dados para Selects
$veiculos = $pdo->query("SELECT * FROM veiculos ORDER BY modelo")->fetchAll();
$motoristas = $pdo->query("SELECT * FROM motoristas ORDER BY nome")->fetchAll();

// Listagem
$stmtList = $pdo->query("
    SELECT a.*, v.modelo, v.placa, m.nome as motorista_nome
    FROM abastecimentos a
    JOIN veiculos v ON a.veiculo_id = v.id
    LEFT JOIN motoristas m ON a.motorista_id = m.id
    ORDER BY a.data_abastecimento DESC
    LIMIT 100
");
$abastecimentos = $stmtList->fetchAll();

// KPIs Simples
$mes = date('m');
$kpi_litros = $pdo->query("SELECT SUM(litros) FROM abastecimentos WHERE MONTH(data_abastecimento) = $mes")->fetchColumn() ?: 0;
$kpi_valor = $pdo->query("SELECT SUM(valor_total) FROM abastecimentos WHERE MONTH(data_abastecimento) = $mes")->fetchColumn() ?: 0;
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Abastecimento - Alicetur</title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style_premium.css" rel="stylesheet"> <!-- Premium Theme -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8f9fa; }
        .navbar-premium { background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .navbar-brand { color: #0d6efd !important; font-weight: 700; }
        
        .kpi-card { border: none; border-radius: 12px; background: white; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .icon-box { width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; }

        @media print {
            .navbar-premium, .btn, .modal, .alert { display: none !important; }
            body { background: white; }
            .container { max-width: 100%; padding: 0; }
            .card { border: none !important; box-shadow: none !important; }
            .table { width: 100% !important; border-color: #ddd !important; }
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-premium mb-4">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-arrow-left me-2"></i> Alicetur</a>
            <span class="navbar-text fw-bold text-dark">Controle de Abastecimento</span>
        </div>
    </nav>

    <div class="container">
        
        <?php echo $msg; ?>

        <!-- KPIs -->
        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <div class="kpi-card d-flex align-items-center">
                    <div class="icon-box bg-warning bg-opacity-10 text-warning me-3"><i class="fas fa-gas-pump"></i></div>
                    <div>
                        <div class="text-muted small fw-bold">TOTAL LITROS (MÊS)</div>
                        <div class="h3 mb-0 fw-bold"><?php echo number_format($kpi_litros, 2, ',', '.'); ?> L</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="kpi-card d-flex align-items-center">
                    <div class="icon-box bg-danger bg-opacity-10 text-danger me-3"><i class="fas fa-money-bill-wave"></i></div>
                    <div>
                        <div class="text-muted small fw-bold">GASTO TOTAL (MÊS)</div>
                        <div class="h3 mb-0 fw-bold">R$ <?php echo number_format($kpi_valor, 2, ',', '.'); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Histórico Recente</h5>
            <div>
                <button onclick="window.print()" class="btn btn-outline-secondary me-2"><i class="fas fa-print"></i> Imprimir</button>
                <button class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#modalAbastecimento">
                    <i class="fas fa-plus me-2"></i> Registrar Abastecimento
                </button>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Data</th>
                            <th>Veículo</th>
                            <th>Posto / Combustível</th>
                            <th>KM</th>
                            <th>Litros</th>
                            <th>Preço/L</th>
                            <th class="text-end pe-4">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($abastecimentos as $a): ?>
                        <tr>
                            <td class="ps-4 text-muted border-start border-3 border-<?php echo ($a['tipo_combustivel']=='diesel')?'dark':'success'; ?>">
                                <?php echo date('d/m/Y', strtotime($a['data_abastecimento'])); ?><br>
                                <small><?php echo date('H:i', strtotime($a['data_abastecimento'])); ?></small>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($a['modelo']); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($a['placa']); ?></small>
                                <?php if($a['motorista_nome']): ?>
                                    <div class="badge bg-light text-dark border mt-1"><i class="fas fa-user me-1"></i> <?php echo htmlspecialchars($a['motorista_nome']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-medium text-dark"><?php echo htmlspecialchars($a['posto']); ?></div>
                                <span class="badge bg-secondary bg-opacity-10 text-secondary text-uppercase"><?php echo $a['tipo_combustivel']; ?></span>
                            </td>
                            <td><?php echo number_format($a['km_momento'], 0, ',', '.'); ?></td>
                            <td class="fw-bold"><?php echo number_format($a['litros'], 2, ',', '.'); ?> L</td>
                            <td class="text-muted">R$ <?php echo number_format($a['valor_litro'], 3, ',', '.'); ?></td>
                            <td class="text-end pe-4 fw-bold text-danger">R$ <?php echo number_format($a['valor_total'], 2, ',', '.'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if(empty($abastecimentos)): ?>
                            <tr><td colspan="7" class="text-center py-5 text-muted">Nenhum registro encontrado.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- Modal -->
    <div class="modal fade" id="modalAbastecimento" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Novo Abastecimento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST">
                        <input type="hidden" name="acao" value="adicionar">
                        
                        <div class="mb-3">
                            <label class="form-label">Veículo</label>
                            <select name="veiculo_id" class="form-select" required onchange="updateKm(this)">
                                <option value="">Selecione...</option>
                                <?php foreach($veiculos as $v): ?>
                                    <option value="<?php echo $v['id']; ?>" data-km="<?php echo $v['km_atual']; ?>">
                                        <?php echo $v['modelo'] . ' (' . $v['placa'] . ')'; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Motorista (Opcional)</label>
                            <select name="motorista_id" class="form-select">
                                <option value="">Selecione...</option>
                                <?php foreach($motoristas as $m): ?>
                                    <option value="<?php echo $m['id']; ?>"><?php echo $m['nome']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label">Data/Hora</label>
                                <input type="datetime-local" name="data" class="form-control" required value="<?php echo date('Y-m-d\TH:i'); ?>">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">KM Atual</label>
                                <input type="number" name="km" id="kmInput" class="form-control" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Posto</label>
                            <input type="text" name="posto" class="form-control" required placeholder="Ex: Posto Ipiranga Centro">
                        </div>
                        
                        <div class="row">
                            <div class="col-4 mb-3">
                                <label class="form-label">Litros</label>
                                <input type="number" step="0.01" name="litros" id="litros" class="form-control" required oninput="calcTotal()">
                            </div>
                            <div class="col-4 mb-3">
                                <label class="form-label">Preço/L</label>
                                <input type="number" step="0.001" name="valor_litro" id="preco" class="form-control" required oninput="calcTotal()">
                            </div>
                            <div class="col-4 mb-3">
                                <label class="form-label">Total (R$)</label>
                                <input type="number" step="0.01" name="valor_total" id="total" class="form-control" required readonly>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Tipo Combustível</label>
                            <select name="tipo_combustivel" class="form-select">
                                <option value="diesel">Diesel</option>
                                <option value="gasolina">Gasolina</option>
                                <option value="etanol">Etanol</option>
                                <option value="arla">Arla 32</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-bold">Salvar Registro</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function calcTotal() {
            const lit = parseFloat(document.getElementById('litros').value) || 0;
            const pre = parseFloat(document.getElementById('preco').value) || 0;
            const tot = lit * pre;
            document.getElementById('total').value = tot.toFixed(2);
        }

        function updateKm(select) {
            const opt = select.options[select.selectedIndex];
            const km = opt.getAttribute('data-km');
            if(km) document.getElementById('kmInput').value = km;
        }
    </script>
</body>
</html>
