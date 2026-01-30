<?php
require_once 'auth_check.php';
require_once 'config/db_alice.php';

$data = $_GET['data'] ?? date('Y-m-d');
$data_fmt = date('d/m/Y', strtotime($data));
$dia_semana = ucfirst(strftime('%A', strtotime($data)));

// Buscar Viagens do Dia
// Buscar Viagens do Dia
$sql = "SELECT os.*, c.nome as cliente_nome, v.modelo as veiculo_modelo, v.placa, m.nome as motorista_nome 
        FROM ordens_servico os
        LEFT JOIN clientes c ON os.cliente_id = c.id
        LEFT JOIN veiculos v ON os.veiculo_id = v.id
        LEFT JOIN motoristas m ON os.motorista_id = m.id
        WHERE DATE(os.data_saida) = ? AND os.status != 'cancelada'
        ORDER BY os.data_saida ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$data]);
$viagens = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Agenda Frota - <?php echo $data_fmt; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 20px;
        }

        /* Header Box */
        .header-box {
            border: 2px solid #000;
            padding: 15px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo-area {
            display: flex;
            align-items: center;
        }

        .logo-img {
            height: 60px;
            margin-right: 20px;
            filter: grayscale(100%);
        }

        /* Ink saving */
        .company-info h1 {
            margin: 0;
            font-size: 24px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .company-info p {
            margin: 0;
            font-size: 12px;
        }

        .date-box {
            text-align: right;
            border-left: 1px solid #000;
            padding-left: 20px;
        }

        .date-big {
            font-size: 32px;
            font-weight: bold;
            line-height: 1;
        }

        .date-day {
            font-size: 14px;
            text-transform: uppercase;
            margin-top: 5px;
        }

        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 8px 12px;
            font-size: 13px;
            vertical-align: middle;
        }

        th {
            background-color: #eee !important;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
        }

        .col-time {
            width: 80px;
            text-align: center;
            font-weight: bold;
            font-size: 16px;
            background: #f9f9f9;
        }

        .col-vehicle {
            width: 180px;
        }

        .col-driver {
            width: 150px;
            font-weight: bold;
        }

        .col-route {}

        .col-check {
            width: 50px;
            text-align: center;
        }

        .route-arrow {
            color: #555;
            font-size: 12px;
            margin: 2px 0;
        }

        .client-name {
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 2px;
        }

        .obs-box {
            font-style: italic;
            font-size: 11px;
            background: #f5f5f5;
            padding: 4px;
            border-radius: 4px;
            margin-top: 5px;
            display: inline-block;
        }

        /* Signatures */
        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 50px;
        }

        .sig-block {
            width: 40%;
            border-top: 1px solid #000;
            padding-top: 10px;
            text-align: center;
            font-size: 12px;
        }

        /* Print Controls */
        @media print {
            .no-print {
                display: none !important;
            }

            body {
                padding: 0;
            }
        }

        .btn-print {
            background: #000;
            color: #fff;
            border: none;
            padding: 10px 20px;
            font-weight: bold;
            cursor: pointer;
            border-radius: 5px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-print:hover {
            background: #333;
        }

        .action-bar {
            margin-bottom: 20px;
            text-align: right;
            border-bottom: 1px dashed #ccc;
            padding-bottom: 15px;
        }
    </style>
</head>

<body>

    <div class="action-bar no-print">
        <a href="agenda.php" style="text-decoration: none; color: #555; margin-right: 20px; font-weight: bold;">
            &larr; Voltar
        </a>
        <button onclick="window.print()" class="btn-print">
            <i class="fas fa-print"></i> IMPRIMIR
        </button>
    </div>

    <!-- Header -->
    <div class="header-box">
        <div class="logo-area">
            <img src="logo-alicetur.jpg" alt="Logo" class="logo-img" onerror="this.style.display='none'">
            <div class="company-info">
                <h1>Relatório de Operação</h1>
                <p>Alicetur Transportes e Turismo</p>
                <p>Controle Diário de Frota</p>
            </div>
        </div>
        <div class="date-box">
            <div class="date-big"><?php echo $data_fmt; ?></div>
            <div class="date-day"><?php echo $dia_semana; ?></div>
        </div>
    </div>

    <!-- Content -->
    <?php if (count($viagens) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th class="col-time">HORA</th>
                    <th class="col-vehicle">VEÍCULO / PLACA</th>
                    <th class="col-driver">MOTORISTA</th>
                    <th class="col-route">ROTA / CLIENTE</th>
                    <th class="col-check">OK</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($viagens as $v): ?>
                    <tr>
                        <td class="col-time">
                            <?php echo date('H:i', strtotime($v['data_saida'])); ?>
                        </td>
                        <td>
                            <div style="font-weight:bold; font-size:14px;">
                                <?php echo htmlspecialchars($v['veiculo_modelo'] ?? 'N/D'); ?>
                            </div>
                            <div style="font-family:monospace; font-size:13px; margin-top:2px;">
                                <?php echo htmlspecialchars($v['placa'] ?? '---'); ?>
                            </div>
                        </td>
                        <td class="col-driver">
                            <?php echo htmlspecialchars($v['motorista_nome'] ?? 'A DEFINIR'); ?>
                        </td>
                        <td>
                            <div class="client-name"><?php echo htmlspecialchars($v['cliente_nome']); ?></div>
                            <div style="display:flex; align-items:center; gap:8px; margin-top:4px;">
                                <span><?php echo htmlspecialchars($v['origem']); ?></span>
                                <i class="fas fa-arrow-right route-arrow"></i>
                                <strong><?php echo htmlspecialchars($v['destino']); ?></strong>
                            </div>
                            <?php if (!empty($v['observacoes'])): ?>
                                <div class="obs-box">Obs: <?php echo htmlspecialchars($v['observacoes']); ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="col-check text-center">
                            <div style="width:20px; height:20px; border:1px solid #ccc; margin:0 auto;"></div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Summary -->
        <div style="font-size: 12px; margin-bottom: 40px;">
            <strong>Total de Viagens:</strong> <?php echo count($viagens); ?>
        </div>

    <?php else: ?>
        <div style="text-align: center; padding: 50px; border: 2px dashed #ccc; color: #888;">
            <h2>Sem viagens agendadas para esta data.</h2>
        </div>
    <?php endif; ?>

    <!-- Footer Signatures -->
    <div class="signatures">
        <div class="sig-block">
            RESPONSÁVEL OPERACIONAL
        </div>
        <div class="sig-block">
            VISTO DA GERÊNCIA
        </div>
    </div>

    <div style="text-align: center; font-size: 10px; margin-top: 30px; color: #999;">
        Impresso em <?php echo date('d/m/Y H:i'); ?> • Sistema Alicetur
    </div>

</body>

</html>