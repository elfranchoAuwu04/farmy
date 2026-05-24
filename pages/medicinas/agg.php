<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config/database.php';
requiereAdmin();

$pageTitle    = 'Agregar Medicina';
$pageSubtitle = 'Registra un nuevo producto en el inventario';
require_once __DIR__ . '/../../includes/header.php';

$pdo = getDB();
$listaProveedores = $pdo->query("SELECT id, nombre FROM proveedores ORDER BY nombre ASC")->fetchAll();
$listaCategorias  = $pdo->query("SELECT id, nombre FROM categorias  ORDER BY nombre ASC")->fetchAll();
?>

<style>
.back-link {
    display:inline-flex; align-items:center; gap:.4rem;
    color:#64748b; text-decoration:none; font-size:.88rem;
    margin-bottom:1.4rem; transition:color .2s;
}
.back-link:hover { color:#1e293b; }

/* ── Layout 2 columnas ─────────────────────────────────────── */
.form-layout {
    display:grid;
    grid-template-columns: 1fr 340px;
    gap:1.5rem;
    align-items:start;
}
@media(max-width:860px) { .form-layout { grid-template-columns:1fr; } }

/* ── Tarjeta ────────────────────────────────────────────────── */
.form-card {
    background:#fff; border-radius:16px;
    box-shadow:0 2px 16px rgba(0,0,0,.07); padding:1.8rem;
}
.card-title {
    font-size:.85rem; font-weight:700; color:#475569;
    text-transform:uppercase; letter-spacing:.05em;
    margin-bottom:1.2rem; padding-bottom:.6rem;
    border-bottom:2px solid #f1f5f9;
    display:flex; align-items:center; gap:.5rem;
}

/* ── Separador de secciones ─────────────────────────────────── */
.section-divider {
    margin:1.4rem 0 1.1rem;
    font-size:.78rem; font-weight:700; color:#94a3b8;
    text-transform:uppercase; letter-spacing:.06em;
    display:flex; align-items:center; gap:.6rem;
}
.section-divider::after {
    content:''; flex:1; height:1px; background:#f1f5f9;
}

/* ── Grids de campos ─────────────────────────────────────────── */
.form-row   { display:grid; grid-template-columns:1fr 1fr; gap:.9rem; }
.form-row-3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:.9rem; }
@media(max-width:560px) {
    .form-row, .form-row-3 { grid-template-columns:1fr; }
}

