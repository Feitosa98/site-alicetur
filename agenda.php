<?php
require_once 'auth_check.php';
require_once 'config/db_alice.php';

// API: Buscar Eventos
if (isset($_GET['api']) && $_GET['api'] == 'eventos') {
    header('Content-Type: application/json');

    $start = $_GET['start'] ?? date('Y-m-d');
    $end = $_GET['end'] ?? date('Y-m-d', strtotime('+1 month'));

    $stmt = $pdo->prepare("
        SELECT os.*, c.nome as cliente_nome, v.modelo as veiculo_modelo, m.nome as motorista_nome 
        FROM ordens_servico os
        JOIN clientes c ON os.cliente_id = c.id
        LEFT JOIN veiculos v ON os.veiculo_id = v.id
        LEFT JOIN motoristas m ON os.motorista_id = m.id
        WHERE os.data_saida BETWEEN ? AND ?
    ");
    $stmt->execute([$start, $end]);
    $eventos = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $cor = match ($row['status']) {
            'concluida' => '#198754',
            'em_andamento' => '#0d6efd',
            'orcamento' => '#ffc107',
            'cancelada' => '#dc3545',
            default => '#6c757d'
        };

        $veiculo = $row['veiculo_modelo'] ?? '?';
        $motorista = $row['motorista_nome'] ?? 'S/ Motorista';

        // Título Rico: Veículo - Destino
        $titulo = "{$veiculo} ➔ {$row['destino']}";

        $eventos[] = [
            'id' => $row['id'],
            'title' => $titulo,
            'start' => $row['data_saida'],
            'color' => $cor,
            'textColor' => ($row['status'] == 'orcamento' ? '#000' : '#fff'),
            'extendedProps' => [
                'cliente' => $row['cliente_nome'],
                'veiculo' => $veiculo,
                'motorista' => $motorista,
                'destino' => $row['destino'],
                'status' => ucfirst(str_replace('_', ' ', $row['status']))
            ]
        ];
    }

    echo json_encode($eventos);
    exit;
}

