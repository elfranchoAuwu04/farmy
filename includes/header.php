<?php
/**
 * includes/header.php
 *
 * Uso en cualquier página:
 *   $pageTitle    = 'Mi Página';   // aparece en <title> y encabezado
 *   $pageSubtitle = 'Descripción'; // opcional
 *   require_once __DIR__ . '/../../includes/header.php';
 */

if (!isset($pageTitle)) $pageTitle = 'Farmy';

// PHP_SELF devuelve algo como /pages/usuarios/gest.php
// Contamos las '/' y restamos 1 (la barra inicial no cuenta como nivel)
$depth    = substr_count(str_replace('\\', '/', $_SERVER['PHP_SELF']), '/') - 1;
$basePath = str_repeat('../', max($depth, 0));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — Farmy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $basePath ?>assets/css/dashboard.css">
    <?php if (isset($extraCss)) echo $extraCss; ?>
</head>
<body>

<?php require_once __DIR__ . '/sidebar.php'; ?>

<div class="main-content" id="mainContent">

    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container-fluid">
            <button class="btn toggle-sidebar me-3 d-lg-none" id="toggleSidebarMobile">
                <i class="bi bi-list fs-3"></i>
            </button>
            <button class="btn toggle-sidebar d-none d-lg-block" id="toggleSidebar">
                <i class="bi bi-list"></i>
            </button>
            <a class="ms-auto navbar-brand" href="<?= $basePath ?>pages/dashboard.php">
                <i class="bi bi-capsule-pill"></i>
                <span>Farmy</span>
            </a>
            <div class="ms-auto d-flex align-items-center">
                <div class="dropdown me-3">
                    <a class="dropdown-toggle text-white text-decoration-none"
                       href="#" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle fs-4"></i>
                        <span class="ms-1 d-none d-md-inline" style="font-size:0.9rem">
                            <?= htmlspecialchars(usuarioActual()) ?>
                        </span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <span class="dropdown-item-text text-muted" style="font-size:0.8rem">
                                <?= esAdmin() ? '👑 Administrador' : '👤 Operativo' ?>
                            </span>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="<?= $basePath ?>pages/perfil.php">
                                <i class="bi bi-person-gear me-2"></i>Mi perfil
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= $basePath ?>pages/logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i>Cerrar sesión
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="page-header">
        <h1 class="h3 mb-0"><?= htmlspecialchars($pageTitle) ?></h1>
        <?php if (isset($pageSubtitle)): ?>
            <p class="text-muted mb-0"><?= htmlspecialchars($pageSubtitle) ?></p>
        <?php endif; ?>
    </div>

    <div class="container-fluid px-4"><script>
// Token CSRF disponible globalmente para todas las peticiones fetch
window.CSRF_TOKEN = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;

// Interceptor: agrega el header X-CSRF-Token a todos los fetch POST automáticamente
const _originalFetch = window.fetch;
window.fetch = function(url, options = {}) {
    if (options.method && options.method.toUpperCase() === 'POST') {
        options.headers = options.headers || {};
        if (!(options.headers instanceof Headers)) {
            options.headers['X-CSRF-Token'] = window.CSRF_TOKEN;
        }
    }
    return _originalFetch(url, options);
};
</script>
