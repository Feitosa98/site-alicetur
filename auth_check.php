<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

// Helper para verificar permissão (Opcional por enquanto, mas bom ter)
function valida_nivel($niveis_permitidos)
{
    $nivel_atual = $_SESSION['usuario_nivel'] ?? 'colaborador';
    // Se o usuário for admin, passa sempre (opcional)
    if ($nivel_atual === 'admin')
        return;

    if (!in_array($nivel_atual, $niveis_permitidos)) {
        echo "<div class='alert alert-danger m-4'>Acesso Negado.</div>";
        exit;
    }
}
?>