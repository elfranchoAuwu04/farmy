<?php
date_default_timezone_set('America/Bogota');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/roles.php';
require_once __DIR__ . '/../config/database.php';

$pdo     = getDB();
$esAdmin = esAdmin();

$totalMedicinas = $pdo->query("SELECT COUNT(*) FROM medicinas")->fetchColumn();
$stockBajo      = $pdo->query("SELECT COUNT(*) FROM medicinas WHERE stock <= stock_minimo")->fetchColumn();
$vencidas       = $pdo->query("SELECT COUNT(*) FROM medicinas WHERE fecha_vencimiento < CURRENT_DATE")->fetchColumn();
$proximasVencer = $pdo->query("SELECT COUNT(*) FROM medicinas WHERE fecha_vencimiento BETWEEN CURRENT_DATE AND CURRENT_DATE + INTERVAL '30 days'")->fetchColumn();

if ($esAdmin) {
    $totalFacturas    = $pdo->query("SELECT COUNT(*) FROM facturas WHERE DATE_TRUNC('month', creado_en) = DATE_TRUNC('month', NOW())")->fetchColumn();
    $ventasMes        = $pdo->query("SELECT COALESCE(SUM(total),0) FROM facturas WHERE DATE_TRUNC('month', creado_en) = DATE_TRUNC('month', NOW())")->fetchColumn();
    $totalProveedores = $pdo->query("SELECT COUNT(*) FROM proveedores")->fetchColumn();
    $totalUsuarios    = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE activo = TRUE")->fetchColumn();
}

$alertas = $pdo->query("
    SELECT nombre, stock, stock_minimo, fecha_vencimiento
    FROM medicinas
    WHERE stock <= stock_minimo
       OR (fecha_vencimiento IS NOT NULL AND fecha_vencimiento <= CURRENT_DATE + INTERVAL '30 days')
    ORDER BY fecha_vencimiento ASC NULLS LAST
    LIMIT 8
")->fetchAll();

$pageTitle    = $esAdmin ? 'Panel de Administración' : 'Panel Operativo';
$pageSubtitle = 'Bienvenido, ' . htmlspecialchars(usuarioActual()) . ' — ' . date('d/m/Y');

require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($esAdmin): ?>
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="stat-icon bg-primary text-white"><i class="bi bi-capsule"></i></div>
            <h3 class="stat-number text-primary"><?= number_format($totalMedicinas) ?></h3>
            <p class="mb-0 text-muted">Medicinas en inventario</p>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="stat-icon bg-success text-white"><i class="bi bi-receipt"></i></div>
            <h3 class="stat-number text-success"><?= number_format($totalFacturas) ?></h3>
            <p class="mb-0 text-muted">Facturas este mes</p>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="stat-icon bg-info text-white"><i class="bi bi-truck"></i></div>
            <h3 class="stat-number text-info"><?= number_format($totalProveedores) ?></h3>
            <p class="mb-0 text-muted">Proveedores activos</p>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="stat-icon bg-warning text-white"><i class="bi bi-currency-dollar"></i></div>
            <h3 class="stat-number text-warning">$<?= number_format($ventasMes, 0, ',', '.') ?></h3>
            <p class="mb-0 text-muted">Ventas del mes</p>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="stat-card text-center">
            <div class="stat-icon bg-danger text-white mx-auto"><i class="bi bi-exclamation-triangle"></i></div>
            <h3 class="stat-number text-danger"><?= $vencidas ?></h3>
            <p class="mb-0 text-muted">Medicinas vencidas</p>
            <a href="reportes/vencidos.php" class="btn btn-sm btn-outline-danger mt-2">Ver reporte</a>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card text-center">
            <div class="stat-icon bg-warning text-white mx-auto"><i class="bi bi-clock-history"></i></div>
            <h3 class="stat-number text-warning"><?= $proximasVencer ?></h3>
            <p class="mb-0 text-muted">Próximas a vencer (30 días)</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card text-center">
            <div class="stat-icon bg-secondary text-white mx-auto"><i class="bi bi-people-fill"></i></div>
            <h3 class="stat-number text-secondary"><?= $totalUsuarios ?></h3>
            <p class="mb-0 text-muted">Usuarios activos</p>
            <a href="usuarios/gest.php" class="btn btn-sm btn-outline-secondary mt-2">Gestionar</a>
        </div>
    </div>
</div>

<?php else: ?>
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="stat-card text-center">
            <div class="stat-icon bg-primary text-white mx-auto"><i class="bi bi-capsule"></i></div>
            <h3 class="stat-number text-primary"><?= number_format($totalMedicinas) ?></h3>
            <p class="mb-0 text-muted">Medicinas disponibles</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card text-center">
            <div class="stat-icon bg-warning text-white mx-auto"><i class="bi bi-box-seam"></i></div>
            <h3 class="stat-number text-warning"><?= $stockBajo ?></h3>
            <p class="mb-0 text-muted">Con stock bajo</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card text-center">
            <div class="stat-icon bg-danger text-white mx-auto"><i class="bi bi-exclamation-triangle"></i></div>
            <h3 class="stat-number text-danger"><?= $vencidas ?></h3>
            <p class="mb-0 text-muted">Medicinas vencidas</p>
        </div>
    </div>
</div>

<?php if (count($alertas) > 0): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="stat-card">
            <h5 class="mb-3"><i class="bi bi-bell-fill text-warning me-2"></i>Alertas de inventario</h5>
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Medicina</th><th>Stock actual</th>
                            <th>Stock mínimo</th><th>Vence</th><th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($alertas as $a): ?>
                        <tr>
                            <td><?= htmlspecialchars($a['nombre']) ?></td>
                            <td><?= $a['stock'] ?></td>
                            <td><?= $a['stock_minimo'] ?></td>
                            <td><?= $a['fecha_vencimiento'] ? date('d/m/Y', strtotime($a['fecha_vencimiento'])) : '—' ?></td>
                            <td>
                                <?php if ($a['fecha_vencimiento'] && $a['fecha_vencimiento'] < date('Y-m-d')): ?>
                                    <span class="badge bg-danger">Vencida</span>
                                <?php elseif ($a['stock'] <= $a['stock_minimo']): ?>
                                    <span class="badge bg-warning text-dark">Stock bajo</span>
                                <?php else: ?>
                                    <span class="badge bg-info">Por vencer pronto</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-md-6">
        <div class="stat-card text-center">
            <i class="bi bi-search fs-2 text-primary mb-2 d-block"></i>
            <h6>Buscar medicina</h6>
            <a href="medicinas/gest.php" class="btn btn-primary btn-sm mt-1">Ir al inventario</a>
        </div>
    </div>
    <div class="col-md-6">
        <div class="stat-card text-center">
            <i class="bi bi-receipt fs-2 text-success mb-2 d-block"></i>
            <h6>Registrar venta</h6>
            <a href="facturas/agg.php" class="btn btn-success btn-sm mt-1">Nueva factura</a>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>