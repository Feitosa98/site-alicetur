<?php
require_once 'auth_check.php';
require_once 'config/db_alice.php';

if (!isset($_GET['id']))
    die("OS não especificada.");

$os_id = $_GET['id'];
$stmt = $pdo->prepare("
    SELECT os.*, c.nome as cliente_nome, c.telefone 
    FROM ordens_servico os 
    JOIN clientes c ON os.cliente_id = c.id 
    WHERE os.id = ?
");
$stmt->execute([$os_id]);
$os = $stmt->fetch();

if (!$os)
    die("OS não encontrada.");

// Função robusta para valor por extenso
function valorPorExtenso($valor = 0, $maiusculas = false)
{
    if (!$valor)
        return "Zero";

    $singular = ["centavo", "real", "mil", "milhão", "bilhão", "trilhão", "quatrilhão"];
    $plural = ["centavos", "reais", "mil", "milhões", "bilhões", "trilhões", "quatrilhões"];
    $c = ["", "cem", "duzentos", "trezentos", "quatrocentos", "quinhentos", "seiscentos", "setecentos", "oitocentos", "novecentos"];
    $d = ["", "dez", "vinte", "trinta", "quarenta", "cinquenta", "sessenta", "setenta", "oitenta", "noventa"];
    $d10 = ["dez", "onze", "doze", "treze", "quatorze", "quinze", "dezesseis", "dezessete", "dezoito", "dezenove"];
    $u = ["", "um", "dois", "três", "quatro", "cinco", "seis", "sete", "oito", "nove"];

    $z = 0;
    $valor = number_format($valor, 2, ".", ".");
    $inteiro = explode(".", $valor);
    $cont = count($inteiro);
    $semCentavos = false;

    // Remove centavos se for 00
    if ($inteiro[$cont - 1] == 0) {
        unset($inteiro[$cont - 1]);
        $semCentavos = true;
    }

    $inteiro = array_values($inteiro); // Reindexar
    $count = count($inteiro);
    $rt = "";

    for ($i = 0; $i < $count; $i++) {
        $valor = $inteiro[$i];

        // Corrige bug do offset de string padding com zeros à esquerda
        $valor = str_pad($valor, 3, "0", STR_PAD_LEFT);

        $rc = (($valor > 100) && ($valor < 200)) ? "cento" : $c[$valor[0]];
        $rd = ($valor[1] < 2) ? "" : $d[$valor[1]];
        $ru = ($valor > 0) ? (($valor[1] == 1) ? $d10[$valor[2]] : $u[$valor[2]]) : "";

        $r = $rc . (($rc && ($rd || $ru)) ? " e " : "") . $rd . (($rd && $ru) ? " e " : "") . $ru;

        // Ajusta índice da unidade (t)
        // Se removeu centavos, o índice deve ser deslocado em +1
        $t = $count - 1 - $i;
        if ($semCentavos)
            $t++;

        $r .= $r ? " " . ($inteiro[$i] > 1 ? $plural[$t] : $singular[$t]) : "";

        // Lógica de "de reais" ou separadores
        if ($inteiro[$i] == "000")
            $z++;
        elseif ($z > 0)
            $z--;
        if (($t == 1) && ($z > 0) && ($inteiro[0] > 0))
            $r .= (($z > 1) ? " de " : "") . $plural[$t];

        if ($r)
            $rt = $rt . ((($i > 0) && ($i <= $count - 1) && ($inteiro[0] > 0) && ($z < 1)) ? (($i < $count - 1) ? ", " : " e ") : " ") . $r;
    }

    if (!$maiusculas) {
        return trim($rt) ? trim($rt) : "Zero";
    } else {
        return trim($rt) ? strtoupper($rt) : "Zero";
    }
}

$valor = $os['valor'];
$extenso = ucfirst(valorPorExtenso($valor));
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Recibo #<?php echo str_pad($os_id, 4, '0', STR_PAD_LEFT); ?></title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #003366;
            /* Azul Escuro Institucional */
            --accent: #2980b9;
            --text: #2c3e50;
            --border: #bdc3c7;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f5f5f5;
            padding: 40px;
            color: var(--text);
            -webkit-print-color-adjust: exact;
        }

        .container {
            max-width: 800px;
            /* A4 width approx */
            margin: 0 auto;
            background: white;
            padding: 0;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        .receipt-header {
            background: var(--primary);
            color: white;
            padding: 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 5px solid var(--accent);
        }

        .brand h1 {
            margin: 0;
            font-size: 28px;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .brand p {
            margin: 5px 0 0;
            font-size: 14px;
            opacity: 0.8;
        }

        .receipt-info {
            text-align: right;
        }

        .receipt-number {
            font-size: 32px;
            font-weight: 700;
        }

        .receipt-date {
            font-size: 14px;
            opacity: 0.9;
        }

        .receipt-body {
            padding: 50px 40px;
        }

        .amount-box {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8f9fa;
            border: 2px dashed var(--border);
            padding: 20px 30px;
            margin-bottom: 40px;
            border-radius: 8px;
        }

        .amount-label {
            font-size: 14px;
            text-transform: uppercase;
            color: #7f8c8d;
            font-weight: 600;
        }

        .amount-value {
            font-size: 36px;
            color: var(--primary);
            font-weight: 700;
        }

        .receipt-text {
            font-size: 18px;
            line-height: 1.8;
            margin-bottom: 40px;
            text-align: justify;
        }

        .receipt-text strong {
            color: var(--primary);
            border-bottom: 1px solid #ddd;
            padding-bottom: 2px;
        }

        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 60px;
            background: #fdfdfd;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #eee;
        }

        .detail-item label {
            display: block;
            font-size: 12px;
            text-transform: uppercase;
            color: #95a5a6;
            margin-bottom: 5px;
        }

        .detail-item span {
            font-size: 16px;
            font-weight: 500;
            color: #34495e;
        }

        .signature-section {
            display: flex;
            justify-content: flex-end;
            margin-top: 60px;
        }

        .signature-box {
            text-align: center;
            width: 300px;
        }

        .signature-line {
            border-top: 1px solid #333;
            margin-bottom: 10px;
        }

        .signature-name {
            font-weight: 700;
            text-transform: uppercase;
            font-size: 14px;
        }

        .signature-role {
            font-size: 12px;
            color: #7f8c8d;
        }

        .footer {
            background: #2c3e50;
            color: white;
            text-align: center;
            padding: 15px;
            font-size: 12px;
        }

        .actions {
            position: fixed;
            top: 20px;
            right: 20px;
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            font-family: inherit;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            transition: all 0.2s;
        }

        .btn-print {
            background: var(--primary);
            color: white;
        }

        .btn-close {
            background: white;
            color: #333;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        @media print {
            body {
                padding: 0;
                background: white;
            }

            .container {
                box-shadow: none;
                width: 100%;
                max-width: 100%;
            }

            .actions {
                display: none;
            }

            .receipt-header {
                -webkit-print-color-adjust: exact;
            }

            /* Force background print */
        }
    </style>
</head>

<body>

    <div class="actions">
        <button class="btn btn-close" onclick="window.close()">Fechar</button>
        <button class="btn btn-print" onclick="window.print()">Imprimir Recibo</button>
    </div>

    <div class="container">
        <!-- Cabeçalho -->
        <header class="receipt-header">
            <div class="brand">
                <!-- <h1>Alicetur</h1> -->
                <img src="logo-alicetur.jpg" alt="Alicetur Logo"
                    style="height: 80px; max-width: 250px; object-fit: contain;">
                <p style="margin-top: 5px; font-weight: 500;">Transportes e Turismo</p>
            </div>
            <div class="receipt-info">
                <div class="receipt-label">RECIBO Nº</div>
                <div class="receipt-number"><?php echo str_pad($os_id, 4, '0', STR_PAD_LEFT); ?></div>
                <div class="receipt-date"><?php echo date('d/m/Y'); ?></div>
            </div>
        </header>

        <!-- Corpo -->
        <div class="receipt-body">

            <div class="amount-box">
                <div class="amount-label">Valor do Recibo</div>
                <div class="amount-value">R$ <?php echo number_format($valor, 2, ',', '.'); ?></div>
            </div>

            <div class="receipt-text">
                Recebemos de <strong><?php echo htmlspecialchars($os['cliente_nome']); ?></strong> a importância de
                <strong><?php echo $extenso; ?></strong>, referente aos serviços de transporte prestados conforme
                descrito abaixo.
            </div>

            <div class="details-grid">
                <div class="detail-item">
                    <label>Origem</label>
                    <span><?php echo htmlspecialchars($os['origem']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Destino</label>
                    <span><?php echo htmlspecialchars($os['destino']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Data do Serviço</label>
                    <span><?php echo date('d/m/Y H:i', strtotime($os['data_saida'])); ?></span>
                </div>
                <!-- <div class="detail-item">
                    <label>Forma de Pagamento</label>
                    <span>À Vista / Transferência</span>
                </div> -->
            </div>

            <p class="receipt-text" style="font-size: 14px; text-align: center; color: #7f8c8d;">
                Para clareza e validade, firmamos o presente recibo.
            </p>

            <div class="signature-section">
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div class="signature-name">Alicetur Transportes</div>
                    <div class="signature-role">Departamento Financeiro</div>
                    <div class="signature-role" style="margin-top:5px; font-size:10px;">CNPJ: 00.000.000/0000-00</div>
                </div>
            </div>
        </div>

        <!-- Rodapé -->
        <footer class="footer">
            Alicetur Transportes | (99) 99999-9999 | contato@alicetur.com.br<br>
            Rua Exemplo, 123 - Bairro - Cidade/UF
        </footer>
    </div>

</body>

</html>