.form-group { margin-bottom:1rem; }
.form-group label {
    display:block; font-size:.82rem; font-weight:600;
    color:#475569; margin-bottom:.35rem;
}
.form-group input,
.form-group select,
.form-group textarea {
    width:100%; padding:.58rem .9rem;
    border:1.5px solid #e2e8f0; border-radius:9px;
    font-size:.9rem; outline:none; box-sizing:border-box;
    transition:border-color .2s; background:#fafafa; font-family:inherit;
}
.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus { border-color:#2563eb; background:#fff; }
.form-group textarea { resize:vertical; min-height:72px; }
.hint { font-size:.75rem; color:#94a3b8; margin-top:.28rem; }

/* ── Panel de lote ───────────────────────────────────────────── */
.lote-toggle {
    display:flex; align-items:center; gap:.75rem;
    padding:.75rem 1rem; border-radius:10px;
    background:#f8fafc; border:1.5px solid #e2e8f0;
    cursor:pointer; margin-bottom:1rem; user-select:none;
    transition:border-color .2s;
}
.lote-toggle:hover { border-color:#2563eb; }
.lote-toggle input[type=checkbox] { width:16px; height:16px; accent-color:#2563eb; cursor:pointer; }
.lote-toggle .toggle-label { font-size:.88rem; font-weight:600; color:#1e293b; }
.lote-toggle .toggle-sub   { font-size:.78rem; color:#64748b; margin-top:1px; }

.lote-panel {
    background:#f0f9ff; border:1.5px solid #bae6fd;
    border-radius:12px; padding:1.1rem 1.2rem;
    display:none; margin-bottom:1rem;
}
.lote-panel.visible { display:block; }

/* ── Panel de precios ────────────────────────────────────────── */
.precio-card {
    background:linear-gradient(135deg,#eff6ff,#f0fdf4);
    border:1.5px solid #bfdbfe; border-radius:12px;
    padding:1.1rem 1.2rem; margin-bottom:1rem;
}
.precio-card .precio-row {
    display:grid; grid-template-columns:1fr 1fr; gap:.9rem;
}
@media(max-width:420px) { .precio-card .precio-row { grid-template-columns:1fr; } }

/* Cálculo automático */
.calc-badge {
    display:inline-flex; align-items:center; gap:.35rem;
    font-size:.76rem; font-weight:600; color:#0369a1;
    background:#e0f2fe; padding:.25rem .65rem; border-radius:6px;
    margin-top:.4rem;
}
.calc-badge i { font-size:.85rem; }

/* ── Stock ───────────────────────────────────────────────────── */
.stock-hint {
    font-size:.76rem; color:#92400e;
    background:#fef9c3; padding:.25rem .6rem;
    border-radius:6px; display:inline-block; margin-top:.28rem;
}

/* ── Panel imagen ─────────────────────────────────────────────── */
.img-tabs { display:flex; border-bottom:2px solid #e2e8f0; margin-bottom:1rem; }
.img-tab {
    padding:.48rem 1rem; font-size:.85rem; font-weight:600;
    cursor:pointer; color:#94a3b8; border-bottom:2px solid transparent;
    margin-bottom:-2px; transition:all .2s; user-select:none;
}
.img-tab.active { color:#2563eb; border-bottom-color:#2563eb; }
.drop-zone {
    border:2px dashed #cbd5e1; border-radius:12px;
    padding:1.4rem 1rem; text-align:center; cursor:pointer;
    transition:all .2s; background:#f8fafc;
}
.drop-zone:hover, .drop-zone.dragover { border-color:#2563eb; background:#eff6ff; }
.drop-zone i { font-size:2rem; color:#94a3b8; display:block; margin-bottom:.4rem; }
.drop-zone p { font-size:.82rem; color:#64748b; margin:.2rem 0; }
.drop-zone .btn-browse {
    display:inline-block; margin-top:.5rem;
    background:#2563eb; color:#fff; padding:.32rem .9rem;
    border-radius:6px; font-size:.8rem; font-weight:600;
}
#fileInput { display:none; }
.img-preview-wrap { display:none; text-align:center; }
.img-preview-wrap img {
    max-width:100%; max-height:180px; border-radius:10px;
    object-fit:contain; border:1px solid #e2e8f0; background:#f8fafc;
}
.img-preview-name { font-size:.76rem; color:#64748b; margin-top:.4rem; word-break:break-all; }
.btn-quitar {
    background:#fee2e2; color:#991b1b; border:none;
    padding:.28rem .85rem; border-radius:6px; font-size:.78rem;
    font-weight:600; cursor:pointer; margin-top:.5rem;
}
#panelUrl { display:none; }

/* ── Acciones finales ─────────────────────────────────────────── */
.form-actions { display:flex; gap:.75rem; margin-top:1.4rem; flex-wrap:wrap; }
.btn-cancel {
    background:#f1f5f9; color:#475569; border:none;
    padding:.6rem 1.4rem; border-radius:9px; font-size:.9rem;
    font-weight:600; cursor:pointer; text-decoration:none;
    display:inline-flex; align-items:center;
}
.btn-cancel:hover { background:#e2e8f0; }
.btn-save {
    background:#2563eb; color:#fff; border:none;
    padding:.6rem 1.6rem; border-radius:9px; font-size:.9rem;
    font-weight:600; cursor:pointer; display:inline-flex;
    align-items:center; gap:.4rem; transition:background .2s;
}
.btn-save:hover { background:#1d4ed8; }
.btn-save.loading { opacity:.7; pointer-events:none; }
.alert-msg {
    font-size:.84rem; padding:.6rem .9rem;
    border-radius:8px; display:none; margin-top:.75rem;
}
.alert-error   { color:#dc2626; background:#fef2f2; border:1px solid #fecaca; }
.alert-success { color:#166534; background:#f0fdf4; border:1px solid #bbf7d0; }
</style>

<a href="gest.php" class="back-link">
    <i class="bi bi-arrow-left-circle"></i> Ir a gestionar medicinas
</a>

<div class="form-layout">

<!-- ══════════════════════════ COLUMNA PRINCIPAL ══════════════════════════ -->
<div>

    <!-- ── Tarjeta 1: Información básica ─────────────────────── -->
    <div class="form-card" style="margin-bottom:1.2rem">
        <div class="card-title"><i class="bi bi-capsule"></i> Información del producto</div>

        <div class="form-group">
            <label>Nombre <span style="color:#ef4444">*</span></label>
            <input type="text" id="nombre" placeholder="Ej: Paracetamol 500mg" maxlength="150">
        </div>
        <div class="form-group">
            <label>Descripción <span style="font-size:.75rem;color:#94a3b8">(opcional)</span></label>
            <textarea id="descripcion" placeholder="Indicaciones, presentación, principio activo, etc."></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Proveedor</label>
                <select id="proveedor">
                    <option value="">— Sin proveedor —</option>
                    <?php foreach ($listaProveedores as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Categoría</label>
                <select id="categoria_id">
                    <option value="">— Sin categoría —</option>
                    <?php foreach ($listaCategorias as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>Fecha de vencimiento <span style="font-size:.75rem;color:#94a3b8">(opcional)</span></label>
            <input type="date" id="vencimiento">
        </div>
    </div>

    <!-- ── Tarjeta 2: Estructura de presentación (lote) ──────── -->
    <div class="form-card" style="margin-bottom:1.2rem">
        <div class="card-title"><i class="bi bi-boxes"></i> Presentación del producto</div>

        <!-- Toggle: ¿tiene estructura de caja/tableta? -->
        <label class="lote-toggle" for="chkLote">
            <input type="checkbox" id="chkLote" onchange="toggleLote(this.checked)">
            <div>
                <div class="toggle-label">Este producto viene en cajas con subdivisiones</div>
                <div class="toggle-sub">Ej: caja → tabletas → pastillas / unidades sueltas</div>
            </div>
        </label>

        <!-- Panel expandible: estructura de la caja -->
        <div class="lote-panel" id="lotePanel">
            <p style="font-size:.82rem;color:#0369a1;margin:0 0 .9rem;font-weight:600;">
                <i class="bi bi-info-circle me-1"></i>
                Define cuántas subdivisiones tiene cada caja. Deja en blanco los niveles que no apliquen.
            </p>
            <div class="form-row">
                <div class="form-group">
                    <label>Tabletas / blísteres por caja</label>
                    <input type="number" id="tabletas_por_caja" min="1" placeholder="Ej: 10"
                           oninput="recalcular()">
                    <p class="hint">Cuántas tabletas o blísteres trae cada caja</p>
                </div>
                <div class="form-group">
                    <label>Unidades por tableta</label>
                    <input type="number" id="unidades_por_tableta" min="1" placeholder="Ej: 10"
                           oninput="recalcular()">
                    <p class="hint">Pastillas/cápsulas por tableta o blíster</p>
                </div>
            </div>

            <!-- Resumen visual -->
            <div id="resumenLote" style="display:none; background:#fff; border:1px solid #bae6fd;
                 border-radius:8px; padding:.75rem 1rem; font-size:.84rem; color:#0369a1;
                 margin-top:.25rem;">
            </div>
        </div>

        <!-- Stock -->
        <div class="section-divider"><i class="bi bi-box-seam"></i> Stock inicial</div>

        <!-- Fila visible siempre: stock mínimo -->
        <!-- Fila con cajas (solo con lote activo) -->
        <div id="stockConCajas" style="display:none">
            <div class="form-row-3">
                <div class="form-group">
                    <label>Cajas a ingresar <span style="color:#ef4444">*</span></label>
                    <input type="number" id="cajasIngreso" min="1" value="1" placeholder="Ej: 5"
                           oninput="recalcular()">
                    <p class="hint">Cantidad de cajas del primer ingreso</p>
                </div>
                <div class="form-group">
                    <label>Unidades por caja</label>
                    <input type="number" id="unidPorCajaDisplay" readonly tabindex="-1"
                           style="background:#f1f5f9;color:#64748b;cursor:default">
                    <p class="hint">Calculado de la estructura</p>
                </div>
                <div class="form-group">
                    <label>Stock total (unidades)</label>
                    <input type="number" id="stock" readonly tabindex="-1"
                           style="background:#f1f5f9;color:#2563eb;font-weight:700;cursor:default" value="0">
                    <p class="hint" id="hintStockUnidades" style="color:#2563eb;font-weight:600"></p>
                </div>
            </div>
        </div>

        <!-- Fila visible cuando NO hay lote: ingreso manual de unidades -->
        <div id="stockSinCajas">
            <div class="form-row">
                <div class="form-group">
                    <label>Stock inicial (unidades) <span style="color:#ef4444">*</span></label>
                    <input type="number" id="stockManual" min="0" value="0" oninput="sincStockManual()">
                    <p class="hint">Unidades disponibles al registrar</p>
                </div>
                <div class="form-group">
                    <label>Stock mínimo (unidades)</label>
                    <input type="number" id="stockMin" min="0" value="5" oninput="actualizarHintMin()">
                    <p class="stock-hint" id="hintStock">Alerta cuando baje de 5 unidades</p>
                </div>
            </div>
        </div>

        <!-- Stock mínimo (siempre visible cuando hay lote) -->
        <div id="stockMinConCajas" style="display:none">
            <div class="form-group">
                <label>Stock mínimo (unidades)</label>
                <input type="number" id="stockMinCajas" min="0" value="5" oninput="actualizarHintMin()">
                <p class="stock-hint" id="hintStockMin2">Alerta cuando baje de 5 unidades</p>
            </div>
        </div>
    </div>

    <!-- ── Tarjeta 3: Precios ─────────────────────────────────── -->
    <div class="form-card">
        <div class="card-title"><i class="bi bi-currency-dollar"></i> Precios</div>

        <div class="precio-card">
            <div class="precio-row">
                <div class="form-group" style="margin-bottom:0">
                    <label>Precio por unidad <span style="color:#ef4444">*</span></label>
                    <input type="number" id="precio" min="0" step="1" placeholder="Ej: 500"
                           oninput="recalcular()">
                    <p class="hint">Precio de venta de 1 pastilla / unidad mínima</p>
                </div>
                <div class="form-group" style="margin-bottom:0">
                    <label>Precio por caja</label>
                    <input type="number" id="precio_caja" min="0" step="1" placeholder="Se calcula o ingresa"
                           oninput="onPrecioCajaManual()">
                    <p class="hint">Si lo dejas vacío, se calcula automáticamente</p>
                </div>
            </div>

            <!-- Badge de cálculo automático -->
            <div id="calcBadge" style="margin-top:.75rem; display:none;">
                <span class="calc-badge">
                    <i class="bi bi-calculator"></i>
                    <span id="calcTexto"></span>
                </span>
            </div>
        </div>

        <div class="alert-msg alert-error"   id="formError"></div>
        <div class="alert-msg alert-success" id="formSuccess"></div>

        <div class="form-actions">
            <a href="gest.php" class="btn-cancel">Cancelar</a>
            <button class="btn-save" id="btnGuardar" onclick="guardarMedicina()">
                <i class="bi bi-plus-circle"></i> Guardar medicina
            </button>
        </div>
    </div>

</div><!-- /columna principal -->

<!-- ══════════════════════════ COLUMNA IMAGEN ══════════════════════════ -->
<div class="form-card">
    <div class="card-title">
        <i class="bi bi-image"></i> Imagen
        <span style="font-weight:400;text-transform:none;letter-spacing:0;color:#94a3b8;font-size:.78rem">(opcional)</span>
    </div>

    <div class="img-tabs">
        <div class="img-tab active" id="tabUpload" onclick="switchTab('upload')">
            <i class="bi bi-upload"></i> Archivo
        </div>
        <div class="img-tab" id="tabUrl" onclick="switchTab('url')">
            <i class="bi bi-link-45deg"></i> URL
        </div>
    </div>

    <div id="panelUpload">
        <div class="drop-zone" id="dropZone"
             onclick="document.getElementById('fileInput').click()"
             ondragover="onDragOver(event)"
             ondragleave="onDragLeave(event)"
             ondrop="onDrop(event)">
            <i class="bi bi-cloud-upload"></i>
            <p>Arrastra una imagen aquí</p>
            <p>o</p>
            <span class="btn-browse">Seleccionar archivo</span>
            <p class="hint" style="margin-top:.5rem">JPG, PNG, WEBP · máx 2 MB</p>
        </div>
        <input type="file" id="fileInput" accept="image/jpeg,image/png,image/webp,image/gif"
               onchange="onFileSelect(this.files[0])">
        <div class="img-preview-wrap" id="previewWrap">
            <img id="previewImg" src="" alt="Vista previa">
            <p class="img-preview-name" id="previewName"></p>
            <button class="btn-quitar" onclick="quitarArchivo()">
                <i class="bi bi-x-circle"></i> Quitar imagen
            </button>
        </div>
    </div>

    <div id="panelUrl">
        <div class="form-group">
            <label>URL de la imagen</label>
            <input type="url" id="imgUrl" placeholder="https://…" oninput="previewUrl()">
            <p class="hint">Pega el link directo a la imagen</p>
        </div>
        <div class="img-preview-wrap" id="previewUrlWrap">
            <img id="previewUrlImg" src="" alt="Vista previa URL"
                 onerror="this.parentElement.style.display='none'">
        </div>
    </div>
</div>

</div><!-- /form-layout -->

<script>
// ── Estado ────────────────────────────────────────────────────
let loteActivo       = false;
let precioCajaManual = false;

// ── Toggle lote ───────────────────────────────────────────────
function toggleLote(activo) {
    loteActivo = activo;
    document.getElementById('lotePanel').classList.toggle('visible', activo);
    document.getElementById('stockConCajas').style.display  = activo ? 'block' : 'none';
    document.getElementById('stockSinCajas').style.display  = activo ? 'none'  : 'block';
    document.getElementById('stockMinConCajas').style.display = activo ? 'block' : 'none';
    if (!activo) {
        document.getElementById('tabletas_por_caja').value    = '';
        document.getElementById('unidades_por_tableta').value = '';
        document.getElementById('resumenLote').style.display  = 'none';
        document.getElementById('stock').value = 0;
    }
    recalcular();
}

// ── Sincronizar stock manual (sin lote) ───────────────────────
function sincStockManual() {
    // nada extra por ahora — el valor se lee directamente al guardar
}

// ── Recalcular precios, stock y resumen ───────────────────────
function recalcular() {
    const tabPorCaja   = parseInt(document.getElementById('tabletas_por_caja').value)    || 0;
    const unidPorTab   = parseInt(document.getElementById('unidades_por_tableta').value)  || 0;
    const precioUnidad = parseFloat(document.getElementById('precio').value)              || 0;
    const cajas        = parseInt(document.getElementById('cajasIngreso')?.value)         || 0;

    // Unidades por caja según estructura
    const unidPorCaja = tabPorCaja && unidPorTab ? tabPorCaja * unidPorTab
                      : tabPorCaja ? tabPorCaja : 0;

    // ── Actualizar campo "Unidades por caja" (display) ────────
    const upcd = document.getElementById('unidPorCajaDisplay');
    if (upcd) upcd.value = unidPorCaja || '';

    // ── Calcular stock total en unidades ──────────────────────
    if (loteActivo && unidPorCaja > 0 && cajas > 0) {
        const stockTotal = cajas * unidPorCaja;
        document.getElementById('stock').value = stockTotal;
        const hintU = document.getElementById('hintStockUnidades');
        if (hintU) hintU.textContent =
            `${cajas} caja${cajas > 1 ? 's' : ''} × ${unidPorCaja} u = ${stockTotal} unidades`;
    } else if (loteActivo) {
        document.getElementById('stock').value = 0;
        const hintU = document.getElementById('hintStockUnidades');
        if (hintU) hintU.textContent = '';
    }

    // ── Resumen visual del lote ───────────────────────────────
    const resumen = document.getElementById('resumenLote');
    if (loteActivo && tabPorCaja > 0) {
        let txt = `📦 1 caja → ${tabPorCaja} tableta${tabPorCaja > 1 ? 's' : ''}`;
        if (unidPorTab > 0) txt += ` → ${unidPorTab} u c/u <strong>(${unidPorCaja} u/caja)</strong>`;
        resumen.innerHTML = txt;
        resumen.style.display = 'block';
    } else {
        resumen.style.display = 'none';
    }

    // ── Auto-calcular precio de caja ──────────────────────────
    if (!precioCajaManual && loteActivo && unidPorCaja > 0 && precioUnidad > 0) {
        const precioCajaCalc = precioUnidad * unidPorCaja;
        document.getElementById('precio_caja').value = precioCajaCalc.toFixed(0);
        document.getElementById('calcBadge').style.display = 'block';
        document.getElementById('calcTexto').textContent =
            `${formatCOP(precioUnidad)} × ${unidPorCaja} u = ${formatCOP(precioCajaCalc)}`;
    } else if (!loteActivo || !unidPorCaja) {
        document.getElementById('calcBadge').style.display = 'none';
    }
}

function onPrecioCajaManual() {
    precioCajaManual = true;
    document.getElementById('calcBadge').style.display = 'none';
}

function actualizarHintMin() {
    const id = loteActivo ? 'stockMinCajas' : 'stockMin';
    const hintId = loteActivo ? 'hintStockMin2' : 'hintStock';
    const v = parseInt(document.getElementById(id)?.value) || 0;
    const el = document.getElementById(hintId);
    if (el) el.textContent = `Alerta cuando el stock baje de ${v} unidad${v === 1 ? '' : 'es'}`;
}

function formatCOP(n) {
    return new Intl.NumberFormat('es-CO', { style:'currency', currency:'COP', minimumFractionDigits:0 }).format(n);
}

// ── Tabs imagen ───────────────────────────────────────────────
let modoImg = 'upload';
function switchTab(modo) {
    modoImg = modo;
    document.getElementById('tabUpload').classList.toggle('active', modo === 'upload');
    document.getElementById('tabUrl').classList.toggle('active', modo === 'url');
    document.getElementById('panelUpload').style.display = modo === 'upload' ? 'block' : 'none';
    document.getElementById('panelUrl').style.display    = modo === 'url'    ? 'block' : 'none';
}

// ── Drag & drop ───────────────────────────────────────────────
function onDragOver(e) { e.preventDefault(); document.getElementById('dropZone').classList.add('dragover'); }
function onDragLeave()  { document.getElementById('dropZone').classList.remove('dragover'); }
function onDrop(e) {
    e.preventDefault();
    document.getElementById('dropZone').classList.remove('dragover');
    const f = e.dataTransfer.files[0];
    if (f) onFileSelect(f);
}
function onFileSelect(file) {
    if (!file) return;
    if (!file.type.startsWith('image/')) { alert('Solo se permiten imágenes.'); return; }
    if (file.size > 2 * 1024 * 1024)    { alert('La imagen no puede superar 2 MB.'); return; }
    const dt = new DataTransfer();
    dt.items.add(file);
    document.getElementById('fileInput').files = dt.files;
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('previewImg').src    = e.target.result;
        document.getElementById('previewName').textContent = file.name;
        document.getElementById('dropZone').style.display   = 'none';
        document.getElementById('previewWrap').style.display = 'block';
    };
    reader.readAsDataURL(file);
}
function quitarArchivo() {
    document.getElementById('fileInput').value          = '';
    document.getElementById('previewWrap').style.display = 'none';
    document.getElementById('dropZone').style.display    = 'block';
    document.getElementById('previewImg').src            = '';
}
function previewUrl() {
    const url  = document.getElementById('imgUrl').value.trim();
    const wrap = document.getElementById('previewUrlWrap');
    if (url) { document.getElementById('previewUrlImg').src = url; wrap.style.display = 'block'; }
    else       { wrap.style.display = 'none'; }
}

// ── Guardar ───────────────────────────────────────────────────
async function guardarMedicina() {
    const btn   = document.getElementById('btnGuardar');
    const errEl = document.getElementById('formError');
    const okEl  = document.getElementById('formSuccess');
    errEl.style.display = 'none';
    okEl.style.display  = 'none';

    const nombre = document.getElementById('nombre').value.trim();
    const precio = document.getElementById('precio').value;

    if (!nombre) {
        errEl.textContent = 'El nombre es obligatorio.';
        errEl.style.display = 'block'; return;
    }
    if (precio === '' || isNaN(precio) || parseFloat(precio) < 0) {
        errEl.textContent = 'El precio por unidad es obligatorio y debe ser un número válido.';
        errEl.style.display = 'block'; return;
    }

    const tabPorCaja = document.getElementById('tabletas_por_caja').value;
    const unidPorTab = document.getElementById('unidades_por_tableta').value;
    const cajas      = document.getElementById('cajasIngreso')?.value || '';

    if (loteActivo && !tabPorCaja) {
        errEl.textContent = 'Debes indicar cuántas tabletas trae cada caja.';
        errEl.style.display = 'block'; return;
    }
    if (loteActivo && cajas && parseInt(cajas) < 1) {
        errEl.textContent = 'La cantidad de cajas debe ser mayor a 0.';
        errEl.style.display = 'block'; return;
    }

    // Stock final: calculado si hay lote, manual si no
    const stockFinal = loteActivo
        ? parseInt(document.getElementById('stock').value) || 0
        : parseInt(document.getElementById('stockManual').value) || 0;

    const stockMinFinal = loteActivo
        ? parseInt(document.getElementById('stockMinCajas').value) || 5
        : parseInt(document.getElementById('stockMin').value) || 5;

    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Guardando…';
    btn.classList.add('loading');

    const fd = new FormData();
    fd.append('nombre',               nombre);
    fd.append('descripcion',          document.getElementById('descripcion').value.trim());
    fd.append('categoria_id',         document.getElementById('categoria_id').value);
    fd.append('proveedor_id',         document.getElementById('proveedor').value);
    fd.append('precio',               precio);
    fd.append('precio_caja',          document.getElementById('precio_caja').value || '');
    fd.append('tabletas_por_caja',    loteActivo ? (tabPorCaja || '') : '');
    fd.append('unidades_por_tableta', loteActivo ? (unidPorTab || '') : '');
    fd.append('cajas_ingreso',        loteActivo ? (cajas || '') : '');  // para registrar la entrada
    fd.append('stock',                stockFinal);
    fd.append('stock_minimo',         stockMinFinal);
    fd.append('fecha_vencimiento',    document.getElementById('vencimiento').value);

    if (modoImg === 'upload') {
        const file = document.getElementById('fileInput').files[0];
        if (file) fd.append('imagen', file);
    } else {
        const url = document.getElementById('imgUrl').value.trim();
        if (url) fd.append('imagen_url', url);
    }

    try {
        const res  = await fetch('../../api/medicinas/agregar.php', { method:'POST', body:fd });
        const data = await res.json();
        if (data.success) {
            okEl.textContent = '✓ Medicina guardada correctamente. Redirigiendo…';
            okEl.style.display = 'block';
            setTimeout(() => window.location.href = 'gest.php', 1500);
        } else {
            errEl.textContent = data.error || 'Error al guardar.';
            errEl.style.display = 'block';
        }
    } catch {
        errEl.textContent = 'No se pudo conectar con el servidor.';
        errEl.style.display = 'block';
    }

    btn.innerHTML = '<i class="bi bi-plus-circle"></i> Guardar medicina';
    btn.classList.remove('loading');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
