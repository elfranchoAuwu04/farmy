<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../config/database.php';
requiereAdmin();

$pageTitle    = 'Reporte de Ventas';
$pageSubtitle = 'Facturación por período';
require_once __DIR__ . '/../../includes/header.php';

$pdo   = getDB();
$desde = $_GET['desde'] ?? date('Y-m-01');
$hasta = $_GET['hasta'] ?? date('Y-m-d');
$desde = preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde) ? $desde : date('Y-m-01');
$hasta = preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta) ? $hasta : date('Y-m-d');
if ($desde > $hasta) [$desde, $hasta] = [$hasta, $desde];

function fmt($v){ return '$'.number_format((float)$v,0,',','.'); }

$resumen = $pdo->prepare("
    SELECT COUNT(*) AS total_facturas,
           COALESCE(SUM(total),0) AS ingresos_totales,
           COALESCE(AVG(total),0) AS ticket_promedio,
           COALESCE(MAX(total),0) AS venta_maxima
    FROM facturas
    WHERE DATE(creado_en) BETWEEN :desde AND :hasta
");
$resumen->execute([':desde'=>$desde,':hasta'=>$hasta]);
$stats = $resumen->fetch();

$facturas = $pdo->prepare("
    SELECT f.id, f.cliente, f.total, f.creado_en,
           u.nombre AS cajero,
           (SELECT COUNT(*) FROM factura_detalle fd WHERE fd.factura_id=f.id) AS items
    FROM facturas f LEFT JOIN usuarios u ON u.id=f.usuario_id
    WHERE DATE(f.creado_en) BETWEEN :desde AND :hasta
    ORDER BY f.creado_en DESC
");
$facturas->execute([':desde'=>$desde,':hasta'=>$hasta]);
$listaFacturas = $facturas->fetchAll();

$topMed = $pdo->prepare("
    SELECT m.nombre, SUM(fd.cantidad) AS unidades,
           SUM(fd.subtotal) AS subtotal, c.nombre AS categoria
    FROM factura_detalle fd
    JOIN facturas f ON f.id=fd.factura_id
    JOIN medicinas m ON m.id=fd.medicina_id
    LEFT JOIN categorias c ON c.id=m.categoria_id
    WHERE DATE(f.creado_en) BETWEEN :desde AND :hasta
    GROUP BY m.id, m.nombre, c.nombre
    ORDER BY unidades DESC LIMIT 10
");
$topMed->execute([':desde'=>$desde,':hasta'=>$hasta]);
$topMedicinas = $topMed->fetchAll();

$porDia = $pdo->prepare("
    SELECT DATE(creado_en) AS dia, COUNT(*) AS facturas,
           COALESCE(SUM(total),0) AS total
    FROM facturas
    WHERE DATE(creado_en) BETWEEN :desde AND :hasta
    GROUP BY DATE(creado_en) ORDER BY dia ASC
");
$porDia->execute([':desde'=>$desde,':hasta'=>$hasta]);
$ventasDia = $porDia->fetchAll();

$hoy = new DateTime();
$desdeObj = new DateTime($desde);
$hastaObj = new DateTime($hasta);
?>

<style>
/* ── Pantalla ─────────────────────────────────────────────── */
.filter-card{background:#fff;border-radius:14px;box-shadow:0 2px 12px rgba(0,0,0,.07);padding:1.2rem 1.5rem;margin-bottom:1.4rem;display:flex;align-items:flex-end;gap:1rem;flex-wrap:wrap;}
.filter-group{display:flex;flex-direction:column;gap:.3rem;}
.filter-group label{font-size:.78rem;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.04em;}
.filter-group input{padding:.5rem .8rem;border:1.5px solid #e2e8f0;border-radius:8px;font-size:.88rem;outline:none;transition:border-color .2s;}
.filter-group input:focus{border-color:#2563eb;}
.btn-filtrar{background:#2563eb;color:#fff;border:none;padding:.52rem 1.3rem;border-radius:8px;font-size:.88rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem;}
.btn-pdf{background:#dc2626;color:#fff;border:none;padding:.52rem 1.1rem;border-radius:8px;font-size:.88rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem;}
.summary-bar{display:flex;gap:1rem;flex-wrap:wrap;margin-bottom:1.4rem;}
.stat-card-sm{background:#fff;border-radius:12px;box-shadow:0 1px 8px rgba(0,0,0,.07);padding:1rem 1.3rem;flex:1;min-width:150px;display:flex;flex-direction:column;gap:.2rem;}
.stat-card-sm .num{font-size:1.55rem;font-weight:700;color:#0f172a;line-height:1.1;}
.stat-card-sm .lbl{font-size:.77rem;color:#94a3b8;font-weight:600;text-transform:uppercase;}
.section-title{font-size:.88rem;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.05em;margin:1.8rem 0 .85rem;display:flex;align-items:center;gap:.5rem;border-bottom:2px solid #f1f5f9;padding-bottom:.5rem;}
.table-card{background:#fff;border-radius:14px;box-shadow:0 2px 14px rgba(0,0,0,.07);overflow:hidden;margin-bottom:1.5rem;}
table{width:100%;border-collapse:collapse;}
thead{background:#f1f5f9;}
thead th{padding:.78rem 1rem;text-align:left;font-size:.73rem;font-weight:700;color:#64748b;text-transform:uppercase;}
tbody tr{border-bottom:1px solid #f1f5f9;}
tbody td{padding:.82rem 1rem;font-size:.88rem;color:#1e293b;}
.badge-cat{background:#ede9fe;color:#6d28d9;padding:.2rem .65rem;border-radius:20px;font-size:.72rem;font-weight:700;}
.total-row td{font-weight:700;background:#f8fafc;}
.bar-bg{background:#f1f5f9;border-radius:4px;height:7px;overflow:hidden;min-width:80px;}
.bar-fill{height:100%;border-radius:4px;}

/* ── PDF ───────────────────────────────────────────────────── */
.pdf-doc { display: none; }

@media print {
    .filter-card, .summary-bar, .section-title, .table-card,
    nav, .sidebar, .navbar, .page-header, .btn-pdf, .btn-filtrar,
    [class*="chat"], [id*="chat"], footer, #toast { display: none !important; }
    .pdf-doc { display: block !important; }

    @page { size: letter portrait; margin: 1.8cm 1.8cm 2cm; }
    body { background: #fff !important; font-family: 'Segoe UI', Arial, sans-serif !important; font-size: 10pt !important; color: #1a1a2e !important; padding: 0 !important; }

    .pdf-head { display: flex; justify-content: space-between; align-items: flex-start; padding-bottom: 10pt; margin-bottom: 10pt; border-bottom: 3pt solid #1e3a5f; }
    .pdf-brand-icon { background: #1e3a5f; color: #fff; width: 38pt; height: 38pt; border-radius: 8pt; display: inline-flex; align-items: center; justify-content: center; font-size: 18pt; font-weight: 900; vertical-align: middle; margin-right: 8pt; }
    .pdf-brand-name { font-size: 20pt; font-weight: 800; color: #1e3a5f; letter-spacing: -.5pt; vertical-align: middle; }
    .pdf-brand-sub  { font-size: 7.5pt; color: #64748b; display: block; margin-top: 2pt; margin-left: 46pt; }
    .pdf-doc-info   { text-align: right; }
    .pdf-doc-title  { font-size: 13pt; font-weight: 700; color: #1e3a5f; margin: 0; }
    .pdf-doc-meta   { font-size: 8pt; color: #64748b; margin-top: 3pt; }

    .pdf-band { background: #1e3a5f !important; color: #fff !important; border-radius: 6pt; padding: 6pt 10pt; margin: 10pt 0; display: flex; justify-content: space-between; align-items: center; font-size: 8.5pt; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .pdf-band strong { font-size: 10pt; }
    .pdf-band-pill { background: rgba(255,255,255,.18); padding: 2pt 7pt; border-radius: 20pt; font-weight: 700; font-size: 7.5pt; }

    .pdf-kpis { display: flex; gap: 8pt; margin-bottom: 12pt; }
    .pdf-kpi  { flex: 1; border: 1pt solid #e2e8f0; border-radius: 6pt; padding: 7pt 9pt; }
    .pdf-kpi-num { font-size: 13pt; font-weight: 800; color: #0f172a; line-height: 1.1; }
    .pdf-kpi-lbl { font-size: 6.5pt; color: #94a3b8; font-weight: 700; text-transform: uppercase; letter-spacing: .4pt; margin-top: 2pt; }

    .pdf-section-title { font-size: 8pt; font-weight: 700; text-transform: uppercase; letter-spacing: .5pt; color: #1e3a5f; padding: 5pt 0 4pt; border-bottom: 1.5pt solid #1e3a5f; margin: 14pt 0 6pt; }

    .pdf-table { width: 100%; border-collapse: collapse; font-size: 8.5pt; margin-bottom: 10pt; }
    .pdf-table thead tr { background: #1e3a5f !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .pdf-table thead th { color: #fff !important; padding: 5pt 7pt; text-align: left; font-size: 7pt; font-weight: 700; text-transform: uppercase; letter-spacing: .3pt; white-space: nowrap; }
    .pdf-table thead th.right { text-align: right; }
    .pdf-table tbody tr { border-bottom: .5pt solid #f1f5f9; }
    .pdf-table tbody tr:nth-child(even) { background: #f8fafc !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .pdf-table tbody td { padding: 5pt 7pt; color: #1e293b !important; vertical-align: middle; }
    .pdf-table tbody td.right { text-align: right; }
    .pdf-table tbody td.muted { color: #94a3b8 !important; }
    .pdf-table tfoot td { font-weight: 700; border-top: 1.5pt solid #1e3a5f; padding: 5pt 7pt; background: #f1f5f9 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .pdf-table tfoot td.right { text-align: right; }

    /* Barra de proporción en top medicinas */
    .pdf-bar-bg { background: #e2e8f0 !important; border-radius: 3pt; height: 5pt; overflow: hidden; min-width: 50pt; display: inline-block; vertical-align: middle; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .pdf-bar-fill { height: 5pt; border-radius: 3pt; background: #2563eb !important; display: inline-block; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

    .pdf-footer { text-align: center; margin-top: 18pt; padding-top: 8pt; border-top: 1pt dashed #cbd5e1; font-size: 7pt; color: #94a3b8; }
    .pdf-footer strong { color: #475569; }

    tr { page-break-inside: avoid; }
}
</style>

<!-- ── Pantalla: filtros + KPIs + tablas (sin cambios) ─────── -->
<div class="filter-card">
    <div class="filter-group"><label>Desde</label><input type="date" id="inputDesde" value="<?= htmlspecialchars($desde) ?>"></div>
    <div class="filter-group"><label>Hasta</label><input type="date" id="inputHasta" value="<?= htmlspecialchars($hasta) ?>"></div>
    <button class="btn-filtrar" onclick="aplicarFiltro()"><i class="bi bi-funnel"></i> Filtrar</button>
    <div style="margin-left:auto">
        <button class="btn-pdf" onclick="window.print()"><i class="bi bi-filetype-pdf"></i> Exportar PDF</button>
    </div>
</div>

<div class="summary-bar">
    <div class="stat-card-sm"><i class="bi bi-receipt" style="color:#16a34a;font-size:1.1rem"></i><span class="num"><?= number_format((int)$stats['total_facturas'],0,',','.') ?></span><span class="lbl">Facturas emitidas</span></div>
    <div class="stat-card-sm"><i class="bi bi-currency-dollar" style="color:#2563eb;font-size:1.1rem"></i><span class="num"><?= fmt($stats['ingresos_totales']) ?></span><span class="lbl">Ingresos totales</span></div>
    <div class="stat-card-sm"><i class="bi bi-graph-up" style="color:#f59e0b;font-size:1.1rem"></i><span class="num"><?= fmt($stats['ticket_promedio']) ?></span><span class="lbl">Ticket promedio</span></div>
    <div class="stat-card-sm"><i class="bi bi-trophy" style="color:#7c3aed;font-size:1.1rem"></i><span class="num"><?= fmt($stats['venta_maxima']) ?></span><span class="lbl">Venta máxima</span></div>
</div>

<?php if (count($ventasDia)): $maxDia = max(array_column($ventasDia,'total')); ?>
<div class="section-title"><i class="bi bi-calendar3"></i> Ventas por día</div>
<div class="table-card"><div style="overflow-x:auto"><table>
    <thead><tr><th>Fecha</th><th>Facturas</th><th>Total del día</th><th>Proporción</th></tr></thead>
    <tbody><?php $tg=0; foreach ($ventasDia as $d): $tg+=(float)$d['total']; $pct=$maxDia>0?round(((float)$d['total']/$maxDia)*100):0; $f=new DateTime($d['dia']); ?>
    <tr><td><?= $f->format('d/m/Y') ?> <span style="color:#94a3b8;font-size:.78rem">(<?= $f->format('D') ?>)</span></td><td><?= (int)$d['facturas'] ?></td><td><strong><?= fmt($d['total']) ?></strong></td>
    <td><div class="bar-bg"><div class="bar-fill" style="width:<?= $pct ?>%;background:#2563eb"></div></div></td></tr>
    <?php endforeach; ?>
    <tr class="total-row"><td colspan="2">Total período</td><td><?= fmt($tg) ?></td><td></td></tr>
    </tbody>
</table></div></div>
<?php endif; ?>

<?php if (count($topMedicinas)): $maxU=max(array_column($topMedicinas,'unidades')); ?>
<div class="section-title"><i class="bi bi-capsule"></i> Top 10 medicinas más vendidas</div>
<div class="table-card"><div style="overflow-x:auto"><table>
    <thead><tr><th>#</th><th>Medicina</th><th>Categoría</th><th>Unidades</th><th>Subtotal</th><th>Proporción</th></tr></thead>
    <tbody><?php foreach ($topMedicinas as $i=>$med): $pct=$maxU>0?round(((int)$med['unidades']/$maxU)*100):0; ?>
    <tr><td style="color:#94a3b8;font-weight:600"><?= $i+1 ?></td><td><strong><?= htmlspecialchars($med['nombre']) ?></strong></td>
    <td><?= $med['categoria']?'<span class="badge-cat">'.htmlspecialchars($med['categoria']).'</span>':'<span style="color:#cbd5e1">—</span>' ?></td>
    <td><?= number_format((int)$med['unidades'],0,',','.') ?> uds.</td><td><?= fmt($med['subtotal']) ?></td>
    <td><div class="bar-bg"><div class="bar-fill" style="width:<?= $pct ?>%;background:#7c3aed"></div></div></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
<?php endif; ?>

<div class="section-title"><i class="bi bi-list-ul"></i> Detalle de facturas — <?= $desdeObj->format('d/m/Y') ?> al <?= $hastaObj->format('d/m/Y') ?></div>
<div class="table-card"><div style="overflow-x:auto">
<?php if (count($listaFacturas)): ?>
<table>
    <thead><tr><th>#</th><th>Cliente</th><th>Cajero</th><th>Ítems</th><th>Total</th><th>Fecha y hora</th></tr></thead>
    <tbody><?php $gt=0; foreach ($listaFacturas as $f): $gt+=(float)$f['total']; $dt=new DateTime($f['creado_en']); ?>
    <tr><td style="color:#94a3b8;font-weight:600">#<?= $f['id'] ?></td><td><?= htmlspecialchars($f['cliente']??'Cliente general') ?></td><td><?= htmlspecialchars($f['cajero']??'—') ?></td>
    <td><?= (int)$f['items'] ?> ítem<?= (int)$f['items']!==1?'s':'' ?></td><td><strong><?= fmt($f['total']) ?></strong></td><td><?= $dt->format('d/m/Y H:i') ?></td></tr>
    <?php endforeach; ?>
    <tr class="total-row"><td colspan="4">Total período</td><td><?= fmt($gt) ?></td><td></td></tr>
    </tbody>
</table>
<?php else: ?><div style="text-align:center;padding:2rem;color:#94a3b8">No hay facturas en este período.</div><?php endif; ?>
</div></div>

<!-- ══════════════════════════════════════════════════════════
     DOCUMENTO PDF
══════════════════════════════════════════════════════════ -->
<div class="pdf-doc">
    <div class="pdf-head">
        <div>
            <span class="pdf-brand-icon">F</span>
            <span class="pdf-brand-name">Farmy</span>
            <span class="pdf-brand-sub">Farmacia Profesional · NIT: 000.000.000-0 · Tel: (601) 000-0000</span>
        </div>
        <div class="pdf-doc-info">
            <p class="pdf-doc-title">Reporte de Ventas</p>
            <p class="pdf-doc-meta">Período: <?= $desdeObj->format('d/m/Y') ?> — <?= $hastaObj->format('d/m/Y') ?><br>Generado: <?= $hoy->format('d/m/Y H:i') ?></p>
        </div>
    </div>

    <div class="pdf-band">
        <strong><?= number_format((int)$stats['total_facturas'],0,',','.') ?> factura<?= (int)$stats['total_facturas']!==1?'s':'' ?> · Ingresos totales: <?= fmt($stats['ingresos_totales']) ?></strong>
        <span class="pdf-band-pill">Ticket promedio: <?= fmt($stats['ticket_promedio']) ?></span>
    </div>

    <div class="pdf-kpis">
        <div class="pdf-kpi"><div class="pdf-kpi-num"><?= number_format((int)$stats['total_facturas'],0,',','.') ?></div><div class="pdf-kpi-lbl">Facturas emitidas</div></div>
        <div class="pdf-kpi"><div class="pdf-kpi-num"><?= fmt($stats['ingresos_totales']) ?></div><div class="pdf-kpi-lbl">Ingresos totales</div></div>
        <div class="pdf-kpi"><div class="pdf-kpi-num"><?= fmt($stats['ticket_promedio']) ?></div><div class="pdf-kpi-lbl">Ticket promedio</div></div>
        <div class="pdf-kpi"><div class="pdf-kpi-num"><?= fmt($stats['venta_maxima']) ?></div><div class="pdf-kpi-lbl">Venta máxima</div></div>
    </div>

    <?php if (count($ventasDia)):
        $maxDia = max(array_column($ventasDia,'total')); ?>
    <div class="pdf-section-title">Ventas por día</div>
    <table class="pdf-table">
        <thead><tr><th>Fecha</th><th>Día</th><th>Facturas</th><th class="right">Total del día</th><th>Proporción</th></tr></thead>
        <tbody><?php $tg=0; foreach ($ventasDia as $d): $tg+=(float)$d['total']; $pct=$maxDia>0?round(((float)$d['total']/$maxDia)*100):0; $f=new DateTime($d['dia']); ?>
        <tr><td><?= $f->format('d/m/Y') ?></td><td class="muted"><?= $f->format('l') ?></td><td><?= (int)$d['facturas'] ?></td>
        <td class="right"><strong><?= fmt($d['total']) ?></strong></td>
        <td><span class="pdf-bar-bg"><span class="pdf-bar-fill" style="width:<?= $pct ?>%"></span></span></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="3">Total período</td><td class="right"><?= fmt($tg) ?></td><td></td></tr></tfoot>
    </table>
    <?php endif; ?>

    <?php if (count($topMedicinas)):
        $maxU = max(array_column($topMedicinas,'unidades')); ?>
    <div class="pdf-section-title">Top 10 — Medicinas más vendidas</div>
    <table class="pdf-table">
        <thead><tr><th>#</th><th>Medicina</th><th>Categoría</th><th class="right">Unidades</th><th class="right">Subtotal</th><th>Proporción</th></tr></thead>
        <tbody><?php foreach ($topMedicinas as $i=>$med): $pct=$maxU>0?round(((int)$med['unidades']/$maxU)*100):0; ?>
        <tr><td class="muted"><?= $i+1 ?></td><td><strong><?= htmlspecialchars($med['nombre']) ?></strong></td>
        <td><?= htmlspecialchars($med['categoria']??'—') ?></td>
        <td class="right"><?= number_format((int)$med['unidades'],0,',','.') ?></td>
        <td class="right"><?= fmt($med['subtotal']) ?></td>
        <td><span class="pdf-bar-bg"><span class="pdf-bar-fill" style="width:<?= $pct ?>%;background:#7c3aed !important"></span></span></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <?php if (count($listaFacturas)): ?>
    <div class="pdf-section-title">Detalle de facturas emitidas</div>
    <table class="pdf-table">
        <thead><tr><th>#</th><th>Cliente</th><th>Cajero</th><th class="right">Ítems</th><th class="right">Total</th><th>Fecha y hora</th></tr></thead>
        <tbody><?php $gt=0; foreach ($listaFacturas as $f): $gt+=(float)$f['total']; $dt=new DateTime($f['creado_en']); ?>
        <tr><td class="muted"><?= $f['id'] ?></td><td><?= htmlspecialchars($f['cliente']??'Cliente general') ?></td>
        <td><?= htmlspecialchars($f['cajero']??'—') ?></td>
        <td class="right"><?= (int)$f['items'] ?></td>
        <td class="right"><strong><?= fmt($f['total']) ?></strong></td>
        <td><?= $dt->format('d/m/Y H:i') ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="4">Total período</td><td class="right"><?= fmt($gt) ?></td><td></td></tr></tfoot>
    </table>
    <?php endif; ?>

    <div class="pdf-footer">
        <strong>Farmy — Farmacia Profesional</strong> · Reporte generado el <?= $hoy->format('d/m/Y') ?> a las <?= $hoy->format('H:i') ?> hrs.<br>
        Documento de uso interno. Información confidencial.
    </div>
</div>

<script>
function aplicarFiltro(){
    const desde=document.getElementById('inputDesde').value;
    const hasta=document.getElementById('inputHasta').value;
    if(!desde||!hasta){alert('Selecciona ambas fechas.');return;}
    if(desde>hasta){alert('La fecha de inicio no puede ser mayor que la fecha final.');return;}
    window.location.href=`ventas.php?desde=${desde}&hasta=${hasta}`;
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
