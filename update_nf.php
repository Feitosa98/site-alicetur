<?php
require_once 'auth_check.php';
require_once 'config/db_alice.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['os_id'])) {
    $os_id = $_POST['os_id'];
    $nf = $_POST['numero_nf'];

    $sql = "UPDATE ordens_servico SET numero_nf = ?, data_nf = CURRENT_DATE WHERE id = ?";
    $pdo->prepare($sql)->execute([$nf, $os_id]);

    // Redireciona de volta
    header("Location: " . $_SERVER['HTTP_REFERER']);
    exit;
}
?>