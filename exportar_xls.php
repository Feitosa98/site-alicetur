<?php
require_once 'auth_check.php';
require_once 'config/db_alice.php';

$inicio = $_GET['inicio'] ?? date('Y-m-01');
$fim = $_GET['fim'] ?? date('Y-m-t');
$filename = "Relatorio_Financeiro_$inicio_a_$fim.xls";

// Configurar Headers para Download Excel
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=$filename");
header("Pragma: no-cache");
header("Expires: 0");

// Buscar Dados
$sql = "SELECT f.*, c.nome as categoria_nome 
        FROM financeiro f
        LEFT JOIN categorias c ON f.categoria_id = c.id
        WHERE f.data_registro BETWEEN ? AND ?
        ORDER BY f.data_registro ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$inicio, $fim]);
$dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Output Tabela HTML (O Excel lê isso como Planilha)
?>
<meta charset="utf-8">
<table border="1">
    <thead>
        <tr style="background-color: #f0f0f0;">
            <th>ID</th>
            <th>Data</th>
            <th>Tipo</th>
            <th>Categoria</th>
            <th>Descrição</th>
            <th>Valor (R$)</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($dados as $ row): ?>
        <tr>
            <td><?php echo $row['id']; ?></td>
            <td><?php echo date('d/m/Y', strtotime($row['data_registro'])); ?></td>
            <td style="color: <?php echo $row['tipo'] == 'entrada' ? 'green' : 'red'; ?>">
                <?php echo strtoupper($row['tipo']); ?>
            </td>
            <td><?php echo utf8_decode($row['categoria_nome']); ?></td>
            <td><?php echo utf8_decode($row['descricao']); ?></td>
            <td style="text-align: right;">
                <?php echo number_format($row['valor'], 2, ',', '.'); ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
