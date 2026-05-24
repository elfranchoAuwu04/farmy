<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config/database.php';
requiereAdmin();

$pageTitle    = 'Entradas de Inventario';
$pageSubtitle = 'Registro de ingresos de mercancía al sistema';
require_once __DIR__ . '/../../includes/header.php';

// Pre-cargar medicinas y proveedores para el formulario
$pdo = getDB();
$medicinas  = $pdo->query("
    SELECT id, nombre, stock, tabletas_por_caja, unidades_por_tableta,
           precio_caja, precio
    FROM medicinas ORDER BY nombre ASC
")->fetchAll(PDO::FETCH_ASSOC);

$proveedores = $pdo->query("
    SELECT id, nombre FROM proveedores ORDER BY nombre ASC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
    /* ── Layout ─────────────────────────────────────────────────── */
    .page-layout { 
        display: flex; 
        flex-direction: column; 
        gap: 1.5rem; 
    }
    @media(max-width:960px) { .page-layout { grid-template-columns:1fr; } }

    /* ── Tarjeta ─────────────────────────────────────────────────── */
    .form-card { 
        max-width: 600px; 
        width: 100%; 
    }
    .card {
        background:#fff; border-radius:16px;
        box-shadow:0 2px 14px rgba(0,0,0,.07); padding:1.6rem;
    }
    .card-title {
        font-size:.82rem; font-weight:700; color:#475569;
        text-transform:uppercase; letter-spacing:.06em;
        margin:0 0 1.2rem; padding-bottom:.65rem;
        border-bottom:2px solid #f1f5f9;
        display:flex; align-items:center; gap:.5rem;
    }

    /* ── Formulario ──────────────────────────────────────────────── */
    .fg { margin-bottom:.9rem; }
    .fg label {
        display:block; font-size:.8rem; font-weight:700;
        color:#475569; margin-bottom:.3rem;
    }
    .fg input, .fg select, .fg textarea {
        width:100%; padding:.55rem .85rem;
        border:1.5px solid #e2e8f0; border-radius:9px;
        font-size:.88rem; outline:none; box-sizing:border-box;
        background:#fafafa; font-family:inherit; transition:border-color .2s;
    }
    .fg input:focus, .fg select:focus, .fg textarea:focus { border-color:#2563eb; background:#fff; }
    .fg input[readonly] { background:#f1f5f9; color:#64748b; cursor:default; }
    .fg textarea { resize:vertical; min-height:60px; }
    .fg .hint { font-size:.74rem; color:#94a3b8; margin-top:.25rem; }

    .form-2 { display:grid; grid-template-columns:1fr 1fr; gap:.8rem; }
    @media(max-width:480px) { .form-2 { grid-template-columns:1fr; } }

    /* ── Panel de estructura (info de la medicina seleccionada) ── */
    .med-info-card {
        background:linear-gradient(135deg,#eff6ff,#f0fdf4);
        border:1.5px solid #bfdbfe; border-radius:10px;
        padding:.85rem 1rem; margin-bottom:.9rem; display:none;
    }
    .med-info-card.visible { display:block; }
    .med-info-row { display:flex; flex-wrap:wrap; gap:.5rem 1.2rem; margin-top:.4rem; }
    .med-info-chip {
        font-size:.78rem; font-weight:600; color:#1d4ed8;
        background:#dbeafe; padding:.2rem .65rem; border-radius:6px;
        display:flex; align-items:center; gap:.3rem;
    }

    /* Panel cálculo de unidades */
    .calc-panel {
        background:#f0fdf4; border:1.5px solid #86efac;
        border-radius:10px; padding:.85rem 1rem; margin:.6rem 0 .9rem; display:none;
    }
    .calc-panel.visible { display:block; }
    .calc-result {
        font-size:1.1rem; font-weight:700; color:#166534;
        display:flex; align-items:center; gap:.4rem;
    }
    .calc-sub { font-size:.78rem; color:#4ade80; margin-top:.25rem; }

    /* Tipo badge */
    .tipo-select-wrap { position:relative; }
    .tipo-badge {
        display:inline-flex; align-items:center; gap:.35rem;
        font-size:.76rem; font-weight:700; padding:.22rem .7rem;
        border-radius:20px; margin-top:.4rem;
    }
    .tipo-compra    { background:#dbeafe; color:#1d4ed8; }
    .tipo-ajuste    { background:#fef9c3; color:#92400e; }
    .tipo-devolucion { background:#fee2e2; color:#991b1b; }

    /* ── Botones ─────────────────────────────────────────────────── */
    .btn-primary {
        background:#2563eb; color:#fff; border:none;
        padding:.6rem 1.5rem; border-radius:9px; font-size:.9rem;
        font-weight:600; cursor:pointer; width:100%;
        display:flex; align-items:center; justify-content:center;
        gap:.4rem; transition:background .2s; margin-top:.4rem;
    }
    .btn-primary:hover { background:#1d4ed8; }
    .btn-primary.loading { opacity:.7; pointer-events:none; }

    /* ── Tabla historial ─────────────────────────────────────────── */
    .table-wrap { overflow-x:auto; }
    table { width:100%; border-collapse:collapse; min-width:700px; }
    thead { background:#f1f5f9; }
    thead th {
        padding:.75rem 1rem; text-align:left; font-size:.73rem;
        font-weight:700; color:#64748b; text-transform:uppercase;
        letter-spacing:.05em; white-space:nowrap;
    }
    tbody tr { border-bottom:1px solid #f8fafc; transition:background .12s; }
    tbody tr:last-child { border-bottom:none; }
    tbody tr:hover { background:#fafcff; }
    tbody td { padding:.78rem 1rem; font-size:.85rem; color:#1e293b; vertical-align:middle; }

    .badge-tipo {
        display:inline-flex; align-items:center; gap:.3rem;
        font-size:.72rem; font-weight:700; padding:.18rem .65rem; border-radius:20px;
    }
    .badge-compra     { background:#dbeafe; color:#1d4ed8; }
    .badge-ajuste     { background:#fef9c3; color:#92400e; }
    .badge-devolucion { background:#fee2e2; color:#991b1b; }

    .delta-pos { color:#16a34a; font-weight:700; }
    .delta-neg { color:#dc2626; font-weight:700; }

    /* Paginación */
    .pagination { display:flex; gap:.4rem; align-items:center; justify-content:flex-end; margin-top:1rem; flex-wrap:wrap; }
    .page-btn {
        background:#f1f5f9; border:none; padding:.38rem .8rem;
        border-radius:7px; font-size:.82rem; cursor:pointer; font-weight:600;
        color:#475569; transition:background .15s;
    }
    .page-btn:hover { background:#e2e8f0; }
    .page-btn.active { background:#2563eb; color:#fff; }
    .page-btn:disabled { opacity:.4; cursor:default; }

    /* Filtros historial */
    .hist-toolbar { display:flex; flex-wrap:wrap; gap:.6rem; margin-bottom:1rem; align-items:center; }
    .hist-search {
        padding:.48rem .85rem .48rem 2.1rem; border:1.5px solid #e2e8f0;
        border-radius:8px; font-size:.85rem; outline:none; width:230px;
        background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' fill='%2394a3b8' viewBox='0 0 16 16'%3E%3Cpath d='M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398l3.85 3.85a1 1 0 0 0 1.415-1.415l-3.868-3.833zm-5.242 1.156a5.5 5.5 0 1 1 0-11 5.5 5.5 0 0 1 0 11z'/%3E%3C/svg%3E") no-repeat .65rem center #fff;
        transition:border-color .2s;
    }
    .hist-search:focus { border-color:#2563eb; }
    .hist-select {
        padding:.48rem .8rem; border:1.5px solid #e2e8f0; border-radius:8px;
        font-size:.85rem; background:#fff; outline:none; cursor:pointer;
    }
    .hist-select:focus { border-color:#2563eb; }
    .btn-reload {
        background:#f1f5f9; border:none; padding:.48rem .85rem; border-radius:8px;
        font-size:.85rem; font-weight:600; cursor:pointer; color:#475569;
        display:flex; align-items:center; gap:.35rem;
    }
    .btn-reload:hover { background:#e2e8f0; }

    /* ── Toast ───────────────────────────────────────────────────── */
    #toast {
        position:fixed; bottom:1.5rem; right:1.5rem;
        background:#1e293b; color:#fff; padding:.75rem 1.2rem;
        border-radius:10px; font-size:.88rem;
        box-shadow:0 4px 20px rgba(0,0,0,.2); z-index:9999;
        opacity:0; transform:translateY(12px);
        transition:opacity .3s, transform .3s; pointer-events:none;
    }
    #toast.show { opacity:1; transform:translateY(0); }
    #toast.success { border-left:4px solid #22c55e; }
    #toast.error   { border-left:4px solid #ef4444; }

    .empty-state { text-align:center; padding:3rem 1rem; color:#94a3b8; }
    .empty-state i { font-size:2.5rem; display:block; margin-bottom:.5rem; }
    .form-err { color:#dc2626; font-size:.8rem; background:#fef2f2;
                padding:.45rem .8rem; border-radius:7px; margin-top:.5rem; display:none; }
</style>

<div class="page-layout">

<!-- ════════════════ FORMULARIO DE ENTRADA ════════════════ -->
<div class="card">
    <p class="card-title"><i class="bi bi-box-arrow-in-down"></i> Registrar entrada</p>

    <!-- Tipo de movimiento -->
    <div class="fg">
        <label>Tipo de movimiento</label>
        <select id="tipo" onchange="onTipoChange()">
            <option value="compra">Compra — ingreso de mercancía</option>
            <option value="ajuste">Ajuste — corrección de inventario</option>
            <option value="devolucion">Devolución — salida por retorno</option>
        </select>
    </div>

    <!-- Medicina -->
    <div class="fg">
        <label>Medicina <span style="color:#ef4444">*</span></label>
        <select id="medicina_id" onchange="onMedicinaChange()">
            <option value="">— Selecciona una medicina —</option>
            <?php foreach ($medicinas as $m): ?>
                <option value="<?= $m['id'] ?>"
                    data-tab="<?= (int)$m['tabletas_por_caja'] ?>"
                    data-unid="<?= (int)$m['unidades_por_tableta'] ?>"
                    data-stock="<?= (int)$m['stock'] ?>"
                    data-precio-caja="<?= (float)$m['precio_caja'] ?>"
                    data-precio-unidad="<?= (float)$m['precio'] ?>">
                    <?= htmlspecialchars($m['nombre']) ?>
                    (stock: <?= $m['stock'] ?> u)
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- Info de la medicina seleccionada -->
    <div class="med-info-card" id="medInfoCard">
        <p style="font-size:.8rem;font-weight:700;color:#1d4ed8;margin:0 0 .3rem">
            <i class="bi bi-info-circle me-1"></i>Estructura de la presentación
        </p>
        <div class="med-info-row" id="medInfoRow"></div>
    </div>

    <!-- Cantidad de cajas (solo si la medicina tiene estructura) -->
    <div id="panelCajas" style="display:none">
        <div class="form-2">
            <div class="fg">
                <label id="lblCajas">Cajas a ingresar <span style="color:#ef4444">*</span></label>
                <input type="number" id="cajas" min="1" placeholder="Ej: 5" oninput="calcularUnidades()">
                <p class="hint" id="hintCajas"></p>
            </div>
            <div class="fg">
                <label>Unidades por caja</label>
                <input type="number" id="unidPorCajaInfo" readonly>
            </div>
        </div>
    </div>

    <!-- Unidades directas (cuando no hay estructura, o como campo auxiliar) -->
    <div id="panelUnidades">
        <div class="fg">
            <label id="lblUnidades">Unidades a ingresar <span style="color:#ef4444">*</span></label>
            <input type="number" id="unidades" min="1" placeholder="Ej: 100" oninput="calcularUnidades()">
            <p class="hint" id="hintUnidades"></p>
        </div>
    </div>

    <!-- Panel de cálculo visual -->
    <div class="calc-panel" id="calcPanel">
        <div class="calc-result" id="calcResult"></div>
        <div class="calc-sub"   id="calcSub"></div>
    </div>

    <!-- Proveedor (solo compras) -->
    <div id="panelProveedor">
        <div class="fg">
            <label>Proveedor</label>
            <select id="proveedor_id">
                <option value="">— Sin proveedor —</option>
                <?php foreach ($proveedores as $p): ?>
                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-2">
            <div class="fg">
                <label>N° factura del proveedor</label>
                <input type="text" id="num_factura" placeholder="Ej: FP-2024-001" maxlength="60">
            </div>
            <div class="fg">
                <label>Lote del fabricante</label>
                <input type="text" id="lote_proveedor" placeholder="Ej: LT-44821" maxlength="60">
            </div>
        </div>
        <div class="form-2">
            <div class="fg">
                <label>Costo por caja (COP)</label>
                <input type="number" id="costo_caja" min="0" step="1" placeholder="Ej: 5000"
                       oninput="calcularCosto()">
                <p class="hint">Precio de compra al proveedor</p>
            </div>
            <div class="fg">
                <label>Costo total</label>
                <input type="number" id="costo_total" readonly placeholder="Calculado">
            </div>
        </div>
    </div>

    <!-- Fecha vencimiento nueva -->
    <div class="fg">
        <label>Actualizar fecha de vencimiento</label>
        <input type="date" id="fecha_vencimiento">
        <p class="hint">Opcional — actualiza la fecha de vencimiento de la medicina</p>
    </div>

    <!-- Notas -->
    <div class="fg">
        <label>Notas</label>
        <textarea id="notas" placeholder="Observaciones, motivo del ajuste, etc."></textarea>
    </div>

    <div class="form-err" id="formErr"></div>

    <button class="btn-primary" id="btnRegistrar" onclick="registrarEntrada()">
        <i class="bi bi-box-arrow-in-down"></i> Registrar entrada
    </button>
</div>

<!-- ════════════════ HISTORIAL ════════════════ -->
<div class="card">
    <p class="card-title"><i class="bi bi-clock-history"></i> Historial de entradas</p>

    <div class="hist-toolbar">
        <input type="text" class="hist-search" id="histBuscar"
               placeholder="Buscar medicina, usuario…" oninput="filtrarHistorial()">
        <select class="hist-select" id="histTipo" onchange="filtrarHistorial()">
            <option value="">Todos los tipos</option>
            <option value="compra">Compras</option>
            <option value="ajuste">Ajustes</option>
            <option value="devolucion">Devoluciones</option>
        </select>
        <button class="btn-reload" onclick="cargarHistorial()">
            <i class="bi bi-arrow-clockwise"></i> Actualizar
        </button>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Medicina</th>
                    <th>Tipo</th>
                    <th>Cajas / Unidades</th>
                    <th>Δ Stock</th>
                    <th>Costo total</th>
                    <th>Proveedor</th>
                    <th>Registró</th>
                </tr>
            </thead>
            <tbody id="tbodyHistorial">
                <tr><td colspan="8"><div class="empty-state">
                    <i class="bi bi-arrow-repeat"></i>Cargando…
                </div></td></tr>
            </tbody>
        </table>
    </div>

    <div class="pagination" id="paginacion"></div>
</div>

</div><!-- /page-layout -->
<div id="toast"></div>

<script>
// ── Datos PHP ─────────────────────────────────────────────────
const CSRF = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;
const COP  = new Intl.NumberFormat('es-CO', { style:'currency', currency:'COP', minimumFractionDigits:0 });

// ── Estado ────────────────────────────────────────────────────
let historialData = [];
let currentPage   = 1;
const PAGE_SIZE   = 20;

// ── Al cambiar medicina ───────────────────────────────────────
function onMedicinaChange() {
    const sel = document.getElementById('medicina_id');
    const opt = sel.options[sel.selectedIndex];

    const tab   = parseInt(opt.dataset.tab)   || 0;
    const unid  = parseInt(opt.dataset.unid)  || 0;
    const stock = parseInt(opt.dataset.stock) || 0;
    const pCaja = parseFloat(opt.dataset.precioCaja) || 0;

    const unidPorCaja = (tab && unid) ? tab * unid : tab;

    // Mostrar info de estructura
    const infoCard = document.getElementById('medInfoCard');
    const infoRow  = document.getElementById('medInfoRow');
    if (sel.value && (tab || unid)) {
        infoRow.innerHTML = `
            <span class="med-info-chip"><i class="bi bi-grid-3x3-gap"></i> ${tab} tableta${tab !== 1 ? 's' : ''}/caja</span>
            ${unid ? `<span class="med-info-chip"><i class="bi bi-capsule"></i> ${unid} u/tableta</span>` : ''}
            ${unidPorCaja ? `<span class="med-info-chip"><i class="bi bi-boxes"></i> ${unidPorCaja} u/caja</span>` : ''}
            <span class="med-info-chip" style="background:#dcfce7;color:#166534">
                <i class="bi bi-box-seam"></i> Stock actual: ${stock} u
            </span>
        `;
        infoCard.classList.add('visible');
    } else {
        infoCard.classList.remove('visible');
    }

    // Mostrar panel de cajas si tiene estructura
    const panelCajas = document.getElementById('panelCajas');
    const panelUnid  = document.getElementById('panelUnidades');
    if (sel.value && unidPorCaja > 0) {
        panelCajas.style.display = 'block';
        document.getElementById('unidPorCajaInfo').value = unidPorCaja;
        document.getElementById('hintCajas').textContent =
            `Cada caja aporta ${unidPorCaja} unidad${unidPorCaja !== 1 ? 'es' : ''}`;
        // Ocultar campo de unidades directas (se calcula)
        document.getElementById('lblUnidades').textContent = 'Unidades totales (calculadas)';
        document.getElementById('unidades').readOnly = true;
        document.getElementById('unidades').style.background = '#f1f5f9';
        document.getElementById('unidades').style.color = '#2563eb';
        document.getElementById('unidades').style.fontWeight = '700';
        panelUnid.style.display = 'block';
    } else {
        panelCajas.style.display = 'none';
        document.getElementById('unidades').readOnly = false;
        document.getElementById('unidades').style.background = '';
        document.getElementById('unidades').style.color = '';
        document.getElementById('unidades').style.fontWeight = '';
        document.getElementById('lblUnidades').textContent = 'Unidades a ingresar *';
        panelUnid.style.display = 'block';
    }

    // Prellenar costo por caja si la medicina tiene precio_caja
    if (pCaja > 0) document.getElementById('costo_caja').value = Math.round(pCaja);

    calcularUnidades();
    calcularCosto();
    onTipoChange();
}

// ── Calcular unidades desde cajas ────────────────────────────
function calcularUnidades() {
    const sel    = document.getElementById('medicina_id');
    const opt    = sel.options[sel.selectedIndex];
    const tab    = parseInt(opt.dataset?.tab)  || 0;
    const unid   = parseInt(opt.dataset?.unid) || 0;
    const unidPC = (tab && unid) ? tab * unid : tab;
    const cajas  = parseInt(document.getElementById('cajas').value) || 0;
    const tipo   = document.getElementById('tipo').value;

    if (unidPC > 0 && cajas > 0) {
        const total = cajas * unidPC;
        document.getElementById('unidades').value = total;

        const calcPanel = document.getElementById('calcPanel');
        const signo     = tipo === 'devolucion' ? '−' : '+';
        const cls       = tipo === 'devolucion' ? 'delta-neg' : 'delta-pos';
        document.getElementById('calcResult').innerHTML =
            `<span class="${cls}">${signo}${total} unidades</span>`;
        document.getElementById('calcSub').textContent =
            `${cajas} caja${cajas !== 1 ? 's' : ''} × ${unidPC} u/caja`;
        calcPanel.classList.add('visible');

        calcularCosto();
    } else if (!unidPC) {
        // Sin estructura: mostrar cálculo desde unidades directas
        const unid2 = parseInt(document.getElementById('unidades').value) || 0;
        const calcPanel = document.getElementById('calcPanel');
        if (unid2 > 0) {
            const signo = tipo === 'devolucion' ? '−' : '+';
            const cls   = tipo === 'devolucion' ? 'delta-neg' : 'delta-pos';
            document.getElementById('calcResult').innerHTML =
                `<span class="${cls}">${signo}${unid2} unidades</span>`;
            document.getElementById('calcSub').textContent = 'Ingreso directo de unidades';
            calcPanel.classList.add('visible');
        } else {
            calcPanel.classList.remove('visible');
        }
    } else {
        document.getElementById('calcPanel').classList.remove('visible');
    }
}

// ── Calcular costo total ──────────────────────────────────────
function calcularCosto() {
    const cajas    = parseInt(document.getElementById('cajas').value)     || 0;
    const costoCaja = parseFloat(document.getElementById('costo_caja').value) || 0;
    if (cajas > 0 && costoCaja > 0) {
        document.getElementById('costo_total').value = (cajas * costoCaja).toFixed(0);
    } else {
        document.getElementById('costo_total').value = '';
    }
}

// ── Al cambiar tipo ───────────────────────────────────────────
function onTipoChange() {
    const tipo = document.getElementById('tipo').value;
    const panelProv = document.getElementById('panelProveedor');
    panelProv.style.display = tipo === 'compra' ? 'block' : 'none';

    const lblCajas = document.getElementById('lblCajas');
    const lblUnid  = document.getElementById('lblUnidades');

    if (tipo === 'devolucion') {
        if (lblCajas) lblCajas.innerHTML = 'Cajas a devolver <span style="color:#ef4444">*</span>';
        if (lblUnid)  lblUnid.textContent = 'Unidades a devolver *';
    } else {
        if (lblCajas) lblCajas.innerHTML = 'Cajas a ingresar <span style="color:#ef4444">*</span>';
        if (lblUnid)  lblUnid.textContent = document.getElementById('panelCajas').style.display === 'block'
            ? 'Unidades totales (calculadas)' : 'Unidades a ingresar *';
    }

    calcularUnidades();
}

// ── Registrar entrada ─────────────────────────────────────────
async function registrarEntrada() {
    const btn    = document.getElementById('btnRegistrar');
    const errEl  = document.getElementById('formErr');
    errEl.style.display = 'none';

    const medId  = document.getElementById('medicina_id').value;
    const tipo   = document.getElementById('tipo').value;
    const cajas  = document.getElementById('cajas').value;
    const unid   = document.getElementById('unidades').value;

    if (!medId) {
        errEl.textContent = 'Selecciona una medicina.';
        errEl.style.display = 'block'; return;
    }

    const sel      = document.getElementById('medicina_id');
    const opt      = sel.options[sel.selectedIndex];
    const tab      = parseInt(opt.dataset?.tab)  || 0;
    const unidU    = parseInt(opt.dataset?.unid) || 0;
    const unidPC   = (tab && unidU) ? tab * unidU : tab;

    // Si tiene estructura, se exige cajas; si no, se exige unidades
    if (unidPC > 0 && (!cajas || parseInt(cajas) < 1)) {
        errEl.textContent = 'Indica la cantidad de cajas.';
        errEl.style.display = 'block'; return;
    }
    if (!unidPC && (!unid || parseInt(unid) < 1)) {
        errEl.textContent = 'Indica la cantidad de unidades.';
        errEl.style.display = 'block'; return;
    }

    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Registrando…';
    btn.classList.add('loading');

    const fd = new FormData();
    fd.append('medicina_id',        medId);
    fd.append('tipo',               tipo);
    fd.append('cajas',              cajas || '');
    fd.append('tabletas_caja',      tab   || '');
    fd.append('unidades_tab',       unidU || '');
    fd.append('unidades',           unid  || '');
    fd.append('costo_caja',         document.getElementById('costo_caja').value  || '');
    fd.append('proveedor_id',       document.getElementById('proveedor_id').value || '');
    fd.append('num_factura_compra', document.getElementById('num_factura').value  || '');
    fd.append('lote_proveedor',     document.getElementById('lote_proveedor').value || '');
    fd.append('fecha_vencimiento',  document.getElementById('fecha_vencimiento').value || '');
    fd.append('notas',              document.getElementById('notas').value || '');

    try {
        const res  = await fetch('../../api/inventario/registrar_entradas.php', {
            method: 'POST', body: fd,
            headers: { 'X-CSRF-Token': CSRF }
        });
        const data = await res.json();

        if (data.success) {
            toast(`✓ ${data.tipo === 'devolucion' ? '−' : '+'}${data.unidades} u registradas · Stock: ${data.stock_nuevo} u`, 'success');
            resetForm();
            cargarHistorial();
            // Recargar la página para actualizar el stock en el select
            setTimeout(() => location.reload(), 1800);
        } else {
            errEl.textContent = data.error || 'Error al registrar.';
            errEl.style.display = 'block';
        }
    } catch {
        errEl.textContent = 'Error de conexión.';
        errEl.style.display = 'block';
    }

    btn.innerHTML = '<i class="bi bi-box-arrow-in-down"></i> Registrar entrada';
    btn.classList.remove('loading');
}

function resetForm() {
    ['medicina_id','tipo','cajas','unidades','costo_caja','costo_total',
     'proveedor_id','num_factura','lote_proveedor','fecha_vencimiento','notas']
        .forEach(id => { const el = document.getElementById(id); if (el) el.value = id === 'tipo' ? 'compra' : ''; });
    document.getElementById('medInfoCard').classList.remove('visible');
    document.getElementById('calcPanel').classList.remove('visible');
    document.getElementById('panelCajas').style.display = 'none';
    onTipoChange();
}

// ── Historial ─────────────────────────────────────────────────
async function cargarHistorial() {
    try {
        const res  = await fetch('../../api/inventario/listar_entradas.php?limit=200');
        const data = await res.json();
        historialData = data.entradas ?? [];
        currentPage   = 1;
        renderHistorial();
    } catch {
        document.getElementById('tbodyHistorial').innerHTML =
            '<tr><td colspan="8"><div class="empty-state"><i class="bi bi-exclamation-circle"></i>Error al cargar.</div></td></tr>';
    }
}

function filtrarHistorial() {
    currentPage = 1;
    renderHistorial();
}

function renderHistorial() {
    const q    = document.getElementById('histBuscar').value.toLowerCase();
    const tipo = document.getElementById('histTipo').value;

    const filtrado = historialData.filter(e => {
        const coincide = !q ||
            (e.medicina || '').toLowerCase().includes(q) ||
            (e.usuario  || '').toLowerCase().includes(q) ||
            (e.proveedor || '').toLowerCase().includes(q) ||
            (e.num_factura_compra || '').toLowerCase().includes(q);
        return coincide && (!tipo || e.tipo === tipo);
    });

    const total  = filtrado.length;
    const pages  = Math.max(1, Math.ceil(total / PAGE_SIZE));
    currentPage  = Math.min(currentPage, pages);
    const start  = (currentPage - 1) * PAGE_SIZE;
    const paged  = filtrado.slice(start, start + PAGE_SIZE);

    const tbody = document.getElementById('tbodyHistorial');
    if (!paged.length) {
        tbody.innerHTML = '<tr><td colspan="8"><div class="empty-state"><i class="bi bi-inbox"></i>Sin entradas registradas.</div></td></tr>';
        document.getElementById('paginacion').innerHTML = '';
        return;
    }

    tbody.innerHTML = paged.map(e => {
        const delta   = e.tipo === 'devolucion' ? -e.unidades : +e.unidades;
        const signo   = delta > 0 ? '+' : '';
        const deltaCls = delta > 0 ? 'delta-pos' : 'delta-neg';
        const badgeCls = { compra:'badge-compra', ajuste:'badge-ajuste', devolucion:'badge-devolucion' }[e.tipo];
        const tipoLbl  = { compra:'Compra', ajuste:'Ajuste', devolucion:'Devolución' }[e.tipo];

        let cajasHtml = '—';
        if (e.cajas) {
            const upc = (e.tabletas_caja && e.unidades_tab)
                ? e.tabletas_caja * e.unidades_tab
                : (e.tabletas_caja || '?');
            cajasHtml = `<strong>${e.cajas}</strong> caja${e.cajas !== 1 ? 's' : ''}
                <span style="color:#94a3b8;font-size:.75rem">× ${upc} u</span>`;
        }
        cajasHtml += `<br><span style="font-size:.78rem;color:#64748b">${e.unidades} unidades</span>`;

        const fecha = new Date(e.creado_en.replace(' ', 'T'));
        const fStr  = isNaN(fecha) ? e.creado_en
            : fecha.toLocaleString('es-CO', { timeZone:'America/Bogota',
                day:'2-digit', month:'short', year:'numeric',
                hour:'2-digit', minute:'2-digit' });

        const costo = e.costo_total ? COP.format(e.costo_total) : '—';

        let extras = '';
        if (e.num_factura_compra) extras += `<div style="font-size:.72rem;color:#94a3b8">Fac: ${esc(e.num_factura_compra)}</div>`;
        if (e.lote_proveedor)     extras += `<div style="font-size:.72rem;color:#94a3b8">Lote: ${esc(e.lote_proveedor)}</div>`;
        if (e.notas)              extras += `<div style="font-size:.72rem;color:#94a3b8;max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="${esc(e.notas)}">${esc(e.notas)}</div>`;

        return `<tr>
            <td style="font-size:.79rem;color:#64748b;white-space:nowrap">${fStr}</td>
            <td>
                <div style="font-weight:600">${esc(e.medicina || '—')}</div>
                ${extras}
            </td>
            <td><span class="badge-tipo ${badgeCls}">${tipoLbl}</span></td>
            <td>${cajasHtml}</td>
            <td><span class="${deltaCls}">${signo}${e.unidades}</span></td>
            <td>${costo}</td>
            <td style="font-size:.82rem">${esc(e.proveedor || '—')}</td>
            <td style="font-size:.82rem;color:#64748b">${esc(e.usuario || '—')}</td>
        </tr>`;
    }).join('');

    // Paginación
    const pag = document.getElementById('paginacion');
    if (pages <= 1) { pag.innerHTML = ''; return; }

    let html = `<span style="font-size:.8rem;color:#94a3b8">${total} registros</span>`;
    html += `<button class="page-btn" onclick="irPagina(${currentPage - 1})"
             ${currentPage <= 1 ? 'disabled' : ''}><i class="bi bi-chevron-left"></i></button>`;
    for (let i = 1; i <= pages; i++) {
        if (i === 1 || i === pages || Math.abs(i - currentPage) <= 1) {
            html += `<button class="page-btn ${i === currentPage ? 'active' : ''}"
                     onclick="irPagina(${i})">${i}</button>`;
        } else if (Math.abs(i - currentPage) === 2) {
            html += `<span style="color:#94a3b8;padding:0 .2rem">…</span>`;
        }
    }
    html += `<button class="page-btn" onclick="irPagina(${currentPage + 1})"
             ${currentPage >= pages ? 'disabled' : ''}><i class="bi bi-chevron-right"></i></button>`;
    pag.innerHTML = html;
}

function irPagina(p) {
    currentPage = p;
    renderHistorial();
    document.querySelector('.table-wrap')?.scrollIntoView({ behavior:'smooth' });
}

// ── Utilidades ────────────────────────────────────────────────
function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c =>
        ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}
function toast(msg, tipo = 'success') {
    const t = document.getElementById('toast');
    t.textContent = msg; t.className = 'show ' + tipo;
    setTimeout(() => t.className = '', 3500);
}

// ── Inicio ────────────────────────────────────────────────────
onTipoChange();
cargarHistorial();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
