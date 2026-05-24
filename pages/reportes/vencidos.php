<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../config/database.php';
requiereAdmin();

$pageTitle    = 'Productos Vencidos';
$pageSubtitle = 'Control de vencimiento del inventario';
require_once __DIR__ . '/../../includes/header.php';

$pdo    = getDB();
$estado = $_GET['estado'] ?? 'todos';
$desde  = $_GET['desde']  ?? '';
$hasta  = $_GET['hasta']  ?? '';

$donde = ''; $params = [];
if ($estado==='vencidas')  $donde="AND m.fecha_vencimiento < CURRENT_DATE";
elseif ($estado==='proximas') $donde="AND m.fecha_vencimiento BETWEEN CURRENT_DATE AND CURRENT_DATE + INTERVAL '30 days'";
elseif ($estado==='vigentes') $donde="AND m.fecha_vencimiento > CURRENT_DATE + INTERVAL '30 days'";
if ($desde){ $donde.=" AND m.fecha_vencimiento >= :desde"; $params[':desde']=$desde; }
if ($hasta) { $donde.=" AND m.fecha_vencimiento <= :hasta"; $params[':hasta']=$hasta; }

$stmt = $pdo->prepare("
    SELECT m.id, m.nombre, m.stock, m.precio, m.fecha_vencimiento,
           c.nombre AS categoria, p.nombre AS proveedor,
           m.fecha_vencimiento - CURRENT_DATE AS dias_diff
    FROM medicinas m
    LEFT JOIN categorias c ON c.id=m.categoria_id
    LEFT JOIN proveedores p ON p.id=m.proveedor_id
    WHERE m.fecha_vencimiento IS NOT NULL $donde
    ORDER BY m.fecha_vencimiento ASC
");
$stmt->execute($params);
$lista = $stmt->fetchAll();

$hoy      = new DateTime();
$d30      = (new DateTime())->modify('+30 days');
$vencidas = array_filter($lista, fn($m)=>new DateTime($m['fecha_vencimiento'])<$hoy);
$proximas = array_filter($lista, fn($m)=>($v=new DateTime($m['fecha_vencimiento']))>=$hoy&&$v<=$d30);
$vigentes = array_filter($lista, fn($m)=>new DateTime($m['fecha_vencimiento'])>$d30);
$perdida  = array_sum(array_map(fn($m)=>(float)$m['precio']*(int)$m['stock'], $vencidas));

function fmtV($v){ return '$'.number_format((float)$v,0,',','.'); }
?>

<style>
/* ── Pantalla ─────────────────────────────────────────────── */
.filter-card{background:#fff;border-radius:14px;box-shadow:0 2px 12px rgba(0,0,0,.07);padding:1.2rem 1.5rem;margin-bottom:1.4rem;display:flex;align-items:flex-end;gap:1rem;flex-wrap:wrap;}
.filter-group{display:flex;flex-direction:column;gap:.3rem;}
.filter-group label{font-size:.78rem;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.04em;}
.filter-group input,.filter-group select{padding:.5rem .8rem;border:1.5px solid #e2e8f0;border-radius:8px;font-size:.88rem;outline:none;transition:border-color .2s;background:#fff;}
.filter-group input:focus,.filter-group select:focus{border-color:#2563eb;}
.btn-filtrar{background:#2563eb;color:#fff;border:none;padding:.52rem 1.3rem;border-radius:8px;font-size:.88rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem;}
.btn-pdf{background:#dc2626;color:#fff;border:none;padding:.52rem 1.1rem;border-radius:8px;font-size:.88rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem;}
.alerta-perdida{background:#fef2f2;border:1.5px solid #fecaca;border-radius:12px;padding:1rem 1.3rem;margin-bottom:1.4rem;display:flex;align-items:center;gap:.7rem;font-size:.9rem;color:#991b1b;font-weight:600;}
.summary-bar{display:flex;gap:1rem;flex-wrap:wrap;margin-bottom:1.4rem;}
.stat-card-sm{background:#fff;border-radius:12px;box-shadow:0 1px 8px rgba(0,0,0,.07);padding:1rem 1.3rem;flex:1;min-width:150px;display:flex;flex-direction:column;gap:.2rem;}
.stat-card-sm .num{font-size:1.55rem;font-weight:700;color:#0f172a;line-height:1.1;}
.stat-card-sm .lbl{font-size:.77rem;color:#94a3b8;font-weight:600;text-transform:uppercase;}
.section-title{font-size:.88rem;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.05em;margin:1.8rem 0 .85rem;display:flex;align-items:center;gap:.5rem;border-bottom:2px solid #f1f5f9;padding-bottom:.5rem;}
.table-card{background:#fff;border-radius:14px;box-shadow:0 2px 14px rgba(0,0,0,.07);overflow:hidden;margin-bottom:1.5rem;}
table{width:100%;border-collapse:collapse;}
thead{background:#f1f5f9;}
thead th{padding:.78rem 1rem;text-align:left;font-size:.73rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.05em;white-space:nowrap;}
tbody tr{border-bottom:1px solid #f1f5f9;transition:background .15s;}
tbody td{padding:.82rem 1rem;font-size:.88rem;color:#1e293b;vertical-align:middle;}
.badge{display:inline-flex;align-items:center;gap:.3rem;padding:.25rem .75rem;border-radius:20px;font-size:.73rem;font-weight:700;}
.badge-vencida{background:#fee2e2;color:#991b1b;}
.badge-proxima{background:#ffedd5;color:#9a3412;}
.badge-vigente{background:#dcfce7;color:#166534;}
.badge-cat{background:#ede9fe;color:#6d28d9;}
.dias-chip{display:inline-block;font-size:.8rem;font-weight:700;padding:.2rem .6rem;border-radius:6px;}
.dias-vencida{background:#fee2e2;color:#991b1b;}
.dias-proxima{background:#ffedd5;color:#9a3412;}
.dias-vigente{background:#f0fdf4;color:#166534;}
.search-wrap{position:relative;}
.search-wrap i{position:absolute;left:.7rem;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.88rem;pointer-events:none;}
.search-wrap input{padding:.48rem .9rem .48rem 2.1rem;border:1.5px solid #e2e8f0;border-radius:8px;font-size:.87rem;outline:none;width:220px;}
.empty-section{text-align:center;padding:1.4rem;color:#94a3b8;font-size:.86rem;}

/* ── PDF ─────────────────────────────────────────────────── */
.pdf-doc { display: none; }

@media print {
    .filter-card, .summary-bar, .section-title, .table-card, .alerta-perdida,
    nav, .sidebar, .navbar, .page-header, .btn-pdf, .btn-filtrar, .search-wrap,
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

    .pdf-alerta-perdida { border: 1.5pt solid #fecaca; border-left: 4pt solid #dc2626; border-radius: 6pt; padding: 7pt 10pt; margin-bottom: 12pt; font-size: 9pt; font-weight: 700; color: #991b1b !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

    .pdf-kpis { display: flex; gap: 8pt; margin-bottom: 12pt; }
    .pdf-kpi  { flex: 1; border: 1pt solid #e2e8f0; border-radius: 6pt; padding: 7pt 9pt; }
    .pdf-kpi-num { font-size: 13pt; font-weight: 800; color: #0f172a; line-height: 1.1; }
    .pdf-kpi-num.red { color: #dc2626 !important; }
    .pdf-kpi-num.orange { color: #d97706 !important; }
    .pdf-kpi-num.green  { color: #16a34a !important; }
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
    .pdf-table tbody td.txt-red    { color: #dc2626 !important; font-weight: 700; }
    .pdf-table tbody td.txt-orange { color: #d97706 !important; font-weight: 700; }
    .pdf-table tbody td.txt-green  { color: #16a34a !important; font-weight: 700; }
    .pdf-table tfoot td { font-weight: 700; border-top: 1.5pt solid #1e3a5f; padding: 5pt 7pt; background: #f1f5f9 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .pdf-table tfoot td.right { text-align: right; }

    .pdf-empty { font-size: 8pt; color: #94a3b8; font-style: italic; padding: 4pt 0; }
    .pdf-footer { text-align: center; margin-top: 18pt; padding-top: 8pt; border-top: 1pt dashed #cbd5e1; font-size: 7pt; color: #94a3b8; }
    .pdf-footer strong { color: #475569; }

    tr { page-break-inside: avoid; }

}
</style>

<!-- ── Pantalla ────────────────────────────────────────────── -->
<div class="filter-card">
    <div class="filter-group"><label>Estado</label>
        <select id="inputEstado">
            <option value="todos"    <?= $estado==='todos'   ?'selected':'' ?>>Todos</option>
            <option value="vencidas" <?= $estado==='vencidas'?'selected':'' ?>>Solo vencidas</option>
            <option value="proximas" <?= $estado==='proximas'?'selected':'' ?>>Próximas a vencer (30 d)</option>
            <option value="vigentes" <?= $estado==='vigentes'?'selected':'' ?>>Vigentes (> 30 días)</option>
        </select>
    </div>
    <div class="filter-group"><label>Desde</label><input type="date" id="inputDesde" value="<?= htmlspecialchars($desde) ?>"></div>
    <div class="filter-group"><label>Hasta</label><input type="date" id="inputHasta" value="<?= htmlspecialchars($hasta) ?>"></div>
    <button class="btn-filtrar" onclick="aplicarFiltro()"><i class="bi bi-funnel"></i> Filtrar</button>
    <div style="margin-left:auto"><button class="btn-pdf" onclick="window.print()"><i class="bi bi-filetype-pdf"></i> Exportar PDF</button></div>
</div>

<?php if ($perdida>0): ?>
<div class="alerta-perdida"><i class="bi bi-exclamation-triangle-fill" style="font-size:1.3rem"></i>Pérdida estimada en medicinas vencidas: <strong><?= fmtV($perdida) ?></strong></div>
<?php endif; ?>

<div class="summary-bar">
    <div class="stat-card-sm"><i class="bi bi-x-octagon-fill" style="color:#ef4444;font-size:1.1rem"></i><span class="num"><?= count($vencidas) ?></span><span class="lbl">Vencidas</span></div>
    <div class="stat-card-sm"><i class="bi bi-clock-history" style="color:#f59e0b;font-size:1.1rem"></i><span class="num"><?= count($proximas) ?></span><span class="lbl">Próximas a vencer</span></div>
    <div class="stat-card-sm"><i class="bi bi-check-circle-fill" style="color:#16a34a;font-size:1.1rem"></i><span class="num"><?= count($vigentes) ?></span><span class="lbl">Vigentes (> 30 d)</span></div>
    <div class="stat-card-sm"><i class="bi bi-capsule" style="color:#7c3aed;font-size:1.1rem"></i><span class="num"><?= count($lista) ?></span><span class="lbl">Total con fecha</span></div>
</div>

<div style="margin-bottom:1rem"><div class="search-wrap"><i class="bi bi-search"></i><input type="text" id="buscar" placeholder="Buscar medicina…"></div></div>

<?php
// Tablas pantalla
$tablas = [];
if (in_array($estado,['todos','vencidas']))  $tablas[]=['titulo'=>'Medicinas vencidas','datos'=>$vencidas,'modo'=>'vencida'];
if (in_array($estado,['todos','proximas']))  $tablas[]=['titulo'=>'Próximas a vencer (30 días)','datos'=>$proximas,'modo'=>'proxima'];
if (in_array($estado,['todos','vigentes'])&&count($vigentes)) $tablas[]=['titulo'=>'Medicinas vigentes (> 30 días)','datos'=>$vigentes,'modo'=>'vigente'];

foreach ($tablas as $tab):
?>
<div class="section-title"><?= $tab['titulo'] ?></div>
<div class="table-card">
<?php if (count($tab['datos'])): ?>
<div style="overflow-x:auto"><table>
    <thead><tr><th>Medicina</th><th>Categoría</th><th>Proveedor</th><th>Stock</th><th>Precio</th><th>Vencimiento</th>
    <?= $tab['modo']==='vencida'?'<th>Días vencida</th><th>Pérdida est.</th>':'<th>Días restantes</th>' ?></tr></thead>
    <tbody>
    <?php foreach ($tab['datos'] as $m):
        $dias = abs((int)$m['dias_diff']);
        $v    = new DateTime($m['fecha_vencimiento']);
        $loss = (float)$m['precio']*(int)$m['stock'];
    ?>
    <tr class="fila-producto">
        <td><strong><?= htmlspecialchars($m['nombre']) ?></strong></td>
        <td><?= $m['categoria']?'<span class="badge badge-cat">'.htmlspecialchars($m['categoria']).'</span>':'<span style="color:#cbd5e1">—</span>' ?></td>
        <td><?= htmlspecialchars($m['proveedor']??'—') ?></td>
        <td><?= (int)$m['stock'] ?></td>
        <td><?= fmtV($m['precio']) ?></td>
        <?php if ($tab['modo']==='vencida'): ?>
        <td style="color:#dc2626;font-weight:600"><?= $v->format('d/m/Y') ?></td>
        <td><span class="dias-chip dias-vencida">hace <?= $dias ?> día<?= $dias!==1?'s':'' ?></span></td>
        <td style="color:#991b1b;font-weight:600"><?= fmtV($loss) ?></td>
        <?php elseif ($tab['modo']==='proxima'): ?>
        <td style="color:#d97706;font-weight:600"><?= $v->format('d/m/Y') ?></td>
        <td><span class="dias-chip dias-proxima"><?= $dias ?> día<?= $dias!==1?'s':'' ?></span></td>
        <?php else: ?>
        <td><?= $v->format('d/m/Y') ?></td>
        <td><span class="dias-chip dias-vigente"><?= $dias ?> días</span></td>
        <?php endif; ?>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php else: ?><div class="empty-section"><i class="bi bi-check-circle text-success"></i><br>Sin registros en este grupo.</div><?php endif; ?>
</div>
<?php endforeach; ?>

<!-- ══ PDF ══ -->
<div class="pdf-doc">
    <div class="pdf-head">
        <div>
            <span class="pdf-brand-icon">F</span>
            <span class="pdf-brand-name">Farmy</span>
            <span class="pdf-brand-sub">Farmacia Profesional · NIT: 000.000.000-0 · Tel: (601) 000-0000</span>
        </div>
        <div class="pdf-doc-info">
            <p class="pdf-doc-title">Reporte de Vencimientos</p>
            <p class="pdf-doc-meta">
                Filtro: <?= ['todos'=>'Todos','vencidas'=>'Solo vencidas','proximas'=>'Próximas a vencer','vigentes'=>'Vigentes'][$estado] ?><br>
                Generado: <?= $hoy->format('d/m/Y H:i') ?>
            </p>
        </div>
    </div>

    <div class="pdf-band">
        <strong><?= count($lista) ?> producto<?= count($lista)!==1?'s':'' ?> con fecha de vencimiento registrada</strong>
        <span class="pdf-band-pill">Corte: <?= $hoy->format('d/m/Y') ?></span>
    </div>

    <?php if ($perdida>0): ?>
    <div class="pdf-alerta-perdida">⚠ Pérdida estimada en medicinas vencidas: <?= fmtV($perdida) ?> (precio × stock de productos vencidos)</div>
    <?php endif; ?>

    <div class="pdf-kpis">
        <div class="pdf-kpi"><div class="pdf-kpi-num red"><?= count($vencidas) ?></div><div class="pdf-kpi-lbl">Vencidas</div></div>
        <div class="pdf-kpi"><div class="pdf-kpi-num orange"><?= count($proximas) ?></div><div class="pdf-kpi-lbl">Próximas (30 d)</div></div>
        <div class="pdf-kpi"><div class="pdf-kpi-num green"><?= count($vigentes) ?></div><div class="pdf-kpi-lbl">Vigentes</div></div>
        <div class="pdf-kpi"><div class="pdf-kpi-num"><?= count($lista) ?></div><div class="pdf-kpi-lbl">Total con fecha</div></div>
    </div>

    <!-- Vencidas -->
    <div class="pdf-section-title">Medicinas vencidas</div>
    <?php if (count($vencidas)): ?>
    <table class="pdf-table">
        <thead><tr><th>#</th><th>Medicina</th><th>Categoría</th><th>Proveedor</th><th class="right">Stock</th><th class="right">Precio</th><th>Vencimiento</th><th>Días</th><th class="right">Pérdida est.</th></tr></thead>
        <tbody><?php $n=1; $tp=0; foreach ($vencidas as $m): $dias=abs((int)$m['dias_diff']); $v=new DateTime($m['fecha_vencimiento']); $loss=(float)$m['precio']*(int)$m['stock']; $tp+=$loss; ?>
        <tr><td class="muted"><?= $n++ ?></td><td><strong><?= htmlspecialchars($m['nombre']) ?></strong></td>
        <td><?= htmlspecialchars($m['categoria']??'—') ?></td><td><?= htmlspecialchars($m['proveedor']??'—') ?></td>
        <td class="right"><?= (int)$m['stock'] ?></td><td class="right"><?= fmtV($m['precio']) ?></td>
        <td class="txt-red"><?= $v->format('d/m/Y') ?></td>
        <td class="txt-red">hace <?= $dias ?> d.</td>
        <td class="right txt-red"><?= fmtV($loss) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="8">Total pérdida estimada</td><td class="right"><?= fmtV($tp) ?></td></tr></tfoot>
    </table>
    <?php else: ?><p class="pdf-empty">✓ No hay medicinas vencidas.</p><?php endif; ?>

    <!-- Próximas -->
    <div class="pdf-section-title">Próximas a vencer (dentro de 30 días)</div>
    <?php if (count($proximas)): ?>
    <table class="pdf-table">
        <thead><tr><th>#</th><th>Medicina</th><th>Categoría</th><th>Proveedor</th><th class="right">Stock</th><th class="right">Precio</th><th>Vencimiento</th><th>Días restantes</th></tr></thead>
        <tbody><?php $n=1; foreach ($proximas as $m): $dias=(int)$m['dias_diff']; $v=new DateTime($m['fecha_vencimiento']); ?>
        <tr><td class="muted"><?= $n++ ?></td><td><strong><?= htmlspecialchars($m['nombre']) ?></strong></td>
        <td><?= htmlspecialchars($m['categoria']??'—') ?></td><td><?= htmlspecialchars($m['proveedor']??'—') ?></td>
        <td class="right"><?= (int)$m['stock'] ?></td><td class="right"><?= fmtV($m['precio']) ?></td>
        <td class="txt-orange"><?= $v->format('d/m/Y') ?></td><td class="txt-orange"><?= $dias ?> día<?= $dias!==1?'s':'' ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?><p class="pdf-empty">✓ No hay medicinas próximas a vencer.</p><?php endif; ?>

    <!-- Vigentes -->
    <?php if (count($vigentes)): ?>
    <div class="pdf-section-title">Medicinas vigentes (más de 30 días)</div>
    <table class="pdf-table">
        <thead><tr><th>#</th><th>Medicina</th><th>Categoría</th><th>Proveedor</th><th class="right">Stock</th><th class="right">Precio</th><th>Vencimiento</th><th>Días restantes</th></tr></thead>
        <tbody><?php $n=1; foreach ($vigentes as $m): $dias=(int)$m['dias_diff']; $v=new DateTime($m['fecha_vencimiento']); ?>
        <tr><td class="muted"><?= $n++ ?></td><td><strong><?= htmlspecialchars($m['nombre']) ?></strong></td>
        <td><?= htmlspecialchars($m['categoria']??'—') ?></td><td><?= htmlspecialchars($m['proveedor']??'—') ?></td>
        <td class="right"><?= (int)$m['stock'] ?></td><td class="right"><?= fmtV($m['precio']) ?></td>
        <td class="txt-green"><?= $v->format('d/m/Y') ?></td><td class="txt-green"><?= $dias ?> días</td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <div class="pdf-footer">
        <strong>Farmy — Farmacia Profesional</strong> · Reporte de vencimientos generado el <?= $hoy->format('d/m/Y') ?> a las <?= $hoy->format('H:i') ?> hrs.<br>
        Documento de uso interno. Información confidencial.
    </div>
</div>

<script>
function aplicarFiltro(){
    const e=document.getElementById('inputEstado').value;
    const d=document.getElementById('inputDesde').value;
    const h=document.getElementById('inputHasta').value;
    if(d&&h&&d>h){alert('La fecha de inicio no puede ser mayor que la fecha final.');return;}
    let url=`vencidos.php?estado=${e}`;
    if(d)url+=`&desde=${d}`;
    if(h)url+=`&hasta=${h}`;
    window.location.href=url;
}
document.getElementById('buscar').addEventListener('input',function(){
    const q=this.value.toLowerCase();
    document.querySelectorAll('.fila-producto').forEach(tr=>{
        tr.style.display=tr.textContent.toLowerCase().includes(q)?'':'none';
    });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