// API: Checar Disponibilidade
if (isset($_GET['api']) && $_GET['api'] == 'disponibilidade') {
    // Prevent HTML warnings from breaking JSON
    error_reporting(0);
    ini_set('display_errors', 0);

    header('Content-Type: application/json');

    try {
        $data = $_GET['data'] ?? date('Y-m-d');

        // Veículos Ocupados
        $stmtBusyV = $pdo->prepare("SELECT veiculo_id FROM ordens_servico WHERE DATE(data_saida) = ? AND status != 'cancelada'");
        $stmtBusyV->execute([$data]);
        $busyV = $stmtBusyV->fetchAll(PDO::FETCH_COLUMN);

        // Motoristas Ocupados
        $stmtBusyM = $pdo->prepare("SELECT motorista_id FROM ordens_servico WHERE DATE(data_saida) = ? AND status != 'cancelada' AND motorista_id IS NOT NULL");
        $stmtBusyM->execute([$data]);
        $busyM = $stmtBusyM->fetchAll(PDO::FETCH_COLUMN);

        // Todos Veiculos
        $veiculos = $pdo->query("SELECT * FROM veiculos WHERE status = 'ativo' ORDER BY modelo")->fetchAll(PDO::FETCH_ASSOC);

        // Todos Motoristas (Robust Fallback)
        try {
            // Tenta buscar com status
            $motoristas = $pdo->query("SELECT * FROM motoristas WHERE status = 'ativo' ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            try {
                // Tenta buscar sem status
                $motoristas = $pdo->query("SELECT * FROM motoristas ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e2) {
                // Se tabela não existir
                $motoristas = [];
            }
        }

        $res = ['veiculos' => [], 'motoristas' => []];

        foreach ($veiculos as $v) {
            if (!in_array($v['id'], $busyV))
                $res['veiculos'][] = $v;
        }

        foreach ($motoristas as $m) {
            if (!in_array($m['id'], $busyM))
                $res['motoristas'][] = $m;
        }

        echo json_encode($res);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agenda de Viagens - Alicetur</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="style_premium.css" rel="stylesheet"> <!-- Premium Theme -->
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>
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

        .fc-event {
            cursor: pointer;
            border: none;
        }

        .fc-daygrid-event {
            font-size: 0.85em;
            font-weight: 500;
        }

        .fc-toolbar-title {
            font-size: 1.25rem !important;
            font-weight: 700;
            color: #2c3e50;
        }

        .fc-button-primary {
            background-color: #0d6efd !important;
            border-color: #0d6efd !important;
        }

        .fc-day-today {
            background-color: rgba(13, 110, 253, 0.05) !important;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-premium mb-4">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-arrow-left me-2"></i> Alicetur</a>
            <span class="navbar-text fw-bold text-dark">Agenda de Viagens</span>
        </div>
    </nav>

    <div class="container pb-5">
        <!-- Toolbar -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
            <h4 class="fw-bold text-dark mb-0">Calendário de Frota</h4>
            <div class="d-flex gap-2">
                <button class="btn btn-outline-secondary fw-bold" data-bs-toggle="modal" data-bs-target="#modalPrintV2">
                    <i class="fas fa-print me-2"></i> Imprimir Dia
                </button>
                <button class="btn btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#modalDispo">
                    <i class="fas fa-check-circle me-2"></i> Verificar Disponibilidade
                </button>
            </div>
        </div>

        <!-- Calendar -->
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div id='calendar'></div>
            </div>
        </div>
    </div>

    <!-- Modal Detalhes -->
    <div class="modal fade" id="modalEvento" tabindex="-1">
        <!-- ... (modal details content) ... -->
    </div>

    <!-- Modal Imprimir V2 -->
    <div class="modal fade" id="modalPrintV2" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Imprimir Agenda Diária</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label">Selecione a Data:</label>
                    <input type="date" id="datePrintInput" class="form-control" value="<?php echo date('Y-m-d'); ?>"
                        onchange="updatePrintLink()">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <!-- Link Button instead of JS Window.Open -->
                    <a id="btnPrintAction" href="imprimir_agenda.php?data=<?php echo date('Y-m-d'); ?>" target="_blank"
                        class="btn btn-primary" onclick="closePrintModal()">
                        <i class="fas fa-print me-2"></i> Imprimir Agora
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Disponibilidade -->
    <div class="modal fade" id="modalDispo" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Detalhes da Viagem</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p><strong>Cliente:</strong> <span id="evtCliente" class="text-muted"></span></p>
                    <p><strong>Destino:</strong> <span id="evtDestino" class="fw-bold"></span></p>
                    <hr>
                    <p><strong>Veículo:</strong> <span id="evtVeiculo"></span></p>
                    <p><strong>Motorista:</strong> <span id="evtMotorista"></span></p>
                    <p><strong>Data Saída:</strong> <span id="evtData"></span></p>
                    <p><strong>Status:</strong> <span id="evtStatus" class="badge"></span></p>
                </div>
                <div class="modal-footer">
                    <a href="#" id="btnVerOS" class="btn btn-primary">Ver Ordem de Serviço</a>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Disponibilidade -->
    <div class="modal fade" id="modalDispo" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Verificar Disponibilidade</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 align-items-end mb-4">
                        <div class="col-md-8">
                            <label class="form-label">Data para Consulta</label>
                            <input type="date" id="dataConsulta" class="form-control"
                                value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-primary w-100" onclick="checkDispoV2()">
                                <i class="fas fa-search me-2"></i> Consultar
                            </button>
                        </div>
                    </div>

                    <div id="resDispo" style="display:none;">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-success fw-bold mb-3"><i class="fas fa-bus me-2"></i> Veículos Livres
                                </h6>
                                <ul class="list-group list-group-flush" id="listaVeiculos">
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-success fw-bold mb-3"><i class="fas fa-user-tie me-2"></i> Motoristas
                                    Livres</h6>
                                <ul class="list-group list-group-flush" id="listaMotoristas">
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Calendar Init
        document.addEventListener('DOMContentLoaded', function () {
            var calendarEl = document.getElementById('calendar');
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                locale: 'pt-br',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,listWeek'
                },
                buttonText: { today: 'Hoje', month: 'Mês', week: 'Semana', list: 'Lista' },
                eventTimeFormat: { hour: '2-digit', minute: '2-digit', meridiem: false },
                events: 'agenda.php?api=eventos',
                eventClick: function (info) {
                    var props = info.event.extendedProps;
                    document.getElementById('evtCliente').innerText = props.cliente;
                    document.getElementById('evtDestino').innerText = props.destino;
                    document.getElementById('evtVeiculo').innerText = props.veiculo;
                    document.getElementById('evtMotorista').innerText = props.motorista;
                    document.getElementById('evtData').innerText = info.event.start.toLocaleDateString() + ' ' + info.event.start.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

                    var badgeStatus = document.getElementById('evtStatus');
                    badgeStatus.innerText = props.status;
                    badgeStatus.className = 'badge bg-' + (
                        props.status.includes('Concluida') ? 'success' :
                            (props.status.includes('Andamento') ? 'primary' :
                                (props.status.includes('Orcamento') ? 'warning text-dark' : 'secondary'))
                    );

                    document.getElementById('btnVerOS').href = 'ordens_servico.php?search=' + info.event.id;

                    var modal = new bootstrap.Modal(document.getElementById('modalEvento'));
                    modal.show();
                }
            });
            calendar.render();
        });

        // Availability Logic
        function checkDispoV2() {
            const data = document.getElementById('dataConsulta').value;
            const btn = document.querySelector('button[onclick="checkDispoV2()"]');
            const originalText = btn.innerHTML;

            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Buscando...';
            btn.disabled = true;

            fetch('agenda.php?api=disponibilidade&data=' + data)
                .then(response => {
                    if (!response.ok) {
                        return response.text().then(text => { throw new Error(text) });
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.error) {
                        alert('AVISO DO SISTEMA: ' + data.error);
                        return;
                    }

                    const listV = document.getElementById('listaVeiculos');
                    const listM = document.getElementById('listaMotoristas');
                    listV.innerHTML = '';
                    listM.innerHTML = '';

                    if (data.veiculos.length === 0) {
                        listV.innerHTML = '<li class="list-group-item text-danger fw-bold">Todos os veículos ocupados</li>';
                    } else {
                        data.veiculos.forEach(v => {
                            listV.innerHTML += `<li class="list-group-item"><i class="fas fa-check text-success me-2"></i> ${v.modelo} <small class="text-muted ms-2">(${v.placa})</small></li>`;
                        });
                    }

                    if (data.motoristas.length === 0) {
                        listM.innerHTML = '<li class="list-group-item text-danger fw-bold">Todos os motoristas ocupados</li>';
                    } else {
                        data.motoristas.forEach(m => {
                            listM.innerHTML += `<li class="list-group-item"><i class="fas fa-check text-success me-2"></i> ${m.nome}</li>`;
                        });
                    }

                    document.getElementById('resDispo').style.display = 'block';
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                })
                .catch(err => {
                    console.error(err);
                    alert('Erro de Conexão. Por favor, atualize a página (F5) e tente novamente.');
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
        }

        // Print Logic (New Modal Based)
        // Print V2 Logic (Link Updater)
        function updatePrintLink() {
            const dateVal = document.getElementById('datePrintInput').value;
            const btn = document.getElementById('btnPrintAction');
            if (dateVal) {
                btn.href = 'imprimir_agenda.php?data=' + dateVal;
                btn.classList.remove('disabled');
            } else {
                btn.classList.add('disabled');
            }
        }

        function closePrintModal() {
            setTimeout(() => {
                const modalEl = document.getElementById('modalPrintV2');
                const modal = bootstrap.Modal.getInstance(modalEl);
                modal.hide();
            }, 500);
        }
    </script>
</body>

</html>