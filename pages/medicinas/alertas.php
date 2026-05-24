<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../config/database.php';

$pageTitle    = 'Alertas de Stock';
$pageSubtitle = 'Medicinas agotadas y con stock bajo';
require_once __DIR__ . '/../../includes/header.php';

$pdo     = getDB();
$umbral  = max(1, (int)($_GET['umbral'] ?? 10));

$medicinas = $pdo->prepare("
    SELECT m.id, m.nombre, m.stock, m.stock_minimo,
           m.fecha_vencimiento, m.precio,
           c.nombre AS categoria, p.nombre AS proveedor
    FROM medicinas m
    LEFT JOIN categorias c ON c.id = m.categoria_id
    LEFT JOIN proveedores p ON p.id = m.proveedor_id
    WHERE m.stock = 0 OR m.stock <= m.stock_minimo OR m.stock <= :umbral
    ORDER BY m.stock ASC, m.nombre ASC
");
$medicinas->execute([':umbral' => $umbral]);
$lista = $medicinas->fetchAll();

$agotadas  = array_filter($lista, fn($m) => (int)$m['stock'] === 0);
$stockBajo = array_filter($lista, fn($m) => (int)$m['stock'] > 0 && (int)$m['stock'] <= (int)$m['stock_minimo']);
$umbralBaj = array_filter($lista, fn($m) => (int)$m['stock'] > (int)$m['stock_minimo'] && (int)$m['stock'] <= $umbral);

$hoy = new DateTime();
?>

<style>
/* ── Pantalla ──────────────────────────────────────────────── */
.toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem;margin-bottom:1.4rem;}
.summary-bar{display:flex;gap:1rem;flex-wrap:wrap;margin-bottom:1.4rem;}
.summary-chip{background:#fff;border-radius:12px;padding:.75rem 1.2rem;box-shadow:0 1px 8px rgba(0,0,0,.07);display:flex;align-items:center;gap:.6rem;font-size:.84rem;font-weight:600;color:#475569;flex:1;min-width:140px;}
.summary-chip i{font-size:1.2rem;}
.chip-num{font-size:1.25rem;font-weight:700;color:#0f172a;margin-left:auto;}
.section-title{font-size:.9rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#475569;margin:1.8rem 0 .9rem;display:flex;align-items:center;gap:.5rem;padding-bottom:.5rem;border-bottom:2px solid #f1f5f9;}
.table-card{background:#fff;border-radius:14px;box-shadow:0 2px 14px rgba(0,0,0,.07);overflow:hidden;margin-bottom:.5rem;}
table{width:100%;border-collapse:collapse;min-width:600px;}
thead{background:#f1f5f9;}
thead th{padding:.78rem 1rem;text-align:left;font-size:.74rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.05em;white-space:nowrap;}
tbody tr{border-bottom:1px solid #f1f5f9;transition:background .15s;}
tbody tr:last-child{border-bottom:none;}
tbody tr:hover{background:#f8fafc;}
tbody td{padding:.82rem 1rem;font-size:.88rem;color:#1e293b;vertical-align:middle;}
.badge{display:inline-flex;align-items:center;gap:.3rem;padding:.25rem .75rem;border-radius:20px;font-size:.73rem;font-weight:700;}
.badge-agotada{background:#fee2e2;color:#991b1b;}
.badge-bajo{background:#fef9c3;color:#92400e;}
.badge-umbral{background:#dbeafe;color:#1d4ed8;}
.badge-cat{background:#ede9fe;color:#6d28d9;}
.stock-num{font-size:1.1rem;font-weight:700;}
.stock-agotado{color:#ef4444;}
.stock-bajo{color:#f59e0b;}
.stock-umbral{color:#3b82f6;}
.empty-section{text-align:center;padding:1.6rem 1rem;color:#94a3b8;font-size:.86rem;}
.umbral-form{display:flex;align-items:center;gap:.6rem;background:#fff;padding:.55rem 1rem;border-radius:10px;box-shadow:0 1px 6px rgba(0,0,0,.06);}
.umbral-form label{font-size:.83rem;font-weight:600;color:#475569;white-space:nowrap;}
.umbral-form input{width:72px;padding:.38rem .6rem;border:1.5px solid #e2e8f0;border-radius:7px;font-size:.88rem;outline:none;text-align:center;}
.umbral-form input:focus{border-color:#2563eb;}
.umbral-form button{background:#2563eb;color:#fff;border:none;padding:.38rem .9rem;border-radius:7px;font-size:.83rem;font-weight:600;cursor:pointer;}
.btn-pdf{display:inline-flex;align-items:center;gap:.4rem;background:#dc2626;color:#fff;border:none;padding:.5rem 1.1rem;border-radius:8px;font-size:.87rem;font-weight:600;cursor:pointer;transition:background .2s;}
.btn-pdf:hover{background:#b91c1c;}
.search-wrap{position:relative;}
.search-wrap i{position:absolute;left:.7rem;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.88rem;pointer-events:none;}
.search-wrap input{padding:.48rem .9rem .48rem 2.1rem;border:1.5px solid #e2e8f0;border-radius:8px;font-size:.87rem;outline:none;width:230px;transition:border-color .2s;}
.search-wrap input:focus{border-color:#2563eb;}

/* ══════════════════════════════════════════════════════════
   DOCUMENTO PDF — visible solo al imprimir
══════════════════════════════════════════════════════════ */
.pdf-doc { display: none; }

@media print {
    /* Ocultar todo el chrome de la app */
    .toolbar, .umbral-form, .btn-pdf, .search-wrap,
    .summary-bar, .section-title, .table-card,
    nav, .sidebar, .navbar, .page-header,
    [class*="chat"], [id*="chat"],
    footer, #toast { display: none !important; }

    /* Mostrar solo el documento */
    .pdf-doc { display: block !important; }

    @page { size: letter portrait; margin: 1.8cm 1.8cm 2cm; }
    body   { background: #fff !important; font-family: 'Segoe UI', Arial, sans-serif !important; font-size: 10pt !important; color: #1a1a2e !important; padding: 0 !important; }

    /* Cabecera */
    .pdf-head { display: flex; justify-content: space-between; align-items: flex-start; padding-bottom: 10pt; margin-bottom: 10pt; border-bottom: 3pt solid #1e3a5f; }
    .pdf-brand-icon { background: #1e3a5f; color: #fff; width: 38pt; height: 38pt; border-radius: 8pt; display: inline-flex; align-items: center; justify-content: center; font-size: 18pt; font-weight: 900; vertical-align: middle; margin-right: 8pt; }
    .pdf-brand-name { font-size: 20pt; font-weight: 800; color: #1e3a5f; letter-spacing: -.5pt; vertical-align: middle; }
    .pdf-brand-sub  { font-size: 7.5pt; color: #64748b; display: block; margin-top: 2pt; margin-left: 46pt; }
    .pdf-doc-info   { text-align: right; }
    .pdf-doc-title  { font-size: 13pt; font-weight: 700; color: #1e3a5f; margin: 0; }
    .pdf-doc-meta   { font-size: 8pt; color: #64748b; margin-top: 3pt; }

    /* Banda */
    .pdf-band { background: #1e3a5f !important; color: #fff !important; border-radius: 6pt; padding: 5pt 10pt; margin: 10pt 0; display: flex; justify-content: space-between; align-items: center; font-size: 8.5pt; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .pdf-band strong { font-size: 10pt; }
    .pdf-band-pill { background: rgba(255,255,255,.18); padding: 2pt 7pt; border-radius: 20pt; font-weight: 700; font-size: 7.5pt; }

    /* KPIs */
    .pdf-kpis { display: flex; gap: 8pt; margin-bottom: 12pt; }
    .pdf-kpi  { flex: 1; border: 1pt solid #e2e8f0; border-radius: 7pt; padding: 7pt 10pt; }
    .pdf-kpi-num { font-size: 16pt; font-weight: 800; color: #0f172a; line-height: 1; }
    .pdf-kpi-lbl { font-size: 7pt; color: #94a3b8; font-weight: 700; text-transform: uppercase; letter-spacing: .4pt; margin-top: 2pt; }
    .pdf-kpi-icon{ font-size: 10pt; margin-bottom: 2pt; }

    /* Sección */
    .pdf-section-title { font-size: 8pt; font-weight: 700; text-transform: uppercase; letter-spacing: .5pt; color: #475569; padding: 5pt 0 4pt; border-bottom: 1.5pt solid #e2e8f0; margin: 12pt 0 6pt; display: flex; align-items: center; gap: 5pt; }
    .pdf-section-dot   { width: 8pt; height: 8pt; border-radius: 50%; display: inline-block; }
    .dot-red    { background: #ef4444 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .dot-yellow { background: #f59e0b !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .dot-blue   { background: #3b82f6 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

    /* Tabla */
    .pdf-table { width: 100%; border-collapse: collapse; font-size: 8.5pt; margin-bottom: 10pt; }
    .pdf-table thead tr { background: #1e3a5f !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .pdf-table thead th { color: #fff !important; padding: 5pt 7pt; text-align: left; font-size: 7pt; font-weight: 700; text-transform: uppercase; letter-spacing: .3pt; white-space: nowrap; }
    .pdf-table tbody tr { border-bottom: .5pt solid #f1f5f9; }
    .pdf-table tbody tr:nth-child(even) { background: #f8fafc !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .pdf-table tbody td { padding: 5pt 7pt; color: #1e293b !important; vertical-align: middle; }
    .pdf-table .txt-red    { color: #dc2626 !important; font-weight: 700; }
    .pdf-table .txt-yellow { color: #d97706 !important; font-weight: 700; }
    .pdf-table .txt-blue   { color: #2563eb !important; font-weight: 700; }
    .pdf-table .txt-muted  { color: #94a3b8 !important; }
    .pdf-table tfoot td    { font-weight: 700; border-top: 1pt solid #1e3a5f; padding: 5pt 7pt; font-size: 8pt; }

    /* Pie */
    .pdf-footer { text-align: center; margin-top: 18pt; padding-top: 8pt; border-top: 1pt dashed #cbd5e1; font-size: 7pt; color: #94a3b8; }
    .pdf-footer strong { color: #475569; }

    /* empty */
    .pdf-empty { font-size: 8pt; color: #94a3b8; font-style: italic; padding: 6pt 0; }

    tr { page-break-inside: avoid; }
}
</style>

<!-- ── Resumen pantalla ───────────────────────────────────── -->
<div class="summary-bar">
    <div class="summary-chip chip-agotadas"><i class="bi bi-x-octagon-fill" style="color:#ef4444"></i>Agotadas<span class="chip-num"><?= count($agotadas) ?></span></div>
    <div class="summary-chip chip-bajo"><i class="bi bi-exclamation-triangle-fill" style="color:#f59e0b"></i>Stock bajo<span class="chip-num"><?= count($stockBajo) ?></span></div>
    <div class="summary-chip chip-umbral"><i class="bi bi-info-circle-fill" style="color:#3b82f6"></i>Bajo umbral (≤<?= $umbral ?>)<span class="chip-num"><?= count($umbralBaj) ?></span></div>
</div>

<div class="toolbar">
    <div style="display:flex;gap:.7rem;flex-wrap:wrap;align-items:center;">
        <div class="search-wrap">
            <i class="bi bi-search"></i>
            <input type="text" id="buscar" placeholder="Buscar medicina…">
        </div>
        <form class="umbral-form" method="GET">
            <label><i class="bi bi-sliders"></i> Umbral:</label>
            <input type="number" name="umbral" min="1" max="999" value="<?= $umbral ?>">
            <button type="submit">Aplicar</button>
        </form>
    </div>
    <button class="btn-pdf" onclick="window.print()"><i class="bi bi-filetype-pdf"></i> Exportar PDF</button>
</div>

<!-- Tablas pantalla (sin cambios) -->
<?php
$secciones = [
    ['titulo' => 'Medicinas agotadas (stock = 0)', 'icono' => 'bi-x-octagon-fill text-danger', 'datos' => $agotadas, 'cls' => 'badge-agotada', 'txt' => 'Agotada'],
    ['titulo' => 'Stock por debajo del mínimo', 'icono' => 'bi-exclamation-triangle-fill text-warning', 'datos' => $stockBajo, 'cls' => 'badge-bajo', 'txt' => 'Stock bajo'],
];
if (count($umbralBaj)) $secciones[] = ['titulo' => "Bajo umbral manual (≤{$umbral})", 'icono' => 'bi-info-circle-fill text-primary', 'datos' => $umbralBaj, 'cls' => 'badge-umbral', 'txt' => 'Bajo umbral'];

foreach ($secciones as $sec):
?>
<div class="section-title"><i class="bi <?= $sec['icono'] ?>"></i><?= $sec['titulo'] ?></div>
<div class="table-card">
    <?php if (count($sec['datos'])): ?>
    <div style="overflow-x:auto"><table>
        <thead><tr><th>Medicina</th><th>Categoría</th><th>Proveedor</th><th>Stock</th><th>Mínimo</th><th>Vencimiento</th><th>Estado</th></tr></thead>
        <tbody>
        <?php foreach ($sec['datos'] as $m):
            $clsStock = $m['stock'] == 0 ? 'stock-agotado' : ($sec['cls'] === 'badge-bajo' ? 'stock-bajo' : 'stock-umbral');
            $vStr = '—'; $vCls = '';
            if ($m['fecha_vencimiento']) {
                $v = new DateTime($m['fecha_vencimiento']);
                $vStr = $v->format('d/m/Y');
                $vCls = $v < $hoy ? 'text-danger' : ($v <= (new DateTime('+30 days')) ? 'text-warning' : '');
            }
        ?>
        <tr class="fila-alerta">
            <td><strong><?= htmlspecialchars($m['nombre']) ?></strong></td>
            <td><?= $m['categoria'] ? '<span class="badge badge-cat">'.htmlspecialchars($m['categoria']).'</span>' : '<span style="color:#cbd5e1">—</span>' ?></td>
            <td><?= htmlspecialchars($m['proveedor'] ?? '—') ?></td>
            <td><span class="stock-num <?= $clsStock ?>"><?= (int)$m['stock'] ?></span></td>
            <td><?= (int)$m['stock_minimo'] ?></td>
            <td><span class="<?= $vCls ?>"><?= $vStr ?></span></td>
            <td><span class="badge <?= $sec['cls'] ?>"><?= $sec['txt'] ?></span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php else: ?>
    <div class="empty-section"><i class="bi bi-check-circle text-success"></i><br>Sin registros en esta categoría.</div>
    <?php endif; ?>
</div>
<?php endforeach; ?>

<!-- ══════════════════════════════════════════════════════════
     DOCUMENTO PDF (solo visible al imprimir)
══════════════════════════════════════════════════════════ -->
<div class="pdf-doc">

    <!-- Cabecera institucional -->
    <div class="pdf-head">
        <div>
            <span class="pdf-brand-icon">F</span>
            <span class="pdf-brand-name">Farmy</span>
            <span class="pdf-brand-sub">Farmacia Profesional · NIT: 000.000.000-0 · Tel: (601) 000-0000</span>
        </div>
        <div class="pdf-doc-info">
            <p class="pdf-doc-title">Reporte de Alertas de Stock</p>
            <p class="pdf-doc-meta">Generado: <?= $hoy->format('d/m/Y H:i') ?><br>Umbral configurado: <?= $umbral ?> unidades</p>
        </div>
    </div>

    <!-- Banda resumen -->
    <div class="pdf-band">
        <strong><?= count($lista) ?> producto<?= count($lista) !== 1 ? 's' : '' ?> con alerta de inventario</strong>
        <span class="pdf-band-pill">Corte: <?= $hoy->format('d/m/Y') ?></span>
    </div>

    <!-- KPIs -->
    <div class="pdf-kpis">
        <div class="pdf-kpi">
            <div class="pdf-kpi-icon">🔴</div>
            <div class="pdf-kpi-num"><?= count($agotadas) ?></div>
            <div class="pdf-kpi-lbl">Agotadas (stock = 0)</div>
        </div>
        <div class="pdf-kpi">
            <div class="pdf-kpi-icon">🟡</div>
            <div class="pdf-kpi-num"><?= count($stockBajo) ?></div>
            <div class="pdf-kpi-lbl">Bajo mínimo</div>
        </div>
        <div class="pdf-kpi">
            <div class="pdf-kpi-icon">🔵</div>
            <div class="pdf-kpi-num"><?= count($umbralBaj) ?></div>
            <div class="pdf-kpi-lbl">Bajo umbral (≤<?= $umbral ?>)</div>
        </div>
        <div class="pdf-kpi">
            <div class="pdf-kpi-icon">📦</div>
            <div class="pdf-kpi-num"><?= count($lista) ?></div>
            <div class="pdf-kpi-lbl">Total alertas</div>
        </div>
    </div>

    <!-- ── Agotadas ────────────────────────────────────────── -->
    <?php if (count($agotadas)): ?>
    <div class="pdf-section-title"><span class="pdf-section-dot dot-red"></span>Medicinas agotadas — stock = 0</div>
    <table class="pdf-table">
        <thead><tr><th>#</th><th>Medicina</th><th>Categoría</th><th>Proveedor</th><th>Mínimo</th><th>Vencimiento</th><th>Estado</th></tr></thead>
        <tbody>
        <?php $n=1; foreach ($agotadas as $m):
            $vStr='—'; $vCls='';
            if ($m['fecha_vencimiento']) { $v=new DateTime($m['fecha_vencimiento']); $vStr=$v->format('d/m/Y'); $vCls=$v<$hoy?'txt-red':''; }
        ?>
        <tr>
            <td class="txt-muted"><?= $n++ ?></td>
            <td><strong><?= htmlspecialchars($m['nombre']) ?></strong></td>
            <td><?= htmlspecialchars($m['categoria'] ?? '—') ?></td>
            <td><?= htmlspecialchars($m['proveedor'] ?? '—') ?></td>
            <td><?= (int)$m['stock_minimo'] ?></td>
            <td class="<?= $vCls ?>"><?= $vStr ?></td>
            <td class="txt-red">AGOTADA</td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="pdf-section-title"><span class="pdf-section-dot dot-red"></span>Medicinas agotadas — stock = 0</div>
    <p class="pdf-empty">✓ No hay medicinas agotadas.</p>
    <?php endif; ?>

    <!-- ── Stock bajo ──────────────────────────────────────── -->
    <?php if (count($stockBajo)): ?>
    <div class="pdf-section-title"><span class="pdf-section-dot dot-yellow"></span>Stock por debajo del mínimo</div>
    <table class="pdf-table">
        <thead><tr><th>#</th><th>Medicina</th><th>Categoría</th><th>Proveedor</th><th>Stock actual</th><th>Mínimo</th><th>Déficit</th><th>Vencimiento</th></tr></thead>
        <tbody>
        <?php $n=1; foreach ($stockBajo as $m):
            $deficit = max(0,(int)$m['stock_minimo']-(int)$m['stock']);
            $vStr='—'; $vCls='';
            if ($m['fecha_vencimiento']) { $v=new DateTime($m['fecha_vencimiento']); $vStr=$v->format('d/m/Y'); $vCls=$v<$hoy?'txt-red':''; }
        ?>
        <tr>
            <td class="txt-muted"><?= $n++ ?></td>
            <td><strong><?= htmlspecialchars($m['nombre']) ?></strong></td>
            <td><?= htmlspecialchars($m['categoria'] ?? '—') ?></td>
            <td><?= htmlspecialchars($m['proveedor'] ?? '—') ?></td>
            <td class="txt-yellow"><?= (int)$m['stock'] ?></td>
            <td><?= (int)$m['stock_minimo'] ?></td>
            <td class="txt-yellow">−<?= $deficit ?> u</td>
            <td class="<?= $vCls ?>"><?= $vStr ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="pdf-section-title"><span class="pdf-section-dot dot-yellow"></span>Stock por debajo del mínimo</div>
    <p class="pdf-empty">✓ Todas las medicinas superan su stock mínimo.</p>
    <?php endif; ?>

    <!-- ── Bajo umbral ─────────────────────────────────────── -->
    <?php if (count($umbralBaj)): ?>
    <div class="pdf-section-title"><span class="pdf-section-dot dot-blue"></span>Bajo umbral manual (stock_mínimo &lt; stock ≤ <?= $umbral ?>)</div>
    <table class="pdf-table">
        <thead><tr><th>#</th><th>Medicina</th><th>Categoría</th><th>Proveedor</th><th>Stock actual</th><th>Mínimo</th><th>Vencimiento</th></tr></thead>
        <tbody>
        <?php $n=1; foreach ($umbralBaj as $m):
            $vStr='—'; $vCls='';
            if ($m['fecha_vencimiento']) { $v=new DateTime($m['fecha_vencimiento']); $vStr=$v->format('d/m/Y'); $vCls=$v<$hoy?'txt-red':''; }
        ?>
        <tr>
            <td class="txt-muted"><?= $n++ ?></td>
            <td><strong><?= htmlspecialchars($m['nombre']) ?></strong></td>
            <td><?= htmlspecialchars($m['categoria'] ?? '—') ?></td>
            <td><?= htmlspecialchars($m['proveedor'] ?? '—') ?></td>
            <td class="txt-blue"><?= (int)$m['stock'] ?></td>
            <td><?= (int)$m['stock_minimo'] ?></td>
            <td class="<?= $vCls ?>"><?= $vStr ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <!-- Pie -->
    <div class="pdf-footer">
        <strong>Farmy — Farmacia Profesional</strong> · Documento generado el <?= $hoy->format('d/m/Y') ?> a las <?= $hoy->format('H:i') ?> hrs.<br>
        Este reporte es de uso interno. No requiere firma para su validez informativa.
    </div>
</div>

<script>
document.getElementById('buscar').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('.fila-alerta').forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
