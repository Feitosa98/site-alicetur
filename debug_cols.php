<?php
require_once 'config/db_alice.php';
$cols = $pdo->query("DESCRIBE motoristas")->fetchAll(PDO::FETCH_ASSOC);
foreach ($cols as $c) {
    echo $c['Field'] . "\n";
}
?>