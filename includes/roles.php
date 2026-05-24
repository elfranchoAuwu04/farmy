<?php
function esAdmin(): bool {
    return isset($_SESSION['rol']) && $_SESSION['rol'] === ROL_ADMIN;
}

function requiereAdmin(): void {
    if (!esAdmin()) {
        header('Location: ' . str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) . 'pages/403.php');
        exit;
    }
}

// Retorna el nombre del usuario actual
function usuarioActual(): string {
    return $_SESSION['nombre'] ?? 'Usuario';
}

function rolActual(): string {
    return $_SESSION['rol'] ?? ROL_OPERATIVO;
}