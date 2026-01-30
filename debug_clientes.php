<?php
require_once 'config/db_alice.php';
try {
    $cols = $pdo->query("DESCRIBE clientes")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $c) {
        echo $c['Field'] . "\n";
    }
} catch (Exception $e) {
    echo $e->getMessage();
}
?>