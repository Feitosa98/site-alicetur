<?php
$pageName = basename($_SERVER['PHP_SELF'], '.php');
$title = ucfirst(str_replace('_', ' ', $pageName));
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title; ?> - Alicetur</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>

<body class="bg-light">
    <div class="container py-5 text-center">
        <h1 class="display-4"><?php echo $title; ?></h1>
        <p class="lead">Esta é uma página de demonstração para a Alicetur.</p>
        <hr class="my-4">
        <p>Funcionalidade em desenvolvimento.</p>
        <a class="btn btn-primary btn-lg" href="dashboard.php" role="button">Voltar ao Painel</a>
    </div>
</body>

</html>