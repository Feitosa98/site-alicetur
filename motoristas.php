<?php
require_once 'auth_check.php';
require_once 'config/db_alice.php';

// Processar Formulário (Create / Update)
$mensagem = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        if ($_POST['action'] == 'create') {
            $sql = "INSERT INTO motoristas (nome, telefone, cnh) VALUES (?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $_POST['nome'],
                $_POST['telefone'],
                $_POST['cnh']
            ]);
            $mensagem = '<div class="alert alert-success alert-dismissible fade show">Motorista cadastrado! <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';

        } elseif ($_POST['action'] == 'update') {
            $sql = "UPDATE motoristas SET nome=?, telefone=?, cnh=?, status=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $_POST['nome'],
                $_POST['telefone'],
                $_POST['cnh'],
                $_POST['status'],
                $_POST['id']
            ]);
            $mensagem = '<div class="alert alert-success alert-dismissible fade show">Motorista atualizado! <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        }
    } catch (PDOException $e) {
        $mensagem = '<div class="alert alert-danger alert-dismissible fade show">Erro: ' . $e->getMessage() . ' <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

// Buscar Lista
$motoristas = $pdo->query("SELECT * FROM motoristas ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Motoristas - Alicetur</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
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

        .card-premium {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .status-badge {
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 700;
            border-radius: 0.25rem;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-premium mb-4">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-arrow-left me-2"></i> Alicetur</a>
            <span class="navbar-text fw-bold">Gestão de Motoristas</span>
        </div>
    </nav>

    <div class="container">

        <?php echo $mensagem; ?>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="h4 mb-0 fw-bold text-dark">Equipe de Motoristas</h2>
            <button class="btn btn-primary" onclick="openCreateModal()">
                <i class="fas fa-plus me-2"></i> Novo Motorista
            </button>
        </div>

        <div class="card card-premium">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Nome</th>
                                <th>Telefone</th>
                                <th>CNH</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($motoristas as $m): ?>
                                <tr>
                                    <td class="ps-4 fw-bold text-dark">
                                        <?php echo htmlspecialchars($m['nome']); ?>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($m['telefone']); ?>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($m['cnh']); ?>
                                    </td>
                                    <td>
                                        <span
                                            class="badge bg-<?php echo $m['status'] == 'ativo' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst($m['status']); ?>
                                        </span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <button class="btn btn-sm btn-light border"
                                            onclick='openEditModal(<?php echo json_encode($m); ?>)'>
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <!-- Modal Motorista -->
    <div class="modal fade" id="modalMotorista" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="formMotorista">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="id" id="motoristaId" value="">

                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="modalTitle">Novo Motorista</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nome Completo</label>
                            <input type="text" class="form-control" name="nome" id="nome" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Telefone / WhatsApp</label>
                            <input type="text" class="form-control" name="telefone" id="telefone">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">CNH</label>
                            <input type="text" class="form-control" name="cnh" id="cnh">
                        </div>

                        <!-- Status only on Edit -->
                        <div class="mb-3 d-none" id="divStatus">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="status">
                                <option value="ativo">Ativo</option>
                                <option value="inativo">Inativo</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary" id="btnSave">Salvar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const modalMotorista = new bootstrap.Modal(document.getElementById('modalMotorista'));

        function openCreateModal() {
            document.getElementById('formMotorista').reset();
            document.getElementById('formAction').value = 'create';
            document.getElementById('motoristaId').value = '';
            document.getElementById('modalTitle').innerText = 'Novo Motorista';
            document.getElementById('btnSave').innerText = 'Salvar';
            document.getElementById('divStatus').classList.add('d-none');
            modalMotorista.show();
        }

        function openEditModal(data) {
            document.getElementById('formMotorista').reset();
            document.getElementById('formAction').value = 'update';
            document.getElementById('motoristaId').value = data.id;
            document.getElementById('modalTitle').innerText = 'Editar Motorista';
            document.getElementById('btnSave').innerText = 'Atualizar';

            document.getElementById('nome').value = data.nome;
            document.getElementById('telefone').value = data.telefone;
            document.getElementById('cnh').value = data.cnh;

            document.getElementById('divStatus').classList.remove('d-none');
            document.getElementById('status').value = data.status;

            modalMotorista.show();
        }
    </script>
</body>

</html>