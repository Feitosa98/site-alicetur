<?php
require_once 'auth_check.php';
require_once 'config/db_alice.php';

if (!isset($_GET['id'])) {
    header('Location: clientes.php');
    exit;
}
$id = $_GET['id'];

// Cliente
$cliente = $pdo->query("SELECT * FROM clientes WHERE id = $id")->fetch();

// Lista de OS deste cliente com NF
$stmtOS = $pdo->prepare("SELECT * FROM ordens_servico WHERE cliente_id = ? ORDER BY created_at DESC");
$stmtOS->execute([$id]);
$historico = $stmtOS->fetchAll();

// Totais
$total_gasto = array_sum(array_column($historico, 'valor'));
$total_v = count($historico);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico Cliente - Alicetur</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f8f9fa;
        }

        .card-custom {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        @media print {

            .btn,
            .navbar,
            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-light bg-white shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="clientes.php"><i class="fas fa-arrow-left me-2"></i>
                Voltar</a>
            <span class="navbar-text fw-bold">Histórico do Cliente</span>
        </div>
    </nav>

    <div class="container">
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card card-custom p-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h2 class="fw-bold mb-1">
                                <?php echo htmlspecialchars($cliente['nome']); ?>
                            </h2>
                            <p class="text-muted mb-0"><i class="fas fa-envelope me-2"></i>
                                <?php echo $cliente['email']; ?> | <i class="fas fa-phone ms-2 me-2"></i>
                                <?php echo $cliente['telefone']; ?>
                            </p>
                        </div>
                        <div class="text-end">
                            <div class="small text-muted">Total Gasto</div>
                            <div class="h3 fw-bold text-success">R$
                                <?php echo number_format($total_gasto, 2, ',', '.'); ?>
                            </div>
                            <div class="badge bg-primary rounded-pill">
                                <?php echo $total_v; ?> Viagens
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-custom">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold"><i class="fas fa-file-invoice-dollar me-2 text-secondary"></i> Histórico de NFs
                    e Recibos</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">OS #</th>
                            <th>Data</th>
                            <th>Serviço / Rota</th>
                            <th>Valor</th>
                            <th>Nota Fiscal (NF)</th>
                            <th class="text-end pe-4">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historico as $os): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-secondary">#
                                    <?php echo $os['id']; ?>
                                </td>
                                <td>
                                    <?php echo date('d/m/Y', strtotime($os['data_saida'])); ?>
                                </td>
                                <td>
                                    <div>
                                        <?php echo $os['origem']; ?> <i
                                            class="fas fa-arrow-right small mx-1 text-muted"></i>
                                        <?php echo $os['destino']; ?>
                                    </div>
                                </td>
                                <td class="fw-bold">R$
                                    <?php echo number_format($os['valor'], 2, ',', '.'); ?>
                                </td>
                                <td>
                                    <?php if (!empty($os['numero_nf'])): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success">
                                            NF:
                                            <?php echo $os['numero_nf']; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary">Pendente</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <a href="recibo.php?id=<?php echo $os['id']; ?>" target="_blank"
                                        class="btn btn-sm btn-outline-dark" title="Imprimir Recibo">
                                        <i class="fas fa-receipt me-1"></i> Recibo
                                    </a>
                                    <button class="btn btn-sm btn-outline-primary ms-1"
                                        onclick="addNF(<?php echo $os['id']; ?>, '<?php echo $os['numero_nf'] ?? ''; ?>')">
                                        <i class="fas fa-pen"></i> NF
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal NF -->
    <div class="modal fade" id="modalNF" tabindex="-1">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <form method="POST" action="update_nf.php">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Registrar NF</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="os_id" id="nf_os_id">
                        <div class="mb-3">
                            <label class="form-label">Número da NF</label>
                            <input type="text" name="numero_nf" id="nf_input" class="form-control"
                                placeholder="Ex: 001239">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-success w-100">Salvar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function addNF(id, current) {
            document.getElementById('nf_os_id').value = id;
            document.getElementById('nf_input').value = current;
            new bootstrap.Modal(document.getElementById('modalNF')).show();
        }
    </script>
</body>

</html>