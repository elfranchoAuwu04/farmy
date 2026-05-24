<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/roles.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acceso denegado — Farmy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height:100vh;background:#f8f9fa">
    <div class="text-center">
        <h1 class="display-1 text-danger">403</h1>
        <h4>No tienes permiso para acceder a esta sección</h4>
        <p class="text-muted">Esta área está reservada para administradores.</p>
        <a href="dashboard.php" class="btn btn-primary">Volver al inicio</a>
    </div>
</body>
</html>