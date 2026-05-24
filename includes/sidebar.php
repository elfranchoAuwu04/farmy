<?php
/**
 * includes/sidebar.php
 * Se incluye automáticamente desde header.php — no incluir directamente.
 * $basePath viene ya calculado por header.php.
 */

$rolActivo = $_SESSION['rol'] ?? 'operativo';
$esAdmin   = $rolActivo === 'admin';

if (!isset($basePath)) {
    $depth    = substr_count(str_replace('\\', '/', $_SERVER['PHP_SELF']), '/') - 1;
    $basePath = str_repeat('../', max($depth, 0));
}

$p = $basePath . 'pages/';

// ── LÓGICA PARA EL CONTADOR DE ALERTAS DE STOCK ──
$totalAlertas = 0;
if (!$esAdmin) {
    try {
        // Importamos la configuración de la base de datos (config está en la raíz)
        require_once __DIR__ . '/../config/database.php';
        $pdo = getDB();
        
        // Contamos cuántas medicinas tienen un stock menor o igual al stock mínimo configurado
        $stmtAlertas = $pdo->query("SELECT COUNT(*) FROM medicinas WHERE stock <= stock_minimo");
        $totalAlertas = (int)$stmtAlertas->fetchColumn();
    } catch (Exception $e) {
        error_log("Error al obtener alertas en sidebar: " . $e->getMessage());
    }
}
?>

<style>
.punto-alerta-stock {
    display: inline-block;
    width: 8px;
    height: 8px;
    background-color: #ef4444; /* Rojo moderno vibrante */
    border-radius: 50%;
    margin-left: 8px;
    vertical-align: middle;
    position: relative;
    top: -1px;
    box-shadow: 0 0 0 0 rgba(239, 64, 64, 0.5);
    animation: pulso-alerta 2.5s infinite ease-in-out;
}

@keyframes pulso-alerta {
    0% {
        box-shadow: 0 0 0 0 rgba(239, 64, 64, 0.6);
    }
    70% {
        box-shadow: 0 0 0 6px rgba(239, 64, 64, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(239, 64, 64, 0);
    }
}

/* Ajuste opcional por si necesitas alinear el contenido del menú */
.nav-item-alerta {
    display: flex;
    align-items: center;
}
</style>

<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h4><i class="bi bi-capsule-pill"></i> Farmy</h4>
        <?php if ($esAdmin): ?>
            <small style="color:#ffd700;font-size:0.7rem;">Administrador</small>
        <?php else: ?>
            <small style="color:#a0cfff;font-size:0.7rem;">Usuario Operativo</small>
        <?php endif; ?>
    </div>

    <ul class="sidebar-menu" id="sidebarMenu">

        <li class="nav-item">
            <a href="<?= $p ?>dashboard.php" class="nav-link">
                <i class="bi bi-house-door"></i><span>Inicio</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="#" class="nav-link" data-toggle="submenu" data-target="#submenu-medicinas">
                <i class="bi bi-capsule"></i><span>Medicinas</span>
                <i class="bi bi-chevron-down ms-auto small"></i>
            </a>
            <ul class="submenu" id="submenu-medicinas">
                <li><a href="<?= $p ?>medicinas/gest.php" class="nav-link">Gestionar medicinas</a></li>
                <?php if ($esAdmin): ?>
                    <li><a href="<?= $p ?>medicinas/agg.php" class="nav-link">Agregar medicina</a></li>
                <?php endif; ?>
            </ul>
        </li>

                <?php if ($esAdmin): ?>
        <li class="nav-item">
            <a href="<?= $p ?>inventario/entradas.php" class="nav-link">
                <i class="bi bi-box-arrow-in-down"></i><span>Entradas de inventario</span>
            </a>
        </li>
        <?php endif; ?>

        <li class="nav-item">
            <a href="#" class="nav-link" data-toggle="submenu" data-target="#submenu-facturas">
                <i class="bi bi-receipt"></i><span>Facturas</span>
                <i class="bi bi-chevron-down ms-auto small"></i>
            </a>
            <ul class="submenu" id="submenu-facturas">
                <li><a href="<?= $p ?>facturas/gest.php" class="nav-link">Ver facturas</a></li>
                <li><a href="<?= $p ?>facturas/agg.php" class="nav-link">Nueva factura</a></li>
            </ul>
        </li>

        <?php if (!$esAdmin): ?>
        <li class="nav-item">
            <a href="<?= $p ?>medicinas/alertas.php" class="nav-link nav-item-alerta">
                <i class="bi bi-exclamation-triangle text-warning"></i>
                <span>Alertas de stock</span>
                <?php if ($totalAlertas > 0): ?>
                    <span class="punto-alerta-stock" title="Hay <?= $totalAlertas ?> productos con stock bajo o agotado"></span>
                <?php endif; ?>
            </a>
        </li>
        <?php endif; ?>

        <?php if ($esAdmin): ?>

        <li class="nav-item">
            <a href="#" class="nav-link" data-toggle="submenu" data-target="#submenu-categorias">
                <i class="bi bi-tags"></i><span>Categorías</span>
                <i class="bi bi-chevron-down ms-auto small"></i>
            </a>
            <ul class="submenu" id="submenu-categorias">
                <li><a href="<?= $p ?>categorias/gest.php" class="nav-link">Gestionar categorías</a></li>
                <li><a href="<?= $p ?>categorias/agg.php" class="nav-link">Agregar categoría</a></li>
            </ul>
        </li>

        <li class="nav-item">
            <a href="#" class="nav-link" data-toggle="submenu" data-target="#submenu-proveedores">
                <i class="bi bi-truck"></i><span>Proveedores</span>
                <i class="bi bi-chevron-down ms-auto small"></i>
            </a>
            <ul class="submenu" id="submenu-proveedores">
                <li><a href="<?= $p ?>proveedores/gest.php" class="nav-link">Gestionar proveedores</a></li>
                <li><a href="<?= $p ?>proveedores/agg.php" class="nav-link">Agregar proveedor</a></li>
            </ul>
        </li>

        <li class="nav-item">
            <a href="#" class="nav-link" data-toggle="submenu" data-target="#submenu-reportes">
                <i class="bi bi-bar-chart"></i><span>Reportes</span>
                <i class="bi bi-chevron-down ms-auto small"></i>
            </a>
            <ul class="submenu" id="submenu-reportes">
                <li><a href="<?= $p ?>reportes/ventas.php" class="nav-link">Reporte de ventas</a></li>
                <li><a href="<?= $p ?>reportes/vencidos.php" class="nav-link">Productos vencidos</a></li>
            </ul>
        </li>

        <li class="nav-item">
            <a href="#" class="nav-link" data-toggle="submenu" data-target="#submenu-usuarios">
                <i class="bi bi-people"></i><span>Usuarios</span>
                <i class="bi bi-chevron-down ms-auto small"></i>
            </a>
            <ul class="submenu" id="submenu-usuarios">
                <li><a href="<?= $p ?>usuarios/gest.php" class="nav-link">Gestionar usuarios</a></li>
                <li><a href="<?= $p ?>usuarios/agg.php" class="nav-link">Agregar usuario</a></li>
            </ul>
        </li>

        <?php endif; ?>


    </ul>
</div>
<div class="sidebar-overlay" id="sidebarOverlay"></div>