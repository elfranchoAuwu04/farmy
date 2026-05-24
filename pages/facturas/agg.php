<?php

require_once __DIR__ . '/../../includes/auth.php';

require_once __DIR__ . '/../../includes/roles.php';

require_once __DIR__ . '/../../config/database.php';

$pageTitle    = 'Nueva Factura';

$pageSubtitle = 'Registra una venta y genera la factura';

require_once __DIR__ . '/../../includes/header.php';

$pdo      = getDB();

$medicinas = $pdo->query("

    SELECT m.id, m.nombre, m.precio, m.stock, c.nombre AS categoria

    FROM   medicinas m

    LEFT JOIN categorias c ON c.id = m.categoria_id

    WHERE  m.stock > 0

    ORDER  BY m.nombre ASC

")->fetchAll();

?>

<style>

.layout{display:grid;grid-template-columns:1fr 380px;gap:1.5rem;align-items:start;}

@media(max-width:960px){.layout{grid-template-columns:1fr;}}

.card-form{background:#fff;border-radius:16px;box-shadow:0 2px 16px rgba(0,0,0,.07);padding:1.8rem;margin-bottom:1.2rem;}

.card-form:last-child{margin-bottom:0;}

.card-title{font-size:.82rem;font-weight:700;color:#475569;text-transform:uppercase;

  letter-spacing:.05em;margin-bottom:1.2rem;padding-bottom:.6rem;

  border-bottom:2px solid #f1f5f9;display:flex;align-items:center;gap:.5rem;}

/* Grid de campos */

.fg-grid{display:grid;grid-template-columns:1fr 1fr;gap:.75rem 1rem;}

.fg-grid .fg-full{grid-column:1/-1;}

.fg{margin-bottom:0;}

.fg label{display:block;font-size:.78rem;font-weight:600;color:#475569;margin-bottom:.3rem;}

.fg label .req{color:#ef4444;margin-left:2px;}

.fg input,.fg select,.fg textarea{

  width:100%;padding:.52rem .9rem;border:1.5px solid #e2e8f0;border-radius:9px;

  font-size:.88rem;outline:none;box-sizing:border-box;transition:border-color .2s;

  background:#fafafa;font-family:'Poppins',sans-serif;}

.fg input:focus,.fg select:focus,.fg textarea:focus{border-color:#2563eb;background:#fff;}

.fg textarea{resize:vertical;min-height:70px;}

.fg-gap{margin-top:.75rem;}

/* Método de pago */

.metodo-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:.6rem;margin-top:.3rem;}

.metodo-opt{position:relative;}

.metodo-opt input[type=radio]{position:absolute;opacity:0;width:0;height:0;}

.metodo-label{

  display:flex;flex-direction:column;align-items:center;gap:.3rem;

  padding:.7rem .5rem;border:2px solid #e2e8f0;border-radius:10px;

  cursor:pointer;transition:all .18s;font-size:.8rem;font-weight:600;color:#475569;

  background:#fafafa;text-align:center;

}

.metodo-label i{font-size:1.3rem;}

.metodo-opt input:checked + .metodo-label{

  border-color:#2563eb;background:#eff6ff;color:#2563eb;

}

.metodo-opt input:checked + .metodo-label i{color:#2563eb;}

/* Buscador */

.med-search-wrap{position:relative;}

.med-search-wrap .med-icon{position:absolute;left:.7rem;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.88rem;pointer-events:none;}

.med-search-wrap input{padding-left:2.2rem;}

.med-dropdown{position:absolute;top:100%;left:0;right:0;z-index:200;background:#fff;

  border:1.5px solid #e2e8f0;border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.12);

  max-height:260px;overflow-y:auto;display:none;margin-top:2px;}

.med-option{padding:.65rem 1rem;cursor:pointer;font-size:.87rem;display:flex;align-items:center;

  justify-content:space-between;border-bottom:1px solid #f1f5f9;transition:background .12s;}

.med-option:last-child{border-bottom:none;}

.med-option:hover{background:#f0f7ff;}

.med-option.disabled{color:#cbd5e1;cursor:not-allowed;}

.med-info{display:flex;flex-direction:column;gap:.08rem;}

.med-name{font-weight:600;color:#0f172a;}

.med-sub{font-size:.72rem;color:#94a3b8;}

.med-price{font-weight:700;color:#2563eb;font-size:.85rem;white-space:nowrap;}

/* Tabla ítems */

.items-table{width:100%;border-collapse:collapse;}

.items-table thead th{padding:.55rem .65rem;text-align:left;font-size:.7rem;font-weight:700;

  color:#64748b;text-transform:uppercase;letter-spacing:.04em;background:#f8fafc;border-bottom:2px solid #f1f5f9;white-space:nowrap;}

.items-table tbody td{padding:.55rem .65rem;font-size:.85rem;border-bottom:1px solid #f1f5f9;vertical-align:middle;}

.items-table tbody tr:last-child td{border-bottom:none;}

.qty-input{width:58px;padding:.3rem .4rem;border:1.5px solid #e2e8f0;border-radius:7px;font-size:.85rem;text-align:center;outline:none;transition:border-color .2s;}

.qty-input:focus{border-color:#2563eb;}

.desc-input{width:50px;padding:.3rem .38rem;border:1.5px solid #e2e8f0;border-radius:7px;font-size:.8rem;text-align:center;outline:none;transition:border-color .2s;}

.desc-input:focus{border-color:#f59e0b;}

.desc-input:disabled{background:#f1f5f9;color:#94a3b8;border-color:#e2e8f0;cursor:not-allowed;}

.no-desc-toggle{display:flex;align-items:center;gap:3px;margin-top:3px;cursor:pointer;font-size:.68rem;color:#94a3b8;white-space:nowrap;}

.no-desc-toggle input{width:12px;height:12px;cursor:pointer;}

.btn-remove{background:#fee2e2;color:#991b1b;border:none;width:27px;height:27px;border-radius:6px;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;font-size:.82rem;transition:background .15s;}

.btn-remove:hover{background:#fca5a5;}

.empty-cart{text-align:center;padding:1.8rem 1rem;color:#94a3b8;font-size:.85rem;}

.empty-cart i{font-size:1.8rem;display:block;margin-bottom:.4rem;}

.badge-cat{background:#ede9fe;color:#6d28d9;display:inline-block;padding:.12rem .5rem;border-radius:20px;font-size:.68rem;font-weight:700;}

/* Resumen */

.desc-global-wrap{background:#fefce8;border:1.5px solid #fde68a;border-radius:10px;padding:.75rem 1rem;margin-bottom:.9rem;}

.desc-global-label{font-size:.75rem;font-weight:700;color:#92400e;margin-bottom:.4rem;display:flex;align-items:center;gap:.4rem;}

.desc-global-inner{display:flex;align-items:center;gap:.5rem;}

.desc-global-input{width:76px;padding:.38rem .55rem;border:1.5px solid #fcd34d;border-radius:8px;font-size:.95rem;font-weight:700;text-align:center;outline:none;background:#fff;transition:border-color .2s;}

.desc-global-input:focus{border-color:#f59e0b;}

.resumen-row{display:flex;justify-content:space-between;font-size:.87rem;padding:.3rem 0;color:#475569;}

.resumen-desc{color:#16a34a;font-weight:600;}

.resumen-total{font-size:1.2rem;font-weight:700;color:#0f172a;margin-top:.4rem;}

.divider{border:none;border-top:1px solid #f1f5f9;margin:.65rem 0;}

.btn-emitir{width:100%;background:#16a34a;color:#fff;border:none;padding:.72rem;border-radius:10px;font-size:.93rem;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:.5rem;transition:background .2s;margin-top:1rem;}

.btn-emitir:hover{background:#15803d;}

.btn-emitir.loading{opacity:.7;pointer-events:none;}

.btn-cancelar{width:100%;background:#f1f5f9;color:#475569;border:none;padding:.58rem;border-radius:10px;font-size:.86rem;font-weight:600;cursor:pointer;margin-top:.5rem;text-decoration:none;display:flex;align-items:center;justify-content:center;gap:.4rem;}

/* ══════════════════════════════════════════════════════════
   MODAL FACTURA EMITIDA — DISEÑO PROFESIONAL
═══════════════════════════════════════════════════════════ */

.modal-overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.6);z-index:4000;align-items:center;justify-content:center;}

.modal-overlay.open{display:flex;}

.modal-box{background:#fff;border-radius:18px;padding:2rem;width:100%;max-width:700px;box-shadow:0 12px 48px rgba(0,0,0,.22);max-height:92vh;overflow-y:auto;animation:popIn .22s ease;}

@keyframes popIn{from{transform:scale(.95);opacity:0;}to{transform:scale(1);opacity:1;}}

.modal-title{font-size:1.05rem;font-weight:700;color:#0f172a;margin:0 0 1.2rem;display:flex;align-items:center;gap:.5rem;}

/* ── Factura profesional dentro del modal ── */

.invoice-wrap{font-family:'Segoe UI',Arial,sans-serif;color:#1a1a2e;font-size:.88rem;line-height:1.5;}

.inv-head{display:flex;justify-content:space-between;align-items:flex-start;padding-bottom:1.2rem;margin-bottom:1.2rem;border-bottom:3px solid #1e3a5f;}

.inv-brand-logo{display:flex;align-items:center;gap:.6rem;margin-bottom:.25rem;}

.inv-brand-icon{background:#1e3a5f;color:#fff;width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0;}

.inv-brand-name{font-size:1.3rem;font-weight:800;color:#1e3a5f;letter-spacing:-.02em;}

.inv-brand-sub{font-size:.72rem;color:#64748b;margin-left:50px;}

.inv-number-block{text-align:right;}

.inv-label{font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.08em;margin-bottom:.15rem;}

.inv-number{font-size:1.6rem;font-weight:800;color:#1e3a5f;line-height:1;}

.inv-date{font-size:.78rem;color:#64748b;margin-top:.3rem;}

.inv-status-bar{background:#1e3a5f;color:#fff;border-radius:8px;padding:.5rem 1rem;display:flex;align-items:center;justify-content:space-between;margin-bottom:1.2rem;font-size:.82rem;}

.inv-status-bar .status-pill{background:rgba(255,255,255,.15);padding:.2rem .7rem;border-radius:20px;font-weight:700;font-size:.75rem;letter-spacing:.04em;}

.inv-status-bar .mp-info{display:flex;align-items:center;gap:.4rem;font-weight:600;}

.inv-parties{display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.2rem;}

.inv-party-box{background:#f8fafc;border-radius:10px;padding:.8rem 1rem;border:1px solid #e2e8f0;}

.inv-party-title{font-size:.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.07em;margin-bottom:.5rem;}

.inv-party-name{font-size:.95rem;font-weight:700;color:#0f172a;margin-bottom:.15rem;}

.inv-party-detail{font-size:.78rem;color:#64748b;display:flex;align-items:center;gap:.3rem;margin-top:.12rem;}

.inv-table-wrap{border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;margin-bottom:1rem;}

.inv-table{width:100%;border-collapse:collapse;font-size:.84rem;}

.inv-table thead{background:#1e3a5f;color:#fff;}

.inv-table thead th{padding:.65rem .9rem;text-align:left;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;white-space:nowrap;}

.inv-table thead th:last-child{text-align:right;}

.inv-table tbody tr{border-bottom:1px solid #f1f5f9;}

.inv-table tbody tr:last-child{border-bottom:none;}

.inv-table tbody td{padding:.65rem .9rem;vertical-align:middle;color:#1e293b;}

.inv-table tbody td.right{text-align:right;}

.inv-table tbody td.center{text-align:center;}

.inv-prod-name{font-weight:600;color:#0f172a;}

.inv-prod-badge{display:inline-block;background:#dcfce7;color:#15803d;font-size:.63rem;font-weight:700;padding:.08rem .4rem;border-radius:12px;margin-left:.35rem;vertical-align:middle;}

.inv-prod-nodesc{display:inline-block;background:#f1f5f9;color:#94a3b8;font-size:.63rem;padding:.08rem .35rem;border-radius:12px;margin-left:.35rem;vertical-align:middle;}

.inv-sub-val{font-weight:700;color:#0f172a;}

.inv-totals{display:flex;justify-content:flex-end;margin-bottom:1.2rem;}

.inv-totals-box{width:280px;}

.inv-total-row{display:flex;justify-content:space-between;padding:.3rem 0;font-size:.84rem;color:#475569;border-bottom:1px solid #f1f5f9;}

.inv-total-row:last-child{border-bottom:none;}

.inv-total-row.desc-row{color:#15803d;font-weight:600;}

.inv-total-row.grand-total{padding:.55rem 0 .3rem;font-size:1.1rem;font-weight:800;color:#0f172a;border-top:2px solid #1e3a5f;border-bottom:none;margin-top:.2rem;}

.inv-notes{background:#f0f7ff;border-left:4px solid #2563eb;border-radius:0 8px 8px 0;padding:.65rem .9rem;margin-bottom:1rem;font-size:.82rem;color:#1e40af;}

.inv-notes-label{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;margin-bottom:.2rem;color:#2563eb;}

.inv-footer{text-align:center;padding-top:.9rem;border-top:1px dashed #cbd5e1;font-size:.74rem;color:#94a3b8;}

.inv-footer strong{color:#475569;}

/* Botones del modal */

.modal-footer-btns{display:flex;gap:.75rem;margin-top:1.4rem;flex-wrap:wrap;}

.btn-imprimir{background:#1e3a5f;color:#fff;border:none;padding:.55rem 1.3rem;border-radius:8px;font-size:.88rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem;transition:background .2s;}

.btn-imprimir:hover{background:#162d4a;}

.btn-cerrar-m{background:#f1f5f9;color:#475569;border:none;padding:.55rem 1.2rem;border-radius:8px;font-size:.88rem;font-weight:600;cursor:pointer;}

#toast{position:fixed;bottom:1.5rem;right:1.5rem;background:#1e293b;color:#fff;padding:.75rem 1.2rem;border-radius:10px;font-size:.88rem;box-shadow:0 4px 20px rgba(0,0,0,.2);z-index:9999;opacity:0;transform:translateY(12px);transition:opacity .3s,transform .3s;pointer-events:none;}

#toast.show{opacity:1;transform:translateY(0);}

#toast.success{border-left:4px solid #22c55e;}

#toast.error{border-left:4px solid #ef4444;}

#alertMsg{display:none;font-size:.83rem;margin-top:.75rem;padding:.6rem .9rem;border-radius:8px;color:#dc2626;background:#fef2f2;border:1px solid #fecaca;}

@media print{

  body *{visibility:hidden;}

  #printArea, #printArea *{visibility:visible;}

  #printArea{position:fixed;top:0;left:0;width:100%;padding:0;margin:0;}

}

</style>

<div class="layout">

  <!-- ── Columna izquierda ─────────────────────────────── -->

  <div>

    <!-- Datos del cliente -->

    <div class="card-form">

      <div class="card-title"><i class="bi bi-person-vcard"></i> Datos del cliente</div>

      <div class="fg-grid">

        <div class="fg fg-full">

          <label>Nombre del cliente</label>

          <input type="text" id="cliente" placeholder="Ej: Juan García — vacío = 'Cliente general'">

        </div>

        <div class="fg">

          <label>Número de celular</label>

          <input type="tel" id="celular" placeholder="Ej: 3001234567">

        </div>

        <div class="fg">

          <label>Dirección</label>

          <input type="text" id="direccion" placeholder="Ej: Cra 45 # 12-30">

        </div>

        <div class="fg fg-full">

          <label>Descripción / Observaciones</label>

          <textarea id="descripcion" rows="2" placeholder="Indicaciones adicionales, notas, etc."></textarea>

        </div>

      </div>

    </div>

    <!-- Método de pago -->

    <div class="card-form">

      <div class="card-title"><i class="bi bi-credit-card"></i> Método de pago <span style="color:#ef4444;font-size:.75rem;margin-left:.3rem;">*obligatorio</span></div>

      <div class="metodo-grid">

        <div class="metodo-opt">

          <input type="radio" name="metodo_pago" id="mp-efectivo" value="efectivo" checked>

          <label class="metodo-label" for="mp-efectivo">

            <i class="bi bi-cash-coin"></i> Efectivo

          </label>

        </div>

        <div class="metodo-opt">

          <input type="radio" name="metodo_pago" id="mp-tarjeta" value="tarjeta">

          <label class="metodo-label" for="mp-tarjeta">

            <i class="bi bi-credit-card-2-front"></i> Tarjeta

          </label>

        </div>

        <div class="metodo-opt">

          <input type="radio" name="metodo_pago" id="mp-transferencia" value="transferencia">

          <label class="metodo-label" for="mp-transferencia">

            <i class="bi bi-bank"></i> Transferencia

          </label>

        </div>

      </div>

    </div>

    <!-- Buscador de productos -->

    <div class="card-form">

      <div class="card-title"><i class="bi bi-search"></i> Agregar productos</div>

      <div class="fg" style="margin-bottom:0">

        <label>Buscar medicina</label>

        <div class="med-search-wrap">

          <i class="bi bi-capsule med-icon"></i>

          <input type="text" id="buscarMed" placeholder="Escribe nombre o categoría…" autocomplete="off">

          <div class="med-dropdown" id="medDropdown"></div>

        </div>

      </div>

    </div>

    <!-- Tabla ítems -->

    <div class="card-form">

      <div class="card-title"><i class="bi bi-list-check"></i> Ítems de la factura</div>

      <div id="emptyCart" class="empty-cart">

        <i class="bi bi-cart3"></i> Sin productos — busca una medicina arriba para agregarla

      </div>

      <div id="tableWrap" style="display:none;overflow-x:auto;">

        <table class="items-table">

          <thead>

            <tr>

              <th>Medicina</th>

              <th>Precio</th>

              <th>Cant.</th>

              <th>Desc.%</th>

              <th>Subtotal</th>

              <th></th>

            </tr>

          </thead>

          <tbody id="itemsTbody"></tbody>

        </table>

      </div>

    </div>

  </div><!-- /col izquierda -->

  <!-- ── Columna derecha: resumen ──────────────────────── -->

  <div class="card-form">

    <div class="card-title"><i class="bi bi-receipt"></i> Resumen</div>

    <!-- Descuento global -->

    <div class="desc-global-wrap">

      <div class="desc-global-label"><i class="bi bi-tag"></i> Descuento general sobre el total</div>

      <div class="desc-global-inner">

        <input type="number" id="descGlobal" class="desc-global-input"

               min="0" max="100" step="0.5" value="0" oninput="renderItems()">

        <span style="font-size:.9rem;color:#78350f;font-weight:600;">%</span>

        <span id="descGlobalPreview" style="font-size:.76rem;color:#78350f;margin-left:auto;"></span>

      </div>

    </div>

    <div id="resumenLineas"></div>

    <hr class="divider">

    <div class="resumen-row resumen-desc" id="descGlobalRow" style="display:none;">

      <span id="descGlobalLabel">Descuento general (0%)</span>

      <span id="descGlobalMonto">-$0</span>

    </div>

    <div class="resumen-row resumen-total">

      <span>Total</span>

      <span id="totalDisplay">$0</span>

    </div>

    <div id="alertMsg"></div>

    <button class="btn-emitir" id="btnEmitir" onclick="emitirFactura()">

      <i class="bi bi-check-circle"></i> Emitir factura

    </button>

    <a href="gest.php" class="btn-cancelar"><i class="bi bi-x"></i> Cancelar</a>

  </div>

</div><!-- /layout -->

<!-- Modal factura emitida — Diseño profesional -->

<div class="modal-overlay" id="modalFactura">

  <div class="modal-box" style="max-width:720px;">

    <p class="modal-title"><i class="bi bi-patch-check-fill" style="color:#16a34a"></i> Factura emitida correctamente</p>

    <div class="invoice-wrap" id="facturaImprimible"></div>

    <div class="modal-footer-btns">

      <button class="btn-imprimir" onclick="imprimirFacturaNueva()"><i class="bi bi-printer"></i> Imprimir / PDF</button>

      <button class="btn-cerrar-m" onclick="location.href='gest.php'"><i class="bi bi-list-ul"></i> Ir al listado</button>

      <button class="btn-cerrar-m" onclick="location.reload()"><i class="bi bi-plus-circle"></i> Nueva factura</button>

    </div>

  </div>

</div>

<div id="toast"></div>

<script>

const fmt     = new Intl.NumberFormat('es-CO',{style:'currency',currency:'COP',minimumFractionDigits:0});

const catalogo = <?= json_encode($medicinas) ?>;

let items = [];

let facturaHtmlParaImprimir = '';

// ── Buscador ───────────────────────────────────────────────────

const inputBuscar = document.getElementById('buscarMed');

const dropdown    = document.getElementById('medDropdown');

inputBuscar.addEventListener('input', function(){

  const q = this.value.toLowerCase().trim();

  if (!q){ dropdown.style.display='none'; return; }

  const fil = catalogo.filter(m =>

    m.nombre.toLowerCase().includes(q) || (m.categoria||'').toLowerCase().includes(q)

  ).slice(0,12);

  dropdown.innerHTML = fil.length ? fil.map(m => {

    const noStock = m.stock <= 0;

    return `<div class="med-option${noStock?' disabled':''}" ${!noStock?`onclick='agregarItem(${JSON.stringify(m)})'`:''}>

      <div class="med-info">

        <span class="med-name">${esc(m.nombre)}</span>

        <span class="med-sub">${m.categoria?`<span class="badge-cat">${esc(m.categoria)}</span> `:''} Stock: ${m.stock}${noStock?' — <span style="color:#ef4444">Agotada</span>':''}</span>

      </div>

      <span class="med-price">${fmt.format(m.precio)}</span>

    </div>`;

  }).join('') : '<div class="med-option disabled"><span class="med-name">Sin resultados</span></div>';

  dropdown.style.display = 'block';

});

document.addEventListener('click', e => { if (!e.target.closest('.med-search-wrap')) dropdown.style.display='none'; });

// ── Agregar ítem ───────────────────────────────────────────────

function agregarItem(med){

  const ex = items.find(i=>i.medicina_id==med.id);

  if (ex){ ex.cantidad < med.stock ? ex.cantidad++ : toast('No hay más stock disponible','error'); }

  else items.push({ medicina_id:med.id, nombre:med.nombre, precio:+med.precio, stock:+med.stock, categoria:med.categoria||'', cantidad:1, descuento:0, descHabil:true });

  inputBuscar.value=''; dropdown.style.display='none'; renderItems();

}

// ── Render tabla ───────────────────────────────────────────────

function renderItems(){

  const tbody   = document.getElementById('itemsTbody');

  const empCart = document.getElementById('emptyCart');

  const tWrap   = document.getElementById('tableWrap');

  const resumen = document.getElementById('resumenLineas');

  const dg      = Math.max(0, Math.min(100, parseFloat(document.getElementById('descGlobal').value)||0));

  if (!items.length){

    empCart.style.display='block'; tWrap.style.display='none';

    resumen.innerHTML='';

    document.getElementById('totalDisplay').textContent=fmt.format(0);

    document.getElementById('descGlobalRow').style.display='none';

    document.getElementById('descGlobalPreview').textContent='';

    return;

  }

  empCart.style.display='none'; tWrap.style.display='block';

  let sumaSubtotales = 0;

  tbody.innerHTML = items.map((it,idx)=>{

    const da  = it.descHabil ? it.descuento : 0;

    const sub = it.precio*(1-da/100)*it.cantidad;

    sumaSubtotales += sub;

    return `<tr>

      <td>

        <strong>${esc(it.nombre)}</strong>

        ${it.categoria?`<br><span class="badge-cat">${esc(it.categoria)}</span>`:''}

      </td>

      <td>${fmt.format(it.precio)}</td>

      <td><input class="qty-input" type="number" min="1" max="${it.stock}" value="${it.cantidad}" oninput="cambiarCantidad(${idx},this.value)"></td>

      <td>

        <input class="desc-input" type="number" min="0" max="100" step="0.5" value="${it.descuento}" ${!it.descHabil?'disabled':''} oninput="cambiarDescuento(${idx},this.value)">

        <label class="no-desc-toggle"><input type="checkbox" ${!it.descHabil?'checked':''} onchange="toggleDescHabil(${idx},this.checked)"> S/D</label>

      </td>

      <td><strong>${fmt.format(sub)}</strong>${da>0?`<br><small style="color:#16a34a;font-size:.7rem">-${da}%</small>`:''}</td>

      <td><button class="btn-remove" onclick="quitarItem(${idx})"><i class="bi bi-trash3"></i></button></td>

    </tr>`;

  }).join('');

  const ahorroGlobal = sumaSubtotales*(dg/100);

  const totalFinal   = sumaSubtotales - ahorroGlobal;

  resumen.innerHTML = items.map(it=>{

    const da=it.descHabil?it.descuento:0;

    return `<div class="resumen-row"><span style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="${esc(it.nombre)}">${esc(it.nombre)}</span><span>×${it.cantidad} = ${fmt.format(it.precio*(1-da/100)*it.cantidad)}</span></div>`;

  }).join('');

  const rowDG = document.getElementById('descGlobalRow');

  if (dg>0){

    rowDG.style.display='flex';

    document.getElementById('descGlobalLabel').textContent=`Descuento general (${dg}%)`;

    document.getElementById('descGlobalMonto').textContent=`-${fmt.format(ahorroGlobal)}`;

    document.getElementById('descGlobalPreview').textContent=`-${fmt.format(ahorroGlobal)}`;

  } else { rowDG.style.display='none'; document.getElementById('descGlobalPreview').textContent=''; }

  document.getElementById('totalDisplay').textContent = fmt.format(totalFinal);

}

function cambiarCantidad(idx,v){ const n=parseInt(v)||1; items[idx].cantidad=Math.max(1,Math.min(n,items[idx].stock)); renderItems(); }

function cambiarDescuento(idx,v){ items[idx].descuento=Math.max(0,Math.min(100,parseFloat(v)||0)); renderItems(); }

function toggleDescHabil(idx,sinDesc){ items[idx].descHabil=!sinDesc; if(!items[idx].descHabil)items[idx].descuento=0; renderItems(); }

function quitarItem(idx){ items.splice(idx,1); renderItems(); }

// ── Emitir ─────────────────────────────────────────────────────

async function emitirFactura(){

  const alertEl = document.getElementById('alertMsg');

  alertEl.style.display='none';

  if (!items.length){ alertEl.textContent='Agrega al menos un producto antes de emitir.'; alertEl.style.display='block'; return; }

  const metodoPago = document.querySelector('input[name=metodo_pago]:checked')?.value;

  if (!metodoPago){ alertEl.textContent='Selecciona un método de pago.'; alertEl.style.display='block'; return; }

  const btn = document.getElementById('btnEmitir');

  btn.innerHTML='<i class="bi bi-hourglass-split"></i> Procesando…'; btn.classList.add('loading');

  const dg = Math.max(0, Math.min(100, parseFloat(document.getElementById('descGlobal').value)||0));

  const payload = {

    cliente          : document.getElementById('cliente').value.trim()    || 'Cliente general',

    celular          : document.getElementById('celular').value.trim(),

    direccion        : document.getElementById('direccion').value.trim(),

    descripcion      : document.getElementById('descripcion').value.trim(),

    metodo_pago      : metodoPago,

    descuento_global : dg,

    items: items.map(i=>({ medicina_id:i.medicina_id, cantidad:i.cantidad, descuento:i.descHabil?i.descuento:0, descuento_habilitado:i.descHabil }))

  };

  try {

    const res  = await fetch('../../api/facturas/crear.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)});

    const data = await res.json();

    if (data.success) mostrarFacturaProfesional(data);

    else { alertEl.textContent=data.error||'Error al procesar la factura.'; alertEl.style.display='block'; }

  } catch { alertEl.textContent='Error de conexión con el servidor.'; alertEl.style.display='block'; }

  btn.innerHTML='<i class="bi bi-check-circle"></i> Emitir factura'; btn.classList.remove('loading');

}

// ── Modal factura profesional ────────────────────────────────────

const METODO_ICONO = { efectivo:'bi-cash-coin', tarjeta:'bi-credit-card-2-front', transferencia:'bi-bank' };

const METODO_LABEL = { efectivo:'Efectivo', tarjeta:'Tarjeta', transferencia:'Transferencia' };

function mostrarFacturaProfesional(data){

  const ahora = new Date();

  const fechaLarga = ahora.toLocaleDateString('es-CO',{weekday:'long',day:'2-digit',month:'long',year:'numeric'});

  const horaStr    = ahora.toLocaleTimeString('es-CO',{hour:'2-digit',minute:'2-digit'});

  const detalles = data.detalles || items.map(i=>({

    nombre:i.nombre, cantidad:i.cantidad, precio_unit:i.precio,

    descuento:i.descHabil?i.descuento:0, descuento_habilitado:i.descHabil,

    subtotal:i.precio*(1-(i.descHabil?i.descuento:0)/100)*i.cantidad

  }));

  const mp = data.metodo_pago||'efectivo';

  const dg = data.descuento_global||0;

  const subtotal = data.subtotal_antes||detalles.reduce((s,d)=>s+d.subtotal,0);

  const total    = data.total;

  // Filas de productos
  const filas = detalles.map(d=>{

    const descTag = d.descuento>0
      ? `<span class="inv-prod-badge">-${d.descuento}%</span>`
      : (!d.descuento_habilitado ? `<span class="inv-prod-nodesc">Sin desc.</span>` : '');

    return `<tr>
      <td><span class="inv-prod-name">${esc(d.nombre)}</span>${descTag}</td>
      <td class="center">${d.cantidad}</td>
      <td class="right" style="color:#475569;">${fmt.format(d.precio_unit)}</td>
      <td class="right">${d.descuento>0&&d.descuento_habilitado?`<small style="color:#15803d;display:block;font-size:.7rem">-${d.descuento}%</small>`:''}
        <span class="inv-sub-val">${fmt.format(d.subtotal)}</span></td>
    </tr>`;

  }).join('');

  // Totales
  let totalRows = '';

  if(dg>0){

    totalRows += `<div class="inv-total-row"><span>Subtotal</span><span>${fmt.format(subtotal)}</span></div>`;

    totalRows += `<div class="inv-total-row desc-row"><span><i class="bi bi-tag-fill"></i> Descuento general (${dg}%)</span><span>-${fmt.format(subtotal-total)}</span></div>`;

  }

  totalRows += `<div class="inv-total-row grand-total"><span>TOTAL A PAGAR</span><span>${fmt.format(total)}</span></div>`;

  const notasHtml = data.descripcion
    ? `<div class="inv-notes"><div class="inv-notes-label"><i class="bi bi-chat-left-text"></i> Observaciones</div>${esc(data.descripcion)}</div>`
    : '';

  const html = `
    <!-- Cabecera -->
    <div class="inv-head">
      <div>
        <div class="inv-brand-logo">
          <div class="inv-brand-icon"><i class="bi bi-capsule-pill"></i></div>
          <div class="inv-brand-name">Farmy</div>
        </div>
        <div class="inv-brand-sub">Sistema de Gestión de Farmacia &nbsp;·&nbsp; NIT 000.000.000-0</div>
      </div>
      <div class="inv-number-block">
        <div class="inv-label">Factura de Venta</div>
        <div class="inv-number">#${String(data.factura_id).padStart(5,'0')}</div>
        <div class="inv-date"><i class="bi bi-calendar3"></i> ${fechaLarga}<br><i class="bi bi-clock"></i> ${horaStr}</div>
      </div>
    </div>

    <!-- Banda estado -->
    <div class="inv-status-bar">
      <div class="mp-info"><i class="bi ${METODO_ICONO[mp]||'bi-cash-coin'}"></i> ${METODO_LABEL[mp]||mp}</div>
      <span class="status-pill">✓ PAGADA</span>
    </div>

    <!-- Partes -->
    <div class="inv-parties">
      <div class="inv-party-box">
        <div class="inv-party-title">Facturado por</div>
        <div class="inv-party-name">Farmy Farmacia</div>
        <div class="inv-party-detail"><i class="bi bi-geo-alt"></i> Calle 30 #38-140</div>
        <div class="inv-party-detail"><i class="bi bi-telephone"></i> 3005223104</div>
      </div>
      <div class="inv-party-box">
        <div class="inv-party-title">Facturado a</div>
        <div class="inv-party-name">${esc(data.cliente||'Cliente general')}</div>
        ${data.celular?`<div class="inv-party-detail"><i class="bi bi-phone"></i> ${esc(data.celular)}</div>`:''}
        ${data.direccion?`<div class="inv-party-detail"><i class="bi bi-geo-alt"></i> ${esc(data.direccion)}</div>`:''}
      </div>
    </div>

    ${notasHtml}

    <!-- Tabla -->
    <div class="inv-table-wrap">
      <table class="inv-table">
        <thead>
          <tr>
            <th>Producto / Descripción</th>
            <th style="text-align:center">Cant.</th>
            <th style="text-align:right">Precio Unit.</th>
            <th style="text-align:right">Subtotal</th>
          </tr>
        </thead>
        <tbody>${filas}</tbody>
      </table>
    </div>

    <!-- Totales -->
    <div class="inv-totals">
      <div class="inv-totals-box">${totalRows}</div>
    </div>

    <!-- Pie -->
    <div class="inv-footer">
      <strong>Farmy — Sistema de Gestión de Farmacia</strong><br>
      Gracias por su compra. Este documento es un comprobante de venta válido.
    </div>`;

  document.getElementById('facturaImprimible').innerHTML = html;

  facturaHtmlParaImprimir = html;

  document.getElementById('modalFactura').classList.add('open');

}

function imprimirFacturaNueva() {

  if (!facturaHtmlParaImprimir) return;

  const v = window.open('','_blank','width=820,height=900');

  v.document.write(`<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Factura — Farmy</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:'Segoe UI',Arial,sans-serif;background:#f4f6fb;padding:2rem;color:#1a1a2e;}
    .invoice-wrap{background:#fff;max-width:780px;margin:0 auto;padding:2.5rem;border-radius:12px;box-shadow:0 4px 24px rgba(0,0,0,.10);}
    .inv-head{display:flex;justify-content:space-between;align-items:flex-start;padding-bottom:1.2rem;margin-bottom:1.2rem;border-bottom:3px solid #1e3a5f;}
    .inv-brand-logo{display:flex;align-items:center;gap:.6rem;margin-bottom:.25rem;}
    .inv-brand-icon{background:#1e3a5f;color:#fff;width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0;}
    .inv-brand-name{font-size:1.3rem;font-weight:800;color:#1e3a5f;letter-spacing:-.02em;}
    .inv-brand-sub{font-size:.72rem;color:#64748b;margin-left:50px;}
    .inv-number-block{text-align:right;}
    .inv-label{font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.08em;margin-bottom:.15rem;}
    .inv-number{font-size:1.6rem;font-weight:800;color:#1e3a5f;line-height:1;}
    .inv-date{font-size:.78rem;color:#64748b;margin-top:.3rem;}
    .inv-status-bar{background:#1e3a5f;color:#fff;border-radius:8px;padding:.5rem 1rem;display:flex;align-items:center;justify-content:space-between;margin-bottom:1.2rem;font-size:.82rem;}
    .status-pill{background:rgba(255,255,255,.15);padding:.2rem .7rem;border-radius:20px;font-weight:700;font-size:.75rem;letter-spacing:.04em;}
    .mp-info{display:flex;align-items:center;gap:.4rem;font-weight:600;}
    .inv-parties{display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.2rem;}
    .inv-party-box{background:#f8fafc;border-radius:10px;padding:.8rem 1rem;border:1px solid #e2e8f0;}
    .inv-party-title{font-size:.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.07em;margin-bottom:.5rem;}
    .inv-party-name{font-size:.95rem;font-weight:700;color:#0f172a;margin-bottom:.15rem;}
    .inv-party-detail{font-size:.78rem;color:#64748b;display:flex;align-items:center;gap:.3rem;margin-top:.12rem;}
    .inv-table-wrap{border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;margin-bottom:1rem;}
    .inv-table{width:100%;border-collapse:collapse;font-size:.84rem;}
    .inv-table thead{background:#1e3a5f;color:#fff;}
    .inv-table thead th{padding:.65rem .9rem;text-align:left;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;}
    .inv-table thead th:last-child{text-align:right;}
    .inv-table tbody tr{border-bottom:1px solid #f1f5f9;}
    .inv-table tbody tr:last-child{border-bottom:none;}
    .inv-table tbody td{padding:.65rem .9rem;vertical-align:middle;color:#1e293b;}
    .inv-table tbody td.right{text-align:right;}
    .inv-table tbody td.center{text-align:center;}
    .inv-prod-name{font-weight:600;color:#0f172a;}
    .inv-prod-badge{display:inline-block;background:#dcfce7;color:#15803d;font-size:.63rem;font-weight:700;padding:.08rem .4rem;border-radius:12px;margin-left:.35rem;}
    .inv-prod-nodesc{display:inline-block;background:#f1f5f9;color:#94a3b8;font-size:.63rem;padding:.08rem .35rem;border-radius:12px;margin-left:.35rem;}
    .inv-sub-val{font-weight:700;color:#0f172a;}
    .inv-totals{display:flex;justify-content:flex-end;margin-bottom:1.2rem;}
    .inv-totals-box{width:280px;}
    .inv-total-row{display:flex;justify-content:space-between;padding:.3rem 0;font-size:.84rem;color:#475569;border-bottom:1px solid #f1f5f9;}
    .inv-total-row:last-child{border-bottom:none;}
    .inv-total-row.desc-row{color:#15803d;font-weight:600;}
    .inv-total-row.grand-total{padding:.55rem 0 .3rem;font-size:1.1rem;font-weight:800;color:#0f172a;border-top:2px solid #1e3a5f;border-bottom:none;margin-top:.2rem;}
    .inv-notes{background:#f0f7ff;border-left:4px solid #2563eb;border-radius:0 8px 8px 0;padding:.65rem .9rem;margin-bottom:1rem;font-size:.82rem;color:#1e40af;}
    .inv-notes-label{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;margin-bottom:.2rem;color:#2563eb;}
    .inv-footer{text-align:center;padding-top:.9rem;border-top:1px dashed #cbd5e1;font-size:.74rem;color:#94a3b8;}
    .inv-footer strong{color:#475569;}
    @media print{
      body{background:#fff;padding:0;}
      .invoice-wrap{box-shadow:none;border-radius:0;max-width:100%;padding:1.5rem;}
    }
  </style>
</head>
<body>
  <div class="invoice-wrap">
    ${facturaHtmlParaImprimir}
  </div>
  <script>window.onload=function(){window.print();};<\/script>
</body>
</html>`);

  v.document.close();

}

function esc(s){ return String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

function toast(msg,tipo='success'){ const t=document.getElementById('toast'); t.textContent=msg; t.className='show '+tipo; setTimeout(()=>t.className='',3000); }

</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>