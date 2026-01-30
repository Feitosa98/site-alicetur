<?php
require_once 'auth_check.php';
require_once 'config/db_alice.php';

$mes = $_GET['mes'] ?? date('m');
$ano = $_GET['ano'] ?? date('Y');

// Nome do Mês
setlocale(LC_TIME, 'pt_BR', 'pt_BR.utf-8', 'pt_BR.utf-8', 'portuguese');
$mes_nome = ucfirst(strftime('%B', mktime(0, 0, 0, $mes, 10)));

// Buscar Lançamentos
$sql = "SELECT f.*, c.nome as categoria_nome 
        FROM financeiro f
        LEFT JOIN categorias c ON f.categoria_id = c.id
        WHERE MONTH(data_registro) = ? AND YEAR(data_registro) = ?
        ORDER BY data_registro ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$mes, $ano]);
$lancamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Totais
$total_entradas = 0;
$total_saidas = 0;
foreach ($lancamentos as $l) {
    if ($l['tipo'] == 'entrada')
        $total_entradas += $l['valor'];
    else
        $total_saidas += $l['valor'];
}
$saldo = $total_entradas - $total_saidas;

?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Relatório Financeiro -
        <?php echo "$mes_nome/$ano"; ?>
    </title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            padding: 20px;
            color: #000;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #000;
            padding-bottom: 15px;
        }

        .header h1 {
            margin: 0;
            font-size: 24px;
            text-transform: uppercase;
        }

        .header p {
            margin: 5px 0 0;
            color: #555;
        }

        .summary-box {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            border: 1px solid #ccc;
            padding: 15px;
            background: #f9f9f9;
        }

        .sum-item {
            text-align: center;
            width: 30%;
        }

        .sum-label {
            font-size: 12px;
            text-transform: uppercase;
            color: #777;
            font-weight: bold;
        }

        .sum-val {
            font-size: 18px;
            font-weight: bold;
            margin-top: 5px;
        }

        .text-success {
            color: #198754;
        }

        .text-danger {
            color: #dc3545;
        }

        .text-primary {
            color: #0d6efd;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        th,
        td {
            border-bottom: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        th {
            background: #eee;
            text-transform: uppercase;
        }

        .btn-print {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #000;
            color: #fff;
            border: none;
            padding: 10px 20px;
            cursor: pointer;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }

        @media print {
            .btn-print {
                display: none;
            }
        }
    </style>
</head>

<body>

    <button onclick="window.print()" class="btn-print"><i class="fas fa-print"></i> Imprimir</button>

    <div class="header">
        <h1>Relatório Financeiro</h1>
        <p>Alicetur Transportes e Turismo</p>
        <p>Período: <strong>
                <?php echo "$mes_nome de $ano"; ?>
            </strong></p>
    </div>

    <div class="summary-box">
        <div class="sum-item">
            <div class="sum-label">Total Entradas</div>
            <div class="sum-val text-success">R$
                <?php echo number_format($total_entradas, 2, ',', '.'); ?>
            </div>
        </div>
        <div class="sum-item">
            <div class="sum-label">Total Saídas</div>
            <div class="sum-val text-danger">R$
                <?php echo number_format($total_saidas, 2, ',', '.'); ?>
            </div>
        </div>
        <div class="sum-item">
            <div class="sum-label">Saldo Final</div>
            <div class="sum-val text-primary">R$
                <?php echo number_format($saldo, 2, ',', '.'); ?>
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th width="12%">Data</th>
                <th width="10%">Tipo</th>
                <th width="40%">Descrição / Categoria</th>
                <th width="15%" style="text-align:right;">Valor (R$)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lancamentos as $l): ?>
                <tr>
                    <td>
                        <?php echo date('d/m/Y', strtotime($l['data_registro'])); ?>
                    </td>
                    <td>
                        <?php if ($l['tipo'] == 'entrada'): ?>
                            <span style="color:#198754; font-weight:bold;">ENTRADA</span>
                        <?php else: ?>
                            <span style="color:#dc3545; font-weight:bold;">SAÍDA</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="font-weight:bold;">
                            <?php echo htmlspecialchars($l['descricao']); ?>
                        </div>
                        <div style="color:#666; font-size:11px;">
                            <?php echo htmlspecialchars($l['categoria_nome'] ?? '-'); ?>
                        </div>
                    </td>
                    <td style="text-align:right;">
                        <?php echo number_format($l['valor'], 2, ',', '.'); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div style="margin-top: 40px; text-align: center; font-size: 11px; color: #999;">
        Gerado pelo Sistema Alicetur em
        <?php echo date('d/m/Y H:i'); ?>
    </div>

</body>

</html>