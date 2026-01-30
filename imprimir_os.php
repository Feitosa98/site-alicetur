<?php
require_once 'auth_check.php';
require_once 'config/db_alice.php';

if (!isset($_GET['id'])) {
    die("OS não informada.");
}

$id = $_GET['id'];

// Buscar dados da OS com JOINs, adaptado para Alicetur
$stmt = $pdo->prepare("
    SELECT os.*, 
           c.nome as cliente_nome, c.telefone as cliente_telefone, c.email as cliente_email,
           v.modelo as veiculo_modelo, v.placa as veiculo_placa,
           m.nome as motorista_nome
    FROM ordens_servico os
    LEFT JOIN clientes c ON os.cliente_id = c.id
    LEFT JOIN veiculos v ON os.veiculo_id = v.id
    LEFT JOIN motoristas m ON os.motorista_id = m.id
    WHERE os.id = ?
");
$stmt->execute([$id]);
$os = $stmt->fetch();

if (!$os) {
    die("OS não encontrada.");
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OS #
        <?php echo str_pad($os['id'], 4, '0', STR_PAD_LEFT); ?> - Alicetur
    </title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <!-- html2pdf.js -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <style>
        body {
            background: #f4f6f9;
            font-family: 'Inter', sans-serif;
            color: #1e293b;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        #invoice-page {
            max-width: 210mm;
            min-height: 297mm;
            margin: 30px auto;
            background: white;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .company-info h2 {
            font-weight: 700;
            color: #0d6efd;
            margin: 0;
        }

        .company-info p {
            margin: 0;
            color: #64748b;
            font-size: 14px;
        }

        .invoice-details {
            text-align: right;
        }

        .invoice-details h3 {
            color: #0d6efd;
            font-weight: 700;
            margin: 0;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            margin-top: 5px;
            background: #e2e8f0;
            color: #475569;
        }

        .section-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            color: #94a3b8;
            margin-bottom: 10px;
        }

        .info-box {
            background: #f8fafc;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
        }

        .info-label {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 2px;
        }

        .info-value {
            font-size: 15px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 12px;
        }

        .service-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        .service-table th {
            text-align: left;
            padding: 12px 15px;
            background: #f1f5f9;
            color: #475569;
            font-weight: 600;
            text-transform: uppercase;
            border-bottom: 1px solid #e2e8f0;
        }

        .service-table td {
            padding: 15px;
            border-bottom: 1px solid #e2e8f0;
        }

        .total-section {
            background: #1e293b;
            color: white;
            padding: 20px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .total-amount {
            font-size: 24px;
            font-weight: 700;
        }

        .footer {
            margin-top: 60px;
            padding-top: 30px;
            border-top: 1px solid #e2e8f0;
        }

        .actions-bar {
            position: fixed;
            bottom: 30px;
            right: 30px;
            display: flex;
            gap: 15px;
            z-index: 1000;
        }

        @media print {
            .actions-bar {
                display: none !important;
            }

            #invoice-page {
                box-shadow: none;
                margin: 0;
                width: 100%;
            }
        }
    </style>
</head>

<body>

    <div class="actions-bar">
        <a href="ordens_servico.php" class="btn btn-secondary shadow-lg">
            <i class="fas fa-arrow-left me-2"></i> Voltar
        </a>
        <button onclick="gerarPDF()" class="btn btn-primary shadow-lg">
            <i class="fas fa-file-pdf me-2"></i> Baixar PDF
        </button>
        <button onclick="window.print()" class="btn btn-dark shadow-lg">
            <i class="fas fa-print me-2"></i> Imprimir
        </button>
    </div>

    <div id="invoice-page">
        <!-- Header -->
        <div class="invoice-header">
            <div class="d-flex align-items-center">
                <img src="logo-alicetur.jpg" alt="Logo" style="height: 60px; margin-right: 20px;">
                <div class="company-info">
                    <h2>Alicetur Viagens</h2>
                    <p>Transporte e Turismo</p>
                    <p>Manaus - AM</p>
                </div>
            </div>
            <div class="invoice-details">
                <h3>OS #
                    <?php echo str_pad($os['id'], 4, '0', STR_PAD_LEFT); ?>
                </h3>
                <p>Data:
                    <?php echo date('d/m/Y', strtotime($os['created_at'])); ?>
                </p>
                <div class="status-badge">
                    <?php echo strtoupper($os['status']); ?>
                </div>
            </div>
        </div>

        <!-- Info Grid -->
        <div class="row">
            <!-- Cliente -->
            <div class="col-6">
                <div class="section-title">Dados do Cliente</div>
                <div class="info-box h-100">
                    <div class="info-label">Nome</div>
                    <div class="info-value">
                        <?php echo htmlspecialchars($os['cliente_nome'] ?? 'Cliente Removido'); ?>
                    </div>

                    <div class="info-label">Telefone</div>
                    <div class="info-value">
                        <?php echo htmlspecialchars($os['cliente_telefone'] ?? '-'); ?>
                    </div>

                    <div class="info-label">Email</div>
                    <div class="info-value">
                        <?php echo htmlspecialchars($os['cliente_email'] ?? '-'); ?>
                    </div>
                </div>
            </div>

            <!-- Veículo e Motorista -->
            <div class="col-6">
                <div class="section-title">Logística</div>
                <div class="info-box h-100">
                    <?php if ($os['veiculo_id']): ?>
                        <div class="row">
                            <div class="col-6">
                                <div class="info-label">Veículo</div>
                                <div class="info-value"><?php echo htmlspecialchars($os['veiculo_modelo']); ?>
                                    <small>(<?php echo htmlspecialchars($os['veiculo_placa']); ?>)</small></div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="info-label">Veículo</div>
                        <div class="info-value text-muted">Não definido</div>
                    <?php endif; ?>

                    <div class="info-label mt-2">Motorista Responsável</div>
                    <div class="info-value">
                        <?php echo !empty($os['motorista_nome']) ? htmlspecialchars($os['motorista_nome']) : '<span class="text-muted">A definir</span>'; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Serviço Header -->
        <div class="section-title mt-4">Detalhamento do Serviço</div>

        <table class="service-table">
            <thead>
                <tr>
                    <th style="width: 70%;">Descrição</th>
                    <th style="width: 30%; text-align: right;">Total</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div style="font-weight: 600; margin-bottom: 5px;">Transporte Executivo / Turístico</div>
                        <div style="color: #64748b;">
                            <strong>Origem:</strong>
                            <?php echo htmlspecialchars($os['origem']); ?><br>
                            <strong>Destino:</strong>
                            <?php echo htmlspecialchars($os['destino']); ?><br>
                            <strong>Data Saída:</strong>
                            <?php echo date('d/m/Y H:i', strtotime($os['data_saida'])); ?>
                            <?php if (!empty($os['observacoes'])): ?>
                                <br><br><strong>Observações:</strong><br>
                                <?php echo nl2br(htmlspecialchars($os['observacoes'])); ?>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="text-end fw-bold">
                        R$
                        <?php echo number_format($os['valor'], 2, ',', '.'); ?>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Totais -->
        <div class="row mt-4">
            <div class="col-md-7">
                <p class="text-muted small">
                    <strong>Termos:</strong><br>
                    Documento para conferência interna.
                </p>
            </div>
            <div class="col-md-5">
                <div class="total-section">
                    <span class="total-label">VALOR TOTAL</span>
                    <span class="total-amount">R$
                        <?php echo number_format($os['valor'], 2, ',', '.'); ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="footer text-center mt-5">
            <small class="text-muted">Sistema Alicetur - Impresso em
                <?php echo date('d/m/Y H:i'); ?>
            </small>
        </div>
    </div>

    <script>
        function gerarPDF() {
            const elemento = document.getElementById('invoice-page');
            const opt = {
                margin: 0,
                filename: 'OS_<?php echo $os['id']; ?>.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2 },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };
            html2pdf().set(opt).from(elemento).save();
        }
    </script>
</body>

</html>