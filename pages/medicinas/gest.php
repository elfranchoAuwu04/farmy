<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../config/database.php';

$esAdmin = esAdmin();

$pageTitle    = 'Gestionar Medicinas';
$pageSubtitle = 'Inventario completo de productos';

require_once __DIR__ . '/../../includes/header.php';

?>

<style>
/* ── Layout ─────────────────────────────────────────────── */
.toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-bottom: 1.25rem;
}
.toolbar-left  { display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center; }
.toolbar-right { display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center; }

/* ── Buscador ───────────────────────────────────────────── */
.search-wrap {
    position: relative;
}
.search-wrap i {
    position: absolute;
    left: 0.75rem;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 0.9rem;
    pointer-events: none;
}
.search-wrap input {
    padding: 0.5rem 0.9rem 0.5rem 2.2rem;
    border: 1.5px solid #e2e8f0;
    border-radius: 8px;
    font-size: 0.88rem;
    outline: none;
    width: 260px;
    transition: border-color 0.2s;
    background: #fff;
}
.search-wrap input:focus { border-color: #2563eb; }

/* Filtro estado */
select.filtro {
    padding: 0.5rem 0.8rem;
    border: 1.5px solid #e2e8f0;
    border-radius: 8px;
    font-size: 0.88rem;
    outline: none;
    background: #fff;
    cursor: pointer;
    transition: border-color 0.2s;
}
select.filtro:focus { border-color: #2563eb; }

/* ── Botón agregar ──────────────────────────────────────── */
.btn-add {
    background: #2563eb;
    color: #fff;
    border: none;
    padding: 0.5rem 1.15rem;
    border-radius: 8px;
    font-size: 0.88rem;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    transition: background 0.2s;
}
.btn-add:hover { background: #1d4ed8; color: #fff; }

/* ── Tarjeta tabla ──────────────────────────────────────── */
.table-card {
    background: #fff;
    border-radius: 14px;
    box-shadow: 0 2px 14px rgba(0,0,0,0.07);
    overflow: hidden;
}
.table-responsive { overflow-x: auto; }

table { width: 100%; border-collapse: collapse; min-width: 780px; }
thead { background: #f1f5f9; }
thead th {
    padding: 0.82rem 1rem;
    text-align: center;
    font-size: 0.75rem;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    white-space: nowrap;
}
thead th.sortable { cursor: pointer; user-select: none; }
thead th.sortable:hover { color: #1e293b; }
thead th.sorted-asc  { color: #2563eb; }
thead th.sorted-desc { color: #2563eb; }

tbody tr {
    border-bottom: 1px solid #f1f5f9;
    transition: background 0.15s;
}
tbody tr:last-child { border-bottom: none; }
tbody tr:hover { background: #f8fafc; }
tbody td {
    padding: 0.82rem 1rem;
    font-size: 0.88rem;
    color: #1e293b;
    vertical-align: middle;
    text-align: center;
}

/* Thumbnail medicina */
.med-thumb {
    width: 42px;
    height: 42px;
    border-radius: 8px;
    object-fit: cover;
    border: 1.5px solid #e2e8f0;
    background: #f8fafc;
    cursor: pointer;
    transition: transform 0.15s, box-shadow 0.15s;
}
.med-thumb:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}
.no-img {
    width: 42px;
    height: 42px;
    border-radius: 8px;
    background: #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #cbd5e1;
    font-size: 1.2rem;
}

/* Nombre medicina */
.med-name { font-weight: 600; color: #0f172a; }
.med-desc { font-size: 0.76rem; color: #94a3b8; margin-top: 1px; }

/* Badges */
.badge {
    display: inline-block;
    padding: 0.22rem 0.7rem;
    border-radius: 20px;
    font-size: 0.73rem;
    font-weight: 700;
}
.badge-cat      { background: #ede9fe; color: #6d28d9; }
.badge-ok       { background: #dcfce7; color: #166534; }
.badge-low      { background: #fef9c3; color: #92400e; }
.badge-expired  { background: #fee2e2; color: #991b1b; }
.badge-soon     { background: #ffedd5; color: #9a3412; }

/* ── Acciones ───────────────────────────────────────────── */
.acciones { display: flex; gap: 0.35rem; }
.btn-acc {
    border: none;
    padding: 0.32rem 0.65rem;
    border-radius: 6px;
    font-size: 0.78rem;
    cursor: pointer;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.28rem;
    transition: opacity 0.15s;
    white-space: nowrap;
}
.btn-acc:hover { opacity: 0.82; }
.btn-ver    { background: #e0f2fe; color: #0369a1; }
.btn-editar { background: #f0fdf4; color: #166534; }
.btn-borrar { background: #fee2e2; color: #991b1b; }

/* Empty state */
.empty-state {
    text-align: center;
    padding: 3.5rem 1rem;
    color: #94a3b8;
}
.empty-state i { font-size: 2.8rem; display: block; margin-bottom: 0.6rem; }

/* ── Stats summary ──────────────────────────────────────── */
.summary-bar {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    margin-bottom: 1.25rem;
}
.summary-chip {
    background: #fff;
    border-radius: 10px;
    padding: 0.6rem 1rem;
    box-shadow: 0 1px 6px rgba(0,0,0,0.07);
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.83rem;
    font-weight: 600;
    color: #475569;
    flex: 1;
    min-width: 130px;
}
.summary-chip i { font-size: 1.1rem; }
.chip-total   i { color: #2563eb; }
.chip-low     i { color: #f59e0b; }
.chip-expired i { color: #ef4444; }
.chip-soon    i { color: #f97316; }
.chip-num {
    font-size: 1.1rem;
    font-weight: 700;
    color: #0f172a;
    margin-left: auto;
}

/* ── Toast ──────────────────────────────────────────────── */
#toast {
    position: fixed;
    bottom: 1.5rem;
    right: 1.5rem;
    background: #1e293b;
    color: #fff;
    padding: 0.75rem 1.2rem;
    border-radius: 10px;
    font-size: 0.88rem;
    box-shadow: 0 4px 20px rgba(0,0,0,0.2);
    z-index: 9999;
    opacity: 0;
    transform: translateY(12px);
    transition: opacity 0.3s, transform 0.3s;
    pointer-events: none;
}
#toast.show { opacity: 1; transform: translateY(0); }
#toast.success { border-left: 4px solid #22c55e; }
#toast.error   { border-left: 4px solid #ef4444; }

/* ── Modal base ─────────────────────────────────────────── */
.modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.55);
    z-index: 3000;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(2px);
}
.modal-overlay.open { display: flex; }
.modal-box {
    background: #fff;
    border-radius: 18px;
    padding: 2rem;
    width: 100%;
    box-shadow: 0 12px 48px rgba(0,0,0,0.22);
    position: relative;
    animation: popIn 0.22s ease;
    display: flex;
    flex-direction: column;
}

/* FIX: modal scrollable */
#modalEditar .modal-box {
    max-height: 90vh;      /* nunca más alto que la pantalla */
    overflow-y: auto;      /* scroll vertical */
}

/* Opcional: mejor UX */
#modalEditar .modal-box::-webkit-scrollbar {
    width: 6px;
}
#modalEditar .modal-box::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 6px;
}




@keyframes popIn {
    from { transform: scale(0.95); opacity: 0; }
    to   { transform: scale(1);    opacity: 1; }
}
.modal-close {
    position: absolute;
    top: 1rem;
    right: 1rem;
    background: #f1f5f9;
    border: none;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    font-size: 1.1rem;
    cursor: pointer;
    color: #64748b;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.15s;
}
.modal-close:hover { background: #e2e8f0; }
.modal-title {
    margin: 0 0 1.4rem;
    font-size: 1.05rem;
    font-weight: 700;
    color: #0f172a;
    display: flex;
    align-items: center;
    gap: 0.5rem;
  
    top: 0;
    
    z-index: 2;
    padding-bottom: 0.5rem;
}

/* ── Modal ver imagen ───────────────────────────────────── */
#modalImg .modal-box {
    max-width: 520px;
    text-align: center;
}
.img-full {
    max-width: 100%;
    max-height: 400px;
    border-radius: 12px;
    object-fit: contain;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
}
.img-caption {
    margin-top: 0.75rem;
    font-size: 0.85rem;
    color: #64748b;
    font-weight: 500;
}

/* ── Modal editar ───────────────────────────────────────── */
#modalEditar .modal-box { max-width: 600px; }
.form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 0.9rem; }
@media (max-width: 480px) { .form-row-2 { grid-template-columns: 1fr; } }
.fg { margin-bottom: 0.95rem; }
.fg label {
    display: block;
    font-size: 0.8rem;
    font-weight: 600;
    color: #475569;
    margin-bottom: 0.32rem;
}
.fg input,
.fg select,
.fg textarea {
    width: 100%;
    padding: 0.55rem 0.9rem;
    border: 1.5px solid #e2e8f0;
    border-radius: 8px;
    font-size: 0.88rem;
    outline: none;
    box-sizing: border-box;
    transition: border-color 0.2s;
    background: #fafafa;
    font-family: inherit;
}
.fg input:focus,
.fg select:focus,
.fg textarea:focus { border-color: #2563eb; background: #fff; }
.fg textarea { resize: vertical; min-height: 64px; }
.modal-footer {
    display: flex;
    gap: 0.75rem;
    justify-content: flex-end;
    margin-top: 1.4rem;
    padding-top: 1.1rem;
    border-top: 1px solid #f1f5f9;
}
.btn-cancel-m {
    background: #f1f5f9;
    color: #475569;
    border: none;
    padding: 0.55rem 1.2rem;
    border-radius: 8px;
    font-size: 0.88rem;
    font-weight: 600;
    cursor: pointer;
}
.btn-save-m {
    background: #2563eb;
    color: #fff;
    border: none;
    padding: 0.55rem 1.4rem;
    border-radius: 8px;
    font-size: 0.88rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.2s;
}
.btn-save-m:hover { background: #1d4ed8; }
.btn-save-m.loading { opacity: 0.7; pointer-events: none; }
.modal-error {
    color: #dc2626;
    font-size: 0.81rem;
    margin-top: 0.5rem;
    display: none;
}

/* Stock badge inline */
.stock-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    font-size: 0.82rem;
    font-weight: 600;
}

/* Responsive table font */
@media (max-width: 640px) {
    .summary-bar { gap: 0.6rem; }
    .summary-chip { min-width: 110px; font-size: 0.78rem; }
}
</style>

<!-- ── Barra de resumen ──────────────────────────────────────── -->
<div class="summary-bar" id="summaryBar">
    <div class="summary-chip chip-total">
        <i class="bi bi-capsule"></i> Total
        <span class="chip-num" id="cntTotal">—</span>
    </div>
    <div class="summary-chip chip-low">
        <i class="bi bi-box-seam"></i> Stock bajo
        <span class="chip-num" id="cntLow">—</span>
    </div>
    <div class="summary-chip chip-expired">
        <i class="bi bi-exclamation-octagon"></i> Vencidas
        <span class="chip-num" id="cntExpired">—</span>
    </div>
    <div class="summary-chip chip-soon">
        <i class="bi bi-clock-history"></i> Por vencer
        <span class="chip-num" id="cntSoon">—</span>
    </div>
</div>

<!-- ── Toolbar ───────────────────────────────────────────────── -->
<div class="toolbar">
    <div class="toolbar-left">
        <div class="search-wrap">
            <i class="bi bi-search"></i>
            <input type="text" id="buscar" placeholder="Buscar medicina, categoría, proveedor…">
        </div>
        <select class="filtro" id="filtroEstado">
            <option value="">Todos los estados</option>
            <option value="ok">Stock OK</option>
            <option value="low">Stock bajo</option>
            <option value="expired">Vencidas</option>
            <option value="soon">Por vencer (30d)</option>
        </select>
    </div>
    <div class="toolbar-right">
        <?php if ($esAdmin): ?>
            <a href="agg.php" class="btn-add">
                <i class="bi bi-plus-circle"></i> Agregar medicina
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- ── Tabla ─────────────────────────────────────────────────── -->
<div class="table-card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th style="width:52px">Img</th>
                    <th class="sortable" data-col="nombre">Nombre <i class="bi bi-arrow-down-up ms-1" style="font-size:0.7rem"></i></th>
                    <th class="sortable" data-col="categoria">Categoría <i class="bi bi-arrow-down-up ms-1" style="font-size:0.7rem"></i></th>
                    <th class="sortable" data-col="precio">Precio <i class="bi bi-arrow-down-up ms-1" style="font-size:0.7rem"></i></th>
                    <th class="sortable" data-col="proveedor">Proveedor <i class="bi bi-arrow-down-up ms-1" style="font-size:0.7rem"></i></th>
                    <th class="sortable" data-col="stock">Stock <i class="bi bi-arrow-down-up ms-1" style="font-size:0.7rem"></i></th>
                    <th class="sortable" data-col="fecha_vencimiento">Vencimiento <i class="bi bi-arrow-down-up ms-1" style="font-size:0.7rem"></i></th>
                    
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody id="tbodyMed">
                <tr><td colspan="8" style="text-align:center;padding:2.5rem;color:#94a3b8">Cargando inventario…</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- ────────────── MODAL VER IMAGEN ──────────────────────────── -->
<div class="modal-overlay" id="modalImg">
    <div class="modal-box">
        <button class="modal-close" onclick="cerrarModal('modalImg')">&times;</button>
        <p class="modal-title"><i class="bi bi-image"></i> <span id="imgMedNombre"></span></p>
        <img id="imgFullSrc" class="img-full" src="" alt="Imagen medicina">
        <p class="img-caption" id="imgCaption"></p>
    </div>
</div>

<!-- ────────────── MODAL EDITAR ──────────────────────────────── -->
<?php if ($esAdmin): ?>
<div class="modal-overlay" id="modalEditar">
    <div class="modal-box">
        <button class="modal-close" onclick="cerrarModal('modalEditar')">&times;</button>
        <p class="modal-title"><i class="bi bi-pencil-square text-primary"></i> Editar Medicina</p>
        <input type="hidden" id="editId">

        <!-- Información básica -->
        <div class="fg">
            <label>Nombre <span style="color:#ef4444">*</span></label>
            <input type="text" id="editNombre" maxlength="150">
        </div>
        <div class="fg">
            <label>Descripción</label>
            <textarea id="editDesc" rows="2"></textarea>
        </div>
        <div class="form-row-2">
            <div class="fg">
                <label>Categoría</label>
                <select id="editCat"></select>
            </div>
            <div class="fg">
                <label>Proveedor</label>
                <select id="editProv"></select>
            </div>
        </div>
        <div class="fg">
            <label>Fecha de vencimiento</label>
            <input type="date" id="editVenc">
        </div>

        <!-- Presentación / lote -->
        <p style="font-size:.78rem;font-weight:700;color:#94a3b8;text-transform:uppercase;
                  letter-spacing:.05em;margin:1rem 0 .6rem;display:flex;align-items:center;gap:.5rem;">
            <i class="bi bi-boxes"></i> Presentación por lote
        </p>
        <label style="display:flex;align-items:center;gap:.6rem;font-size:.85rem;font-weight:600;
                      color:#1e293b;cursor:pointer;margin-bottom:.7rem;">
            <input type="checkbox" id="editChkLote" style="width:15px;height:15px;accent-color:#2563eb;"
                   onchange="editToggleLote(this.checked)">
            Viene en cajas con tabletas/unidades
        </label>
        <div id="editLotePanel" style="display:none; background:#f0f9ff; border:1.5px solid #bae6fd;
             border-radius:10px; padding:.9rem 1rem; margin-bottom:.8rem;">
            <div class="form-row-2">
                <div class="fg" style="margin-bottom:.6rem">
                    <label>Tabletas / blísteres por caja</label>
                    <input type="number" id="editTabPorCaja" min="1" placeholder="Ej: 10"
                           oninput="editRecalcular()">
                </div>
                <div class="fg" style="margin-bottom:.6rem">
                    <label>Unidades por tableta</label>
                    <input type="number" id="editUnidPorTab" min="1" placeholder="Ej: 10"
                           oninput="editRecalcular()">
                </div>
            </div>
            <div id="editResumenLote" style="font-size:.82rem;color:#0369a1;font-weight:500;margin-top:.2rem;"></div>
        </div>

        <!-- Precios -->
        <p style="font-size:.78rem;font-weight:700;color:#94a3b8;text-transform:uppercase;
                  letter-spacing:.05em;margin:.8rem 0 .6rem;display:flex;align-items:center;gap:.5rem;">
            <i class="bi bi-currency-dollar"></i> Precios
        </p>
        <div class="form-row-2">
            <div class="fg">
                <label>Precio por unidad <span style="color:#ef4444">*</span></label>
                <input type="number" id="editPrecio" min="0" step="1" placeholder="Ej: 500"
                       oninput="editRecalcular()">
            </div>
            <div class="fg">
                <label>Precio por caja</label>
                <input type="number" id="editPrecioCaja" min="0" step="1" placeholder="Calculado o manual"
                       oninput="editPrecioCajaManual = true">
            </div>
        </div>
        <div id="editCalcBadge" style="display:none;margin-top:-.3rem;margin-bottom:.7rem;">
            <span style="display:inline-flex;align-items:center;gap:.35rem;font-size:.76rem;
                  font-weight:600;color:#0369a1;background:#e0f2fe;padding:.22rem .65rem;border-radius:6px;">
                <i class="bi bi-calculator"></i>
                <span id="editCalcTexto"></span>
            </span>
        </div>

        <!-- Stock -->
        <div class="form-row-2">
            <div class="fg">
                <label>Stock (unidades)</label>
                <input type="number" id="editStock" min="0" oninput="editRecalcular()">
                <small id="editHintStock" style="color:#64748b;font-size:.75rem;margin-top:.2rem;display:block;"></small>
            </div>
            <div class="fg">
                <label>Stock mínimo (unidades)</label>
                <input type="number" id="editStockMin" min="0">
            </div>
        </div>

        <!-- Imagen -->
        <div class="fg">
            <label>Imagen actual</label>
            <div id="editImgActual" style="margin-bottom:0.5rem"></div>
            <label style="margin-top:0.4rem">Reemplazar imagen (archivo)</label>
            <input type="file" id="editImgFile" accept="image/jpeg,image/png,image/webp,image/gif"
                   style="background:#fafafa;padding:0.4rem">
            <label style="margin-top:0.5rem">— o URL</label>
            <input type="url" id="editImgUrl" placeholder="https://…">
        </div>

        <p class="modal-error" id="editError"></p>
        <div class="modal-footer">
            <button class="btn-cancel-m" onclick="cerrarModal('modalEditar')">Cancelar</button>
            <button class="btn-save-m" id="btnSaveEdit" onclick="guardarEdicion()">
                <i class="bi bi-check-circle"></i> Guardar cambios
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<div id="toast"></div>

<script>
    // ── Estado global ─────────────────────────────────────────────
    let medicinas   = [];
    let sortCol     = 'nombre';
    let sortDir     = 'asc';
    const esAdmin   = <?= $esAdmin ? 'true' : 'false' ?>;

    // Formateador de moneda para Colombia (COP)
    const formatoMoneda = new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 0
    });

    // ── Cargar datos ──────────────────────────────────────────────
    async function cargarMedicinas() {
        try {
            const res  = await fetch('../../api/medicinas/listar.php');
            const data = await res.json();
            medicinas  = data.medicinas ?? [];
            actualizarResumen(medicinas);
            renderTabla(filtrar());
        } catch {
            document.getElementById('tbodyMed').innerHTML =
                '<tr><td colspan="8"><div class="empty-state"><i class="bi bi-exclamation-circle"></i> Error al cargar el inventario.</div></td></tr>';
        }
    }

    // ── Cargar opciones para selectores en modal editar ───────────
    let opcionesCargadas = false;
    let opcionesData = { categorias: [], proveedores: [] };

    async function cargarOpciones() {
        if (opcionesCargadas) return;
        try {
            const res  = await fetch('../../api/medicinas/opciones.php');
            const data = await res.json();
            opcionesData = data;
            opcionesCargadas = true;
        } catch { /* silencioso */ }
    }

    function poblarSelects(catId, provId) {
        const selCat  = document.getElementById('editCat');
        const selProv = document.getElementById('editProv');
        selCat.innerHTML  = '<option value="">— Sin categoría —</option>';
        selProv.innerHTML = '<option value="">— Sin proveedor —</option>';
        (opcionesData.categorias  || []).forEach(c => {
            selCat.innerHTML += `<option value="${c.id}" ${c.id == catId ? 'selected' : ''}>${esc(c.nombre)}</option>`;
        });
        (opcionesData.proveedores || []).forEach(p => {
            selProv.innerHTML += `<option value="${p.id}" ${p.id == provId ? 'selected' : ''}>${esc(p.nombre)}</option>`;
        });
    }

    // ── Resumen de chips ──────────────────────────────────────────
    function actualizarResumen(lista) {
        const hoy  = new Date(); hoy.setHours(0,0,0,0);
        const d30  = new Date(hoy); d30.setDate(d30.getDate() + 30);
        let low = 0, expired = 0, soon = 0;
        lista.forEach(m => {
            if (parseInt(m.stock) <= parseInt(m.stock_minimo)) low++;
            if (m.fecha_vencimiento) {
                const v = new Date(m.fecha_vencimiento);
                if (v < hoy) expired++;
                else if (v <= d30) soon++;
            }
        });
        document.getElementById('cntTotal').textContent   = lista.length;
        document.getElementById('cntLow').textContent     = low;
        document.getElementById('cntExpired').textContent = expired;
        document.getElementById('cntSoon').textContent    = soon;
    }

    // ── Filtrar ───────────────────────────────────────────────────
    function filtrar() {
        const q      = document.getElementById('buscar').value.toLowerCase();
        const estado = document.getElementById('filtroEstado').value;
        const hoy    = new Date(); hoy.setHours(0,0,0,0);
        const d30    = new Date(hoy); d30.setDate(d30.getDate() + 30);

        return medicinas.filter(m => {
            const coincide = !q
                || m.nombre.toLowerCase().includes(q)
                || (m.categoria  || '').toLowerCase().includes(q)
                || (m.proveedor  || '').toLowerCase().includes(q)
                || (m.descripcion || '').toLowerCase().includes(q);
            if (!coincide) return false;

            if (estado) {
                const vOk = m.fecha_vencimiento ? new Date(m.fecha_vencimiento) : null;
                const stockBajo = parseInt(m.stock) <= parseInt(m.stock_minimo);
                if (estado === 'ok'      && (stockBajo || (vOk && vOk < hoy)))  return false;
                if (estado === 'low'     && !stockBajo)  return false;
                if (estado === 'expired' && !(vOk && vOk < hoy)) return false;
                if (estado === 'soon'    && !(vOk && vOk >= hoy && vOk <= d30)) return false;
            }
            return true;
        });
    }

    // ── Ordenar ───────────────────────────────────────────────────
    function ordenar(lista) {
        return [...lista].sort((a, b) => {
            let va = a[sortCol] ?? '';
            let vb = b[sortCol] ?? '';
            if (sortCol === 'precio' || sortCol === 'stock') {
                va = parseFloat(va) || 0;
                vb = parseFloat(vb) || 0;
            } else {
                va = String(va).toLowerCase();
                vb = String(vb).toLowerCase();
            }
            if (va < vb) return sortDir === 'asc' ? -1 :  1;
            if (va > vb) return sortDir === 'asc' ?  1 : -1;
            return 0;
        });
    }

    // ── Renderizar tabla ──────────────────────────────────────────
    function renderTabla(lista) {
        const tbody = document.getElementById('tbodyMed');
        const sorted = ordenar(lista);

        if (!sorted.length) {
            tbody.innerHTML = `<tr><td colspan="8">
                <div class="empty-state">
                    <i class="bi bi-capsule"></i>
                    No se encontraron medicinas con esos filtros.
                </div>
            </td></tr>`;
            return;
        }

        const hoy = new Date(); hoy.setHours(0,0,0,0);
        const d30 = new Date(hoy); d30.setDate(d30.getDate() + 30);

        tbody.innerHTML = sorted.map(m => {
            // Imagen
            let imgHtml;
            if (m.imagen) {
                const src = m.imagen.startsWith('http')
                    ? esc(m.imagen)
                    : `../../uploads/medicinas/${esc(m.imagen)}`;
                imgHtml = `<img class="med-thumb" src="${src}" alt="${esc(m.nombre)}"
                                onclick="verImagen(${m.id})" title="Ver imagen">`;
            } else {
                imgHtml = `<div class="no-img"><i class="bi bi-image"></i></div>`;
            }

            // Categoría
            const catHtml = m.categoria
                ? `<span class="badge badge-cat">${esc(m.categoria)}</span>`
                : `<span style="color:#cbd5e1;font-size:0.8rem">—</span>`;

            // Proveedor
            const provHtml = m.proveedor
                ? esc(m.proveedor)
                : `<span style="color:#cbd5e1;font-size:0.8rem">—</span>`;

            // Stock
            const stockBajo = parseInt(m.stock) <= parseInt(m.stock_minimo);
            const stockClass = stockBajo ? 'badge-low' : 'badge-ok';
            const stockIcon  = stockBajo ? 'bi-exclamation-triangle' : 'bi-check-circle';
            const stockHtml  = `<span class="stock-badge">
                <i class="bi ${stockIcon}"></i>
                <span class="badge ${stockClass}">${m.stock}</span>
            </span>`;

            // Vencimiento
            let vencHtml = `<span style="color:#cbd5e1;font-size:0.8rem">—</span>`;
            if (m.fecha_vencimiento) {
                const v = new Date(m.fecha_vencimiento);
                const fmt = v.toLocaleDateString('es-CO', { day: '2-digit', month: 'short', year: 'numeric' });
                if (v < hoy) {
                    vencHtml = `<span class="badge badge-expired"><i class="bi bi-x-circle me-1"></i>${fmt}</span>`;
                } else if (v <= d30) {
                    vencHtml = `<span class="badge badge-soon"><i class="bi bi-clock me-1"></i>${fmt}</span>`;
                } else {
                    vencHtml = `<span style="font-size:0.83rem;color:#475569">${fmt}</span>`;
                }
            }

            // Acciones
            let accionesHtml = `
                <button class="btn-acc btn-ver" onclick="verImagen(${m.id})" title="Ver imagen">
                    <i class="bi bi-eye"></i> Ver
                </button>`;
            if (esAdmin) {
                accionesHtml += `
                <button class="btn-acc btn-editar" onclick="abrirEditar(${m.id})">
                    <i class="bi bi-pencil"></i> Editar
                </button>
                <button class="btn-acc btn-borrar" onclick="eliminar(${m.id}, '${esc(m.nombre).replace(/'/g,'&#39;')}')">
                    <i class="bi bi-trash3"></i>
                </button>`;
            }

            // Precio formateado a COP
            const precioFormateado = formatoMoneda.format(m.precio);
            let precioHtml = `<strong>${precioFormateado}</strong>
                <div style="font-size:.71rem;color:#94a3b8">por unidad</div>`;
            if (m.precio_caja) {
                precioHtml += `<div style="font-size:.76rem;color:#475569;font-weight:600;margin-top:2px">
                    ${formatoMoneda.format(m.precio_caja)}<span style="font-weight:400;color:#94a3b8"> / caja</span></div>`;
            }
            // Estructura de lote
            let loteHtml = '';
            if (m.tabletas_por_caja) {
                const u = m.unidades_por_tableta;
                loteHtml = `<div style="font-size:.71rem;color:#6d28d9;margin-top:1px">
                    📦 ${m.tabletas_por_caja} tab${u ? ` × ${u} u` : ''} ${u ? `= ${m.tabletas_por_caja * u} u/caja` : '/ caja'}</div>`;
            }

            return `<tr>
                <td>${imgHtml}</td>
                <td>
                    <div class="med-name">${esc(m.nombre)}</div>
                    ${m.descripcion ? `<div class="med-desc">${esc(m.descripcion.substring(0,60))}${m.descripcion.length>60?'…':''}</div>` : ''}
                    ${loteHtml}
                </td>
                <td>${catHtml}</td>
                <td>${precioHtml}</td>
                <td>${provHtml}</td>
                <td>${stockHtml}</td>
                <td>${vencHtml}</td>
                <td><div class="acciones">${accionesHtml}</div></td>
            </tr>`;
        }).join('');
    }

    // ── Ver imagen ────────────────────────────────────────────────
    function verImagen(id) {
        const m = medicinas.find(x => x.id == id);
        if (!m) return;
        document.getElementById('imgMedNombre').textContent = m.nombre;
        if (m.imagen) {
            const src = m.imagen.startsWith('http') ? m.imagen : `../../uploads/medicinas/${m.imagen}`;
            document.getElementById('imgFullSrc').src = src;
            document.getElementById('imgFullSrc').style.display = 'block';
            document.getElementById('imgCaption').textContent = m.categoria ? `Categoría: ${m.categoria}` : '';
        } else {
            document.getElementById('imgFullSrc').src = '';
            document.getElementById('imgFullSrc').style.display = 'none';
            document.getElementById('imgCaption').textContent = 'Esta medicina no tiene imagen registrada.';
        }
        abrirModal('modalImg');
    }

    // ── Estado lote modal editar ──────────────────────────────
    let editPrecioCajaManual = false;

    function editToggleLote(activo) {
        document.getElementById('editLotePanel').style.display = activo ? 'block' : 'none';
        if (!activo) {
            document.getElementById('editTabPorCaja').value  = '';
            document.getElementById('editUnidPorTab').value  = '';
            document.getElementById('editResumenLote').textContent = '';
            document.getElementById('editCalcBadge').style.display = 'none';
        }
        editRecalcular();
    }

    function editRecalcular() {
        const loteActivo = document.getElementById('editChkLote').checked;
        const tab  = parseInt(document.getElementById('editTabPorCaja').value)  || 0;
        const unid = parseInt(document.getElementById('editUnidPorTab').value)  || 0;
        const pu   = parseFloat(document.getElementById('editPrecio').value)     || 0;
        const st   = parseInt(document.getElementById('editStock').value)        || 0;

        const total = loteActivo ? (tab && unid ? tab * unid : tab) : 0;

        // Resumen lote
        const resEl = document.getElementById('editResumenLote');
        if (loteActivo && tab > 0) {
            let txt = `📦 1 caja → ${tab} tableta${tab > 1 ? 's' : ''}`;
            if (unid > 0) txt += ` → ${unid} unidad${unid > 1 ? 'es' : ''} c/u (${tab * unid} u/caja)`;
            if (st > 0 && total > 0) txt += ` · Stock ≈ ${(st / total).toFixed(2)} cajas`;
            resEl.textContent = txt;
        } else {
            resEl.textContent = '';
        }

        // Hint stock
        const hintEl = document.getElementById('editHintStock');
        if (loteActivo && total > 0 && st > 0) {
            hintEl.textContent = `≈ ${(st / total).toFixed(2)} cajas completas`;
        } else {
            hintEl.textContent = '';
        }

        // Auto-calcular precio caja
        if (!editPrecioCajaManual && loteActivo && total > 0 && pu > 0) {
            document.getElementById('editPrecioCaja').value = (pu * total).toFixed(0);
            document.getElementById('editCalcBadge').style.display = 'block';
            document.getElementById('editCalcTexto').textContent =
                `${formatoMoneda.format(pu)} × ${total} = ${formatoMoneda.format(pu * total)}`;
        } else if (!loteActivo) {
            document.getElementById('editCalcBadge').style.display = 'none';
        }
    }

    // ── Abrir editar ──────────────────────────────────────────
    async function abrirEditar(id) {
        const m = medicinas.find(x => x.id == id);
        if (!m) return;
        await cargarOpciones();

        document.getElementById('editId').value       = m.id;
        document.getElementById('editNombre').value   = m.nombre;
        document.getElementById('editDesc').value     = m.descripcion ?? '';
        document.getElementById('editPrecio').value   = Math.round(m.precio);
        document.getElementById('editPrecioCaja').value = m.precio_caja ? Math.round(m.precio_caja) : '';
        document.getElementById('editStock').value    = m.stock;
        document.getElementById('editStockMin').value = m.stock_minimo;
        document.getElementById('editVenc').value     = m.fecha_vencimiento
            ? m.fecha_vencimiento.split('T')[0] : '';
        document.getElementById('editImgFile').value  = '';
        document.getElementById('editImgUrl').value   = '';
        document.getElementById('editError').style.display = 'none';

        // Lote
        const tieneLote = !!(m.tabletas_por_caja || m.unidades_por_tableta);
        editPrecioCajaManual = !!m.precio_caja; // si ya tenía precio_caja lo consideramos manual
        document.getElementById('editChkLote').checked = tieneLote;
        document.getElementById('editLotePanel').style.display = tieneLote ? 'block' : 'none';
        document.getElementById('editTabPorCaja').value  = m.tabletas_por_caja    || '';
        document.getElementById('editUnidPorTab').value  = m.unidades_por_tableta || '';
        editRecalcular();

        const imgWrap = document.getElementById('editImgActual');
        if (m.imagen) {
            const src = m.imagen.startsWith('http') ? m.imagen : `../../uploads/medicinas/${m.imagen}`;
            imgWrap.innerHTML = `<img src="${src}" style="height:60px;border-radius:8px;border:1px solid #e2e8f0;object-fit:cover"> <small style="color:#64748b;font-size:0.75rem">(imagen actual)</small>`;
        } else {
            imgWrap.innerHTML = `<small style="color:#94a3b8">Sin imagen</small>`;
        }
        poblarSelects(m.categoria_id, m.proveedor_id);
        abrirModal('modalEditar');
    }

    // ── Guardar edición ───────────────────────────────────────
    async function guardarEdicion() {
        const btn   = document.getElementById('btnSaveEdit');
        const errEl = document.getElementById('editError');
        errEl.style.display = 'none';

        const nombre = document.getElementById('editNombre').value.trim();
        const precio = document.getElementById('editPrecio').value.trim();

        if (!nombre) {
            errEl.textContent = 'El nombre es obligatorio.';
            errEl.style.display = 'block'; return;
        }
        if (precio === '' || isNaN(precio) || parseFloat(precio) < 0) {
            errEl.textContent = 'Ingresa un precio por unidad válido.';
            errEl.style.display = 'block'; return;
        }

        btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Guardando…';
        btn.classList.add('loading');

        const loteActivo = document.getElementById('editChkLote').checked;

        const fd = new FormData();
        fd.append('id',                   document.getElementById('editId').value);
        fd.append('nombre',               nombre);
        fd.append('descripcion',          document.getElementById('editDesc').value.trim());
        fd.append('categoria_id',         document.getElementById('editCat').value);
        fd.append('proveedor_id',         document.getElementById('editProv').value);
        fd.append('precio',               precio);
        fd.append('precio_caja',          document.getElementById('editPrecioCaja').value || '');
        fd.append('tabletas_por_caja',    loteActivo ? (document.getElementById('editTabPorCaja').value || '') : '');
        fd.append('unidades_por_tableta', loteActivo ? (document.getElementById('editUnidPorTab').value || '') : '');
        fd.append('stock',                document.getElementById('editStock').value);
        fd.append('stock_minimo',         document.getElementById('editStockMin').value);
        fd.append('fecha_vencimiento',    document.getElementById('editVenc').value);

        const file = document.getElementById('editImgFile').files[0];
        if (file) {
            fd.append('imagen', file);
        } else {
            const url = document.getElementById('editImgUrl').value.trim();
            if (url) fd.append('imagen_url', url);
        }

        try {
            const res  = await fetch('../../api/medicinas/editar.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                cerrarModal('modalEditar');
                toast('Medicina actualizada correctamente', 'success');
                cargarMedicinas();
            } else {
                errEl.textContent = data.error || 'Error al guardar.';
                errEl.style.display = 'block';
            }
        } catch (e) {
            errEl.textContent = 'Error de conexión con el servidor.';
            errEl.style.display = 'block';
        }
        btn.innerHTML = '<i class="bi bi-check-circle"></i> Guardar cambios';
        btn.classList.remove('loading');
    }

    // ── Eliminar ──────────────────────────────────────────────────
    async function eliminar(id, nombre) {
        if (!confirm(`¿Eliminar "${nombre}"?\nEsta acción no se puede deshacer.`)) return;
        const fd = new FormData();
        fd.append('id', id);
        try {
            const res  = await fetch('../../api/medicinas/eliminar.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                toast('Medicina eliminada', 'success');
                cargarMedicinas();
            } else {
                toast(data.error || 'Error al eliminar', 'error');
            }
        } catch {
            toast('Error de conexión', 'error');
        }
    }

    // ── Ordenamiento de columnas ──────────────────────────────────
    document.querySelectorAll('thead th.sortable').forEach(th => {
        th.addEventListener('click', () => {
            const col = th.dataset.col;
            if (sortCol === col) {
                sortDir = sortDir === 'asc' ? 'desc' : 'asc';
            } else {
                sortCol = col;
                sortDir = 'asc';
            }
            document.querySelectorAll('thead th').forEach(t => {
                t.classList.remove('sorted-asc', 'sorted-desc');
            });
            th.classList.add(sortDir === 'asc' ? 'sorted-asc' : 'sorted-desc');
            renderTabla(filtrar());
        });
    });

    // ── Búsqueda y filtros ────────────────────────────────────────
    document.getElementById('buscar').addEventListener('input', () => renderTabla(filtrar()));
    document.getElementById('filtroEstado').addEventListener('change', () => renderTabla(filtrar()));

    // ── Utilidades ────────────────────────────────────────────────
    function abrirModal(id)  { document.getElementById(id).classList.add('open'); }
    function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

    document.querySelectorAll('.modal-overlay').forEach(m => {
        m.addEventListener('click', e => { if (e.target === m) m.classList.remove('open'); });
    });

    function esc(str) {
        return String(str ?? '').replace(/[&<>"']/g, c =>
            ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;"}[c]));
    }

    function toast(msg, tipo = 'success') {
        const t = document.getElementById('toast');
        t.textContent = msg;
        t.className   = 'show ' + tipo;
        setTimeout(() => t.className = '', 3200);
    }

    // ── Inicio ─────────────────────────────────────────────────────
    cargarMedicinas();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>