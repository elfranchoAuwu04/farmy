<?php

require_once __DIR__ . '/../../includes/auth.php';

require_once __DIR__ . '/../../includes/roles.php';

require_once __DIR__ . '/../../config/database.php';

$esAdmin = esAdmin();

$pageTitle    = 'Gestionar Facturas';

$pageSubtitle = 'Historial de ventas y facturas emitidas';

require_once __DIR__ . '/../../includes/header.php';

$pdo = getDB();

$statHoy = $pdo->query("

    SELECT COUNT(*) AS cnt, COALESCE(SUM(total),0) AS tot

    FROM facturas WHERE DATE(creado_en) = CURRENT_DATE

")->fetch();

$statMes = $pdo->query("

    SELECT COUNT(*) AS cnt, COALESCE(SUM(total),0) AS tot

    FROM facturas WHERE DATE_TRUNC('month', creado_en) = DATE_TRUNC('month', NOW())

")->fetch();

$statTotal = $pdo->query("

    SELECT COUNT(*) AS cnt, COALESCE(SUM(total),0) AS tot FROM facturas

")->fetch();

// Catálogo completo para el modal de edición

$medicinas = $pdo->query("

    SELECT m.id, m.nombre, m.precio, m.stock, c.nombre AS categoria

    FROM medicinas m LEFT JOIN categorias c ON c.id = m.categoria_id

    ORDER BY m.nombre ASC

")->fetchAll();

?>

<style>

/* ── Layout base ──────────────────────────────────────────── */

.toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem;margin-bottom:1.25rem;}

.toolbar-left,.toolbar-right{display:flex;gap:.6rem;flex-wrap:wrap;align-items:center;}

.summary-bar{display:flex;gap:1rem;flex-wrap:wrap;margin-bottom:1.4rem;}

.summary-chip{background:#fff;border-radius:12px;padding:1rem 1.3rem;box-shadow:0 1px 8px rgba(0,0,0,.07);display:flex;flex-direction:column;gap:.2rem;flex:1;min-width:160px;}

.summary-chip .ico{font-size:1.3rem;margin-bottom:.2rem;}

.summary-chip .num{font-size:1.4rem;font-weight:700;color:#0f172a;line-height:1.1;}

.summary-chip .lbl{font-size:.76rem;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:.04em;}

.search-wrap{position:relative;}

.search-wrap i{position:absolute;left:.75rem;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.9rem;pointer-events:none;}

.search-wrap input{padding:.5rem .9rem .5rem 2.2rem;border:1.5px solid #e2e8f0;border-radius:8px;font-size:.88rem;outline:none;width:280px;transition:border-color .2s;background:#fff;}

.search-wrap input:focus{border-color:#2563eb;}

select.filtro,input.filtro-fecha{padding:.5rem .8rem;border:1.5px solid #e2e8f0;border-radius:8px;font-size:.88rem;outline:none;background:#fff;transition:border-color .2s;}

select.filtro:focus,input.filtro-fecha:focus{border-color:#2563eb;}

select.filtro{cursor:pointer;}

.btn-add{background:#16a34a;color:#fff;border:none;padding:.5rem 1.15rem;border-radius:8px;font-size:.88rem;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:.4rem;transition:background .2s;}

.btn-add:hover{background:#15803d;color:#fff;}

.btn-export{background:#dc2626;color:#fff;border:none;padding:.5rem 1.15rem;border-radius:8px;font-size:.88rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem;transition:background .2s;}

.btn-export:hover{background:#b91c1c;}

/* Tabla */

.table-card{background:#fff;border-radius:14px;box-shadow:0 2px 14px rgba(0,0,0,.07);overflow:hidden;}

.table-responsive{overflow-x:auto;}

table{width:100%;border-collapse:collapse;min-width:780px;}

thead{background:#f1f5f9;}

thead th{padding:.82rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.05em;white-space:nowrap;}

thead th.sortable{cursor:pointer;user-select:none;}

thead th.sortable:hover{color:#1e293b;}

thead th.sorted-asc,thead th.sorted-desc{color:#2563eb;}

tbody tr{border-bottom:1px solid #f1f5f9;transition:background .15s;}

tbody tr:last-child{border-bottom:none;}

tbody tr:hover{background:#f8fafc;}

tbody td{padding:.82rem 1rem;font-size:.88rem;color:#1e293b;vertical-align:middle;}

.empty-state{text-align:center;padding:3.5rem 1rem;color:#94a3b8;}

.empty-state i{font-size:2.8rem;display:block;margin-bottom:.6rem;}

/* Badges */

.badge-desc{display:inline-flex;align-items:center;gap:.2rem;background:#dcfce7;color:#15803d;font-size:.68rem;font-weight:700;padding:.15rem .5rem;border-radius:20px;margin-left:.35rem;white-space:nowrap;}

.badge-mp{display:inline-flex;align-items:center;gap:.3rem;font-size:.75rem;font-weight:600;padding:.18rem .6rem;border-radius:20px;white-space:nowrap;}

.mp-efectivo{background:#f0fdf4;color:#15803d;}

.mp-tarjeta{background:#eff6ff;color:#2563eb;}

.mp-transferencia{background:#faf5ff;color:#7c3aed;}

/* Acciones */

.acciones{display:flex;gap:.35rem;}

.btn-acc{border:none;padding:.32rem .65rem;border-radius:6px;font-size:.78rem;cursor:pointer;font-weight:600;display:inline-flex;align-items:center;gap:.28rem;transition:opacity .15s;white-space:nowrap;}

.btn-acc:hover{opacity:.82;}

.btn-ver{background:#e0f2fe;color:#0369a1;}

.btn-editar{background:#fef3c7;color:#92400e;}

.btn-borrar{background:#fee2e2;color:#991b1b;}

/* Paginación */

.paginacion{display:flex;align-items:center;justify-content:space-between;padding:.75rem 1rem;background:#f8fafc;border-top:1px solid #f1f5f9;font-size:.84rem;color:#64748b;flex-wrap:wrap;gap:.5rem;}

.pag-btns{display:flex;gap:.3rem;}

.btn-pag{border:1.5px solid #e2e8f0;background:#fff;color:#475569;padding:.3rem .7rem;border-radius:6px;font-size:.82rem;cursor:pointer;font-weight:600;transition:all .15s;}

.btn-pag:hover{border-color:#2563eb;color:#2563eb;}

.btn-pag.active{background:#2563eb;color:#fff;border-color:#2563eb;}

.btn-pag:disabled{opacity:.4;cursor:not-allowed;}

/* Toast */

#toast{position:fixed;bottom:1.5rem;right:1.5rem;background:#1e293b;color:#fff;padding:.75rem 1.2rem;border-radius:10px;font-size:.88rem;box-shadow:0 4px 20px rgba(0,0,0,.2);z-index:9999;opacity:0;transform:translateY(12px);transition:opacity .3s,transform .3s;pointer-events:none;}

#toast.show{opacity:1;transform:translateY(0);}

#toast.success{border-left:4px solid #22c55e;}

#toast.error{border-left:4px solid #ef4444;}

/* ── Modales base ─────────────────────────────────────────── */

.modal-overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:3000;align-items:center;justify-content:center;backdrop-filter:blur(2px);}

.modal-overlay.open{display:flex;}

.modal-box{background:#fff;border-radius:18px;padding:2rem;width:100%;max-width:700px;max-height:92vh;overflow-y:auto;box-shadow:0 12px 48px rgba(0,0,0,.22);position:relative;animation:popIn .22s ease;}

@keyframes popIn{from{transform:scale(.95);opacity:0;}to{transform:scale(1);opacity:1;}}

.modal-close{position:absolute;top:1rem;right:1rem;background:#f1f5f9;border:none;width:32px;height:32px;border-radius:50%;font-size:1.1rem;cursor:pointer;color:#64748b;display:flex;align-items:center;justify-content:center;transition:background .15s;}

.modal-close:hover{background:#e2e8f0;}

.modal-title{margin:0 0 1.4rem;font-size:1.05rem;font-weight:700;color:#0f172a;display:flex;align-items:center;gap:.5rem;}

.modal-footer-btns{display:flex;gap:.75rem;margin-top:1.4rem;justify-content:flex-end;flex-wrap:wrap;}

.btn-imprimir{background:#1e3a5f;color:#fff;border:none;padding:.55rem 1.3rem;border-radius:8px;font-size:.88rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem;transition:background .2s;}

.btn-imprimir:hover{background:#162d4a;}

.btn-cerrar-m{background:#f1f5f9;color:#475569;border:none;padding:.55rem 1.2rem;border-radius:8px;font-size:.88rem;font-weight:600;cursor:pointer;}

.btn-guardar{background:#16a34a;color:#fff;border:none;padding:.55rem 1.3rem;border-radius:8px;font-size:.88rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem;}

.btn-guardar:disabled{opacity:.65;pointer-events:none;}

/* ══════════════════════════════════════════════════════════
   FACTURA PROFESIONAL — Modal VER
═══════════════════════════════════════════════════════════ */

.invoice-wrap{font-family:'Segoe UI',Arial,sans-serif;color:#1a1a2e;font-size:.88rem;line-height:1.5;}

/* Cabecera empresa */
.inv-head{display:flex;justify-content:space-between;align-items:flex-start;padding-bottom:1.2rem;margin-bottom:1.2rem;border-bottom:3px solid #1e3a5f;}

.inv-brand-logo{display:flex;align-items:center;gap:.6rem;margin-bottom:.25rem;}
.inv-brand-icon{background:#1e3a5f;color:#fff;width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0;}
.inv-brand-name{font-size:1.3rem;font-weight:800;color:#1e3a5f;letter-spacing:-.02em;}
.inv-brand-sub{font-size:.72rem;color:#64748b;margin-left:50px;}

.inv-number-block{text-align:right;}
.inv-label{font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.08em;margin-bottom:.15rem;}
.inv-number{font-size:1.6rem;font-weight:800;color:#1e3a5f;line-height:1;}
.inv-date{font-size:.78rem;color:#64748b;margin-top:.3rem;}

/* Banda de estado */
.inv-status-bar{background:#1e3a5f;color:#fff;border-radius:8px;padding:.5rem 1rem;display:flex;align-items:center;justify-content:space-between;margin-bottom:1.2rem;font-size:.82rem;}
.inv-status-bar .status-pill{background:rgba(255,255,255,.15);padding:.2rem .7rem;border-radius:20px;font-weight:700;font-size:.75rem;letter-spacing:.04em;}
.inv-status-bar .mp-info{display:flex;align-items:center;gap:.4rem;font-weight:600;}

/* Datos cliente / emisor */
.inv-parties{display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.2rem;}
.inv-party-box{background:#f8fafc;border-radius:10px;padding:.8rem 1rem;border:1px solid #e2e8f0;}
.inv-party-title{font-size:.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.07em;margin-bottom:.5rem;}
.inv-party-name{font-size:.95rem;font-weight:700;color:#0f172a;margin-bottom:.15rem;}
.inv-party-detail{font-size:.78rem;color:#64748b;display:flex;align-items:center;gap:.3rem;margin-top:.12rem;}

/* Tabla de productos */
.inv-table-wrap{border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;margin-bottom:1rem;}
.inv-table{width:100%;border-collapse:collapse;font-size:.84rem;}
.inv-table thead{background:#1e3a5f;color:#fff;}
.inv-table thead th{padding:.65rem .9rem;text-align:left;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;white-space:nowrap;}
.inv-table thead th:last-child,.inv-table thead th.right{text-align:right;}
.inv-table tbody tr{border-bottom:1px solid #f1f5f9;transition:background .12s;}
.inv-table tbody tr:last-child{border-bottom:none;}
.inv-table tbody tr:hover{background:#f8fafc;}
.inv-table tbody td{padding:.65rem .9rem;vertical-align:middle;color:#1e293b;}
.inv-table tbody td.right{text-align:right;}
.inv-table tbody td.center{text-align:center;}
.inv-prod-name{font-weight:600;color:#0f172a;}
.inv-prod-badge{display:inline-block;background:#dcfce7;color:#15803d;font-size:.63rem;font-weight:700;padding:.08rem .4rem;border-radius:12px;margin-left:.35rem;vertical-align:middle;}
.inv-prod-nodesc{display:inline-block;background:#f1f5f9;color:#94a3b8;font-size:.63rem;padding:.08rem .35rem;border-radius:12px;margin-left:.35rem;vertical-align:middle;}
.inv-price-unit{color:#475569;}
.inv-sub-val{font-weight:700;color:#0f172a;}

/* Bloque totales */
.inv-totals{display:flex;justify-content:flex-end;margin-bottom:1.2rem;}
.inv-totals-box{width:280px;}
.inv-total-row{display:flex;justify-content:space-between;padding:.3rem 0;font-size:.84rem;color:#475569;border-bottom:1px solid #f1f5f9;}
.inv-total-row:last-child{border-bottom:none;}
.inv-total-row.desc-row{color:#15803d;font-weight:600;}
.inv-total-row.grand-total{padding:.55rem 0 .3rem;font-size:1.1rem;font-weight:800;color:#0f172a;border-top:2px solid #1e3a5f;border-bottom:none;margin-top:.2rem;}

/* Notas / descripción */
.inv-notes{background:#f0f7ff;border-left:4px solid #2563eb;border-radius:0 8px 8px 0;padding:.65rem .9rem;margin-bottom:1rem;font-size:.82rem;color:#1e40af;}
.inv-notes-label{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;margin-bottom:.2rem;color:#2563eb;}

/* Pie de factura */
.inv-footer{text-align:center;padding-top:.9rem;border-top:1px dashed #cbd5e1;font-size:.74rem;color:#94a3b8;}
.inv-footer strong{color:#475569;}

/* ── Modal EDITAR ─────────────────────────────────────────── */

.edit-section{margin-bottom:1.2rem;}

.edit-section-title{font-size:.78rem;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.7rem;padding-bottom:.45rem;border-bottom:2px solid #f1f5f9;display:flex;align-items:center;gap:.4rem;}

.fg-grid-e{display:grid;grid-template-columns:1fr 1fr;gap:.6rem .9rem;}

.fg-grid-e .fg-full{grid-column:1/-1;}

.fg-e{display:flex;flex-direction:column;gap:.25rem;}

.fg-e label{font-size:.76rem;font-weight:600;color:#475569;}

.fg-e input,.fg-e select,.fg-e textarea{padding:.46rem .8rem;border:1.5px solid #e2e8f0;border-radius:9px;font-size:.87rem;outline:none;background:#fafafa;transition:border-color .2s;font-family:'Poppins',sans-serif;box-sizing:border-box;width:100%;}

.fg-e input:focus,.fg-e select:focus,.fg-e textarea:focus{border-color:#2563eb;background:#fff;}

.fg-e textarea{resize:vertical;min-height:60px;}

.metodo-grid-e{display:grid;grid-template-columns:repeat(3,1fr);gap:.5rem;}

.metodo-opt-e input[type=radio]{position:absolute;opacity:0;width:0;height:0;}

.metodo-opt-e{position:relative;}

.metodo-label-e{display:flex;flex-direction:column;align-items:center;gap:.25rem;padding:.55rem .4rem;border:2px solid #e2e8f0;border-radius:9px;cursor:pointer;transition:all .18s;font-size:.76rem;font-weight:600;color:#475569;background:#fafafa;text-align:center;}

.metodo-label-e i{font-size:1.1rem;}

.metodo-opt-e input:checked + .metodo-label-e{border-color:#2563eb;background:#eff6ff;color:#2563eb;}

/* Buscador en modal editar */

.e-med-wrap{position:relative;margin-bottom:.6rem;}

.e-med-wrap .e-med-icon{position:absolute;left:.65rem;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.85rem;pointer-events:none;}

.e-med-input{padding:.46rem .8rem .46rem 2rem!important;}

.e-dropdown{position:absolute;top:100%;left:0;right:0;z-index:500;background:#fff;border:1.5px solid #e2e8f0;border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.12);max-height:210px;overflow-y:auto;display:none;margin-top:2px;}

.e-med-opt{padding:.55rem .9rem;cursor:pointer;font-size:.84rem;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #f1f5f9;transition:background .1s;}

.e-med-opt:last-child{border-bottom:none;}

.e-med-opt:hover{background:#f0f7ff;}

.e-med-opt.disabled{color:#cbd5e1;cursor:not-allowed;}

/* Tabla editar ítems */

.edit-items-table{width:100%;border-collapse:collapse;font-size:.84rem;min-width:500px;}

.edit-items-table thead th{padding:.5rem .6rem;background:#f8fafc;font-size:.7rem;font-weight:700;color:#64748b;text-transform:uppercase;border-bottom:2px solid #f1f5f9;white-space:nowrap;}

.edit-items-table tbody td{padding:.5rem .6rem;border-bottom:1px solid #f1f5f9;vertical-align:middle;}

.edit-items-table tbody tr:last-child td{border-bottom:none;}

.e-qty{width:54px;padding:.28rem .38rem;border:1.5px solid #e2e8f0;border-radius:7px;font-size:.83rem;text-align:center;outline:none;transition:border-color .2s;}

.e-qty:focus{border-color:#2563eb;}

.e-desc{width:48px;padding:.28rem .35rem;border:1.5px solid #e2e8f0;border-radius:7px;font-size:.79rem;text-align:center;outline:none;transition:border-color .2s;}

.e-desc:focus{border-color:#f59e0b;}

.e-desc:disabled{background:#f1f5f9;color:#94a3b8;border-color:#e2e8f0;}

.e-no-desc{display:flex;align-items:center;gap:2px;font-size:.67rem;color:#94a3b8;margin-top:2px;cursor:pointer;white-space:nowrap;}

.e-no-desc input{width:11px;height:11px;cursor:pointer;}

.e-rm{background:#fee2e2;color:#991b1b;border:none;width:26px;height:26px;border-radius:6px;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;font-size:.8rem;transition:background .15s;}

.e-rm:hover{background:#fca5a5;}

.desc-global-e-wrap{background:#fefce8;border:1.5px solid #fde68a;border-radius:10px;padding:.65rem .9rem;margin-top:.8rem;}

.desc-global-e-label{font-size:.74rem;font-weight:700;color:#92400e;margin-bottom:.35rem;}

.desc-global-e-inner{display:flex;align-items:center;gap:.5rem;}

.desc-global-e-input{width:68px;padding:.35rem .5rem;border:1.5px solid #fcd34d;border-radius:8px;font-size:.9rem;font-weight:700;text-align:center;outline:none;background:#fff;transition:border-color .2s;}

.desc-global-e-input:focus{border-color:#f59e0b;}

.e-total-preview{font-size:.82rem;font-weight:700;color:#0f172a;margin-left:auto;}

.e-empty-items{text-align:center;padding:1.2rem;color:#94a3b8;font-size:.83rem;}

#editAlertMsg{display:none;font-size:.82rem;margin-top:.6rem;padding:.55rem .8rem;border-radius:8px;color:#dc2626;background:#fef2f2;border:1px solid #fecaca;}

@media print {
    table td, table th {
        color: #000 !important;
        border-color: #000 !important; /* Bordes más definidos en papel */
    }
/* 1. ELIMINAR CHAT, FOOTER Y ELEMENTOS DE NAVEGACIÓN */
    footer, .footer, #footer, 
    [class*="chat"], [id*="chat"], .burbuja-chat, /* Esto busca cualquier cosa que diga "chat" */
    nav, .sidebar, .navbar, .page-header, .toolbar, .paginacion, .btn-acc { 
        display: none !important; 
    }
    /* Ocultar todo lo que no sea el contenido principal */
    nav, .sidebar, .navbar, .page-header, .toolbar, .summary-bar, 
    .paginacion, #toast, .modal-overlay, .btn-acc, th:last-child, td:last-child { 
        display: none !important; 
    }
    .table-card, .table-responsive {
        box-shadow: none !important;
        border: none !important;
        overflow: visible !important; /* Evita que la tabla genere scroll interno */
        width: 100% !important;
        margin: 0 !important;
    }
    .badge-mp, .badge-desc, .badge {
        background: none !important;
        color: #000 !important;
        border: none !important;
        padding: 0 !important;
        font-weight: normal !important;
        box-shadow: none !important;
        display: inline !important;
        text-transform: none !important;
    }
    table i.bi {
        display: none !important;
    }

    th:nth-child(5), td:nth-child(5),
    th:last-child, td:last-child { 
        display: none !important; 
    }

    /* Ajuste opcional: Expandir las otras columnas para ocupar el espacio liberado */
    table { width: 100% !important; }

    nav, .sidebar, .navbar, .page-header, .toolbar, .paginacion { display: none !important; }
    .print-only-block { display: block !important; }

    /* Mostrar bloques de reporte */
    .print-only-block { display: block !important; }

    /* Ajustes de página */
    @page { size: letter; margin: 1.5cm; }
    
    body { background: #fff !important; color: #000 !important; font-size: 10pt !important; padding: 0 !important; }
    
    .table-card { box-shadow: none !important; border: none !important; overflow: visible !important; }
    
    table { width: 100% !important; border-collapse: collapse !important; margin-top: 10px; }
    
    thead th { 
        background-color: #f1f5f9 !important; 
        color: #1e293b !important; 
        border-bottom: 2px solid #cbd5e1 !important;

    }
    
    tbody tr { border-bottom: 1px solid #e2e8f0 !important; }
    
    td, th { padding: 8px !important; text-align: left !important; }

    /* Forzar que los textos sean negros para mejor legibilidad en papel */
    strong, .num, td { color: #000 !important; }

    /* Evitar que una fila se corte entre dos páginas */
    tr { page-break-inside: avoid; }
}

</style>

<!-- Resumen -->

<div class="summary-bar">

  <div class="summary-chip"><i class="bi bi-calendar-check ico text-success"></i><span class="num"><?= number_format((int)$statHoy['cnt']) ?></span><span class="lbl">Facturas hoy</span></div>

  <div class="summary-chip"><i class="bi bi-currency-dollar ico text-success"></i><span class="num">$<?= number_format((float)$statHoy['tot'],0,',','.') ?></span><span class="lbl">Ventas hoy</span></div>

  <div class="summary-chip"><i class="bi bi-calendar3 ico text-primary"></i><span class="num"><?= number_format((int)$statMes['cnt']) ?></span><span class="lbl">Facturas este mes</span></div>

  <div class="summary-chip"><i class="bi bi-graph-up ico text-primary"></i><span class="num">$<?= number_format((float)$statMes['tot'],0,',','.') ?></span><span class="lbl">Ventas este mes</span></div>

  <div class="summary-chip"><i class="bi bi-receipt ico" style="color:#7c3aed"></i><span class="num"><?= number_format((int)$statTotal['cnt']) ?></span><span class="lbl">Total facturas</span></div>

</div>

<!-- Toolbar -->

<div class="toolbar">

  <div class="toolbar-left">

    <div class="search-wrap">

      <i class="bi bi-search"></i>

      <input type="text" id="buscar" placeholder="Buscar por cliente, cajero o #…">

    </div>

    <select class="filtro" id="filtroPeriodo">

      <option value="">Todo el tiempo</option>

      <option value="hoy">Hoy</option>

      <option value="semana">Esta semana</option>

      <option value="mes">Este mes</option>

    </select>

    <input type="date" class="filtro-fecha" id="filtroDesde" title="Desde">

    <input type="date" class="filtro-fecha" id="filtroHasta" title="Hasta">

  </div>

  <div class="toolbar-right">

   <!-- <button class="btn-export" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir listado</button> -->

    <button class="btn-export" onclick="imprimirListadoProfesional()"><i class="bi bi-filetype-pdf"></i> Exportar reporte</button>

    <a href="agg.php" class="btn-add"><i class="bi bi-plus-circle"></i> Nueva factura</a>

  </div>

</div>

<!-- Tabla -->

<div class="table-card">



  <div id="reportHeaderPrint" class="print-only-block" style="display:none;">
      <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:2px solid #1e3a5f; padding-bottom:10px; margin-bottom:20px;">
          <div>
              <h1 style="margin:0; color:#1e3a5f; font-size:24px;">Farmy - Reporte de Facturación</h1>
              <p style="margin:2px 0; color:#64748b; font-size:12px;">Farmacia Profesional · NIT: 000.000.000-0</p>
              <p id="printFiltrosAplicados" style="margin:2px 0; font-size:11px; color:#475569;"></p>
          </div>
          <div style="text-align:right;">
              <p style="margin:0; font-weight:bold; font-size:12px;">Fecha de generación:</p>
              <p style="margin:0; font-size:12px;"><?= date('d/m/Y H:i') ?></p>
          </div>
      </div>
  </div>



  <div class="table-responsive">

    <table>

      <thead>

        <tr>

          <th class="sortable" data-col="id">#</th>

          <th class="sortable" data-col="cliente">Cliente</th>

          <th class="sortable" data-col="cajero">Cajero</th>

          <th>Método</th>



          <th class="sortable" data-col="total">Total</th>

          <th>Descuento</th>

          <th class="sortable" data-col="creado_en">Fecha</th>

          <th>Acciones</th>

        </tr>

      </thead>

      <tbody id="tbodyFacturas">

        <tr><td colspan="9" style="text-align:center;padding:2.5rem;color:#94a3b8">Cargando facturas…</td></tr>

      </tbody>

    </table>

  </div>

  <div class="paginacion" id="paginacion">

    <span id="paginfoText">—</span>

    <div class="pag-btns" id="pagBtns"></div>

  </div>

</div>

<!-- Área de impresión oculta (se hace visible al imprimir) -->
<div id="printArea" style="display:none;"></div>

<!-- ══ MODAL VER ══════════════════════════════════════════════ -->

<div class="modal-overlay" id="modalDetalle">

  <div class="modal-box" style="max-width:720px;">

    <button class="modal-close" onclick="cerrarModal('modalDetalle')">&times;</button>

    <p class="modal-title"><i class="bi bi-receipt-cutoff" style="color:#1e3a5f"></i> Vista de Factura</p>

    <div id="modalContent">Cargando…</div>

    <div class="modal-footer-btns">

      <button class="btn-imprimir" onclick="imprimirFactura()"><i class="bi bi-filetype-pdf"></i> Exportar</button>

      <button class="btn-cerrar-m" onclick="cerrarModal('modalDetalle')">Cerrar</button>

    </div>

  </div>

</div>

<!-- ══ MODAL EDITAR ═══════════════════════════════════════════ -->

<div class="modal-overlay" id="modalEditar">

  <div class="modal-box" style="max-width:760px;">

    <button class="modal-close" onclick="cerrarModal('modalEditar')">&times;</button>

    <p class="modal-title"><i class="bi bi-pencil-square" style="color:#f59e0b"></i> Editar Factura <span id="editFacturaId" style="color:#94a3b8;font-weight:400;font-size:.9rem;margin-left:.3rem"></span></p>

    <!-- Datos del cliente -->

    <div class="edit-section">

      <div class="edit-section-title"><i class="bi bi-person-vcard"></i> Datos del cliente</div>

      <div class="fg-grid-e">

        <div class="fg-e fg-full"><label>Nombre del cliente</label><input type="text" id="eCliente" placeholder="Cliente general"></div>

        <div class="fg-e"><label>Celular</label><input type="tel" id="eCelular" placeholder="3001234567"></div>

        <div class="fg-e"><label>Dirección</label><input type="text" id="eDireccion" placeholder="Cra 45 # 12-30"></div>

        <div class="fg-e fg-full"><label>Descripción / Observaciones</label><textarea id="eDescripcion" rows="2" placeholder="Notas adicionales…"></textarea></div>

      </div>

    </div>

    <!-- Método de pago -->

    <div class="edit-section">

      <div class="edit-section-title"><i class="bi bi-credit-card"></i> Método de pago</div>

      <div class="metodo-grid-e">

        <div class="metodo-opt-e"><input type="radio" name="eMetodoPago" id="emp-efectivo" value="efectivo"><label class="metodo-label-e" for="emp-efectivo"><i class="bi bi-cash-coin"></i>Efectivo</label></div>

        <div class="metodo-opt-e"><input type="radio" name="eMetodoPago" id="emp-tarjeta" value="tarjeta"><label class="metodo-label-e" for="emp-tarjeta"><i class="bi bi-credit-card-2-front"></i>Tarjeta</label></div>

        <div class="metodo-opt-e"><input type="radio" name="eMetodoPago" id="emp-transferencia" value="transferencia"><label class="metodo-label-e" for="emp-transferencia"><i class="bi bi-bank"></i>Transferencia</label></div>

      </div>

    </div>

    <!-- Productos -->

    <div class="edit-section">

      <div class="edit-section-title"><i class="bi bi-list-check"></i> Productos</div>

      <div class="e-med-wrap">

        <i class="bi bi-search e-med-icon"></i>

        <input type="text" id="eBuscarMed" class="e-med-input" placeholder="Buscar producto para agregar…" autocomplete="off"

               style="padding:.46rem .8rem .46rem 2rem;border:1.5px solid #e2e8f0;border-radius:9px;font-size:.87rem;outline:none;background:#fafafa;transition:border-color .2s;width:100%;box-sizing:border-box;">

        <div class="e-dropdown" id="eDropdown"></div>

      </div>

      <div style="overflow-x:auto;">

        <table class="edit-items-table">

          <thead><tr><th>Medicina</th><th>Precio</th><th>Cant.</th><th>Desc.%</th><th>Subtotal</th><th></th></tr></thead>

          <tbody id="eItemsTbody"></tbody>

        </table>

        <div id="eEmptyItems" class="e-empty-items" style="display:none;"><i class="bi bi-cart-x"></i> Sin productos</div>

      </div>

      <!-- Descuento global en editar -->

      <div class="desc-global-e-wrap">

        <div class="desc-global-e-label"><i class="bi bi-tag"></i> Descuento general sobre el total</div>

        <div class="desc-global-e-inner">

          <input type="number" id="eDescGlobal" class="desc-global-e-input" min="0" max="100" step="0.5" value="0" oninput="renderEditItems()">

          <span style="font-size:.85rem;color:#78350f;font-weight:600;">%</span>

          <span class="e-total-preview">Total: <span id="eTotalPreview">$0</span></span>

        </div>

      </div>

    </div>

    <div id="editAlertMsg"></div>

    <div class="modal-footer-btns">

      <button class="btn-guardar" id="btnGuardar" onclick="guardarEdicion()">

        <i class="bi bi-check-lg"></i> Guardar cambios</button>

      <button class="btn-cerrar-m" onclick="cerrarModal('modalEditar')">Cancelar</button>

    </div>

  </div>

</div>

<div id="toast"></div>

<script>
  function imprimirListadoProfesional() {
    // 1. Obtener los datos que están actualmente filtrados en la tabla
    const totalDinero = filtradas.reduce((sum, f) => sum + parseFloat(f.total), 0);
    const totalFacturas = filtradas.length;
    
    // 2. Preparar el texto de los filtros para el encabezado
    const buscador = document.getElementById('buscar').value;
    const periodo = document.getElementById('filtroPeriodo').value || 'Todo el tiempo';
    const txtFiltros = `Filtros: Periodo: ${periodo} ${buscador ? `| Búsqueda: "${buscador}"` : ''}`;
    
    const infoFiltros = document.getElementById('printFiltrosAplicados');
    if(infoFiltros) infoFiltros.textContent = txtFiltros;

    // 3. Crear o actualizar un resumen al final de la tabla para la impresión
    let resumen = document.getElementById('printSummaryNode');
    if (!resumen) {
        resumen = document.createElement('div');
        resumen.id = 'printSummaryNode';
        resumen.className = 'print-only-block';
        resumen.style.display = 'none';
        document.querySelector('.table-card').appendChild(resumen);
    }
    
    resumen.innerHTML = `
        <div style="margin-top:20px; border-top:2px solid #1e3a5f; padding-top:10px; display:flex; justify-content:flex-end;">
            <div style="text-align:right; width:250px;">
                <p style="margin:2px 0; font-size:12px;">Total de Facturas: <strong>${totalFacturas}</strong></p>
                <p style="margin:2px 0; font-size:16px; color:#1e3a5f;">Total bruto: <strong>${fmt.format(totalDinero)}</strong></p>
            </div>
        </div>
    `;

    // 4. Ejecutar la impresión
    window.print();
  }

// ── Constantes ────────────────────────────────────────────────

const catalogo  = <?= json_encode($medicinas) ?>;

const esAdmin   = <?= $esAdmin ? 'true' : 'false' ?>;

const POR_PAGINA = 20;

const fmt = new Intl.NumberFormat('es-CO',{style:'currency',currency:'COP',minimumFractionDigits:0});

const MP_ICONO = {efectivo:'bi-cash-coin',tarjeta:'bi-credit-card-2-front',transferencia:'bi-bank'};

const MP_LABEL = {efectivo:'Efectivo',tarjeta:'Tarjeta',transferencia:'Transferencia'};

const MP_CLS   = {efectivo:'mp-efectivo',tarjeta:'mp-tarjeta',transferencia:'mp-transferencia'};

// ── Estado global ─────────────────────────────────────────────

let facturas      = [];

let filtradas     = [];

let sortCol       = 'id';

let sortDir       = 'desc';

let pagActual     = 1;

let facturaActual = null;

let facturaHtmlActual = '';

// Estado del modal de edición

let editItems     = [];

let editFacturaId = null;

// ── Cargar facturas ───────────────────────────────────────────

async function cargarFacturas() {

  try {

    const res  = await fetch('../../api/facturas/listar.php');

    const data = await res.json();

    if (data.success){ facturas = data.facturas ?? []; aplicarFiltros(); }

    else mostrarError(data.error || 'Error al cargar');

  } catch { mostrarError('Error de conexión.'); }

}

function mostrarError(msg) {

  document.getElementById('tbodyFacturas').innerHTML =

    `<tr><td colspan="9"><div class="empty-state"><i class="bi bi-exclamation-circle"></i>${esc(msg)}</div></td></tr>`;

}

// ── Filtros ───────────────────────────────────────────────────

function aplicarFiltros() {

  const q       = document.getElementById('buscar').value.toLowerCase();

  const periodo = document.getElementById('filtroPeriodo').value;

  const desde   = document.getElementById('filtroDesde').value;

  const hasta   = document.getElementById('filtroHasta').value;

  const hoy = new Date(); hoy.setHours(0,0,0,0);

  const manana = new Date(hoy); manana.setDate(manana.getDate()+1);

  filtradas = facturas.filter(f => {

    if (q && !(String(f.id).includes(q)||(f.cliente||'').toLowerCase().includes(q)||(f.cajero||'').toLowerCase().includes(q))) return false;

    const fd = new Date(f.creado_en);

    if (periodo==='hoy'&&(fd<hoy||fd>=manana)) return false;

    if (periodo==='semana'){ const s=new Date(hoy);s.setDate(s.getDate()-7);if(fd<s)return false; }

    if (periodo==='mes'){ const m=new Date(hoy.getFullYear(),hoy.getMonth(),1);if(fd<m)return false; }

    if (desde&&fd<new Date(desde)) return false;

    if (hasta){ const h=new Date(hasta);h.setDate(h.getDate()+1);if(fd>=h)return false; }

    return true;

  });

  pagActual=1; renderTabla();

}

// ── Render tabla ──────────────────────────────────────────────

function renderTabla() {
  const sorted  = ordenar(filtradas);
  const total   = sorted.length;
  const paginas = Math.ceil(total/POR_PAGINA)||1;
  if (pagActual>paginas) pagActual=paginas;
  const inicio  = (pagActual-1)*POR_PAGINA;
  const pagina  = sorted.slice(inicio, inicio+POR_PAGINA);
  const tbody   = document.getElementById('tbodyFacturas');

  if (!pagina.length) {
    tbody.innerHTML=`<tr><td colspan="9"><div class="empty-state"><i class="bi bi-receipt"></i>No se encontraron facturas con esos filtros.</div></td></tr>`;
  } else {
    tbody.innerHTML = pagina.map(f => {
      const dt  = new Date(f.creado_en);
      const fdt = dt.toLocaleDateString('es-CO',{day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'});
      const dg  = parseFloat(f.descuento_global)||0;
      const sa  = parseFloat(f.subtotal_antes)||parseFloat(f.total);
      const mp  = f.metodo_pago||'efectivo';

      // ── LÓGICA DE PERMISOS PARA BOTONES ──
      // El botón "Ver" siempre es visible
      const btnVer = `<button class="btn-acc btn-ver" onclick="verDetalle(${f.id})"><i class="bi bi-eye"></i> Ver</button>`;
      
      // El botón "Editar" y "Borrar" solo se generan si el usuario es Admin
      const accionesAdmin = esAdmin 
        ? `<button class="btn-acc btn-editar" onclick="abrirEditar(${f.id})"><i class="bi bi-pencil"></i> Editar</button>
           <button class="btn-acc btn-borrar" onclick="eliminarFactura(${f.id})"><i class="bi bi-trash3"></i></button>` 
        : '';

      return `<tr>
        <td style="color:#94a3b8;font-weight:600;">#${f.id}</td>
        <td>
          <strong>${esc(f.cliente||'Cliente general')}</strong>
          ${f.celular?`<br><span style="font-size:.75rem;color:#64748b"><i class="bi bi-phone"></i> ${esc(f.celular)}</span>`:''}
        </td>
        <td>${esc(f.cajero||'—')}</td>
        <td><span class="badge-mp ${MP_CLS[mp]||'mp-efectivo'}"><i class="bi ${MP_ICONO[mp]||'bi-cash-coin'}"></i>${MP_LABEL[mp]||mp}</span></td>
        <td>
          <strong>${fmt.format(f.total)}</strong>
          ${dg>0?`<br><span style="font-size:.72rem;color:#94a3b8;text-decoration:line-through;">${fmt.format(sa)}</span>`:''}
        </td>
        <td>${dg > 0 ? `<span class="badge-desc">-${dg}%</span>` : '—'}</td>
        <td style="font-size:.84rem;color:#475569;">${fdt}</td>
        <td>
          <div class="acciones">
            ${btnVer}
            ${accionesAdmin}
          </div>
        </td>
      </tr>`;
    }).join('');
  }

  document.getElementById('paginfoText').textContent =

    total ? `Mostrando ${inicio+1}–${Math.min(inicio+POR_PAGINA,total)} de ${total}` : '0 facturas';

  let btns='';

  btns+=`<button class="btn-pag" onclick="irPagina(${pagActual-1})" ${pagActual===1?'disabled':''}><i class="bi bi-chevron-left"></i></button>`;

  for(let p=Math.max(1,pagActual-2);p<=Math.min(paginas,pagActual+2);p++){

    btns+=`<button class="btn-pag ${p===pagActual?'active':''}" onclick="irPagina(${p})">${p}</button>`;

  }

  btns+=`<button class="btn-pag" onclick="irPagina(${pagActual+1})" ${pagActual===paginas?'disabled':''}><i class="bi bi-chevron-right"></i></button>`;

  document.getElementById('pagBtns').innerHTML=btns;

}

function ordenar(lista){

  return [...lista].sort((a,b)=>{

    let va=a[sortCol]??'',vb=b[sortCol]??'';

    if(['total','id','items'].includes(sortCol)){va=parseFloat(va)||0;vb=parseFloat(vb)||0;}

    else if(sortCol==='creado_en'){va=new Date(va);vb=new Date(vb);}

    else{va=String(va).toLowerCase();vb=String(vb).toLowerCase();}

    if(va<vb)return sortDir==='asc'?-1:1;

    if(va>vb)return sortDir==='asc'?1:-1;

    return 0;

  });

}

function irPagina(p){ const mx=Math.ceil(filtradas.length/POR_PAGINA)||1; if(p<1||p>mx)return; pagActual=p; renderTabla(); }

// ══ MODAL VER — Factura profesional ══════════════════════════

async function verDetalle(id) {

  facturaActual = id;

  document.getElementById('modalContent').innerHTML = '<p style="text-align:center;padding:2rem;color:#94a3b8">Cargando…</p>';

  abrirModal('modalDetalle');

  try {

    const res  = await fetch(`../../api/facturas/detalle.php?id=${id}`);

    const data = await res.json();

    if (!data.success){ document.getElementById('modalContent').innerHTML=`<p style="color:#dc2626">${esc(data.error||'Error')}</p>`; return; }

    const f  = data.factura;

    const d  = data.detalle ?? [];

    const dt = new Date(f.creado_en);

    const dg = parseFloat(f.descuento_global)||0;

    const sa = parseFloat(f.subtotal_antes)||parseFloat(f.total);

    const mp = f.metodo_pago||'efectivo';

    const fechaLarga = dt.toLocaleDateString('es-CO',{weekday:'long',day:'2-digit',month:'long',year:'numeric'});

    const horaStr    = dt.toLocaleTimeString('es-CO',{hour:'2-digit',minute:'2-digit'});

    // Filas de productos
    const filas = d.map(item=>{

      const desc=parseFloat(item.descuento)||0;

      const dh  = item.descuento_habilitado===true||item.descuento_habilitado==='true'||item.descuento_habilitado===1;

      const badgeDesc = !dh
        ? `<span class="inv-prod-nodesc">Sin desc.</span>`
        : desc>0 ? `<span class="inv-prod-badge">-${desc}%</span>` : '';

      return `<tr>
        <td><span class="inv-prod-name">${esc(item.nombre)}</span>${badgeDesc}</td>
        <td class="center">${item.cantidad}</td>
        <td class="right inv-price-unit">${fmt.format(item.precio_unit)}</td>
        <td class="right">${desc>0&&dh?`<small style="color:#15803d;display:block;font-size:.7rem">-${desc}%</small>`:''}
        <span class="inv-sub-val">${fmt.format(item.subtotal)}</span></td>
      </tr>`;

    }).join('');

    // Bloque totales
    let totalRows = '';

    if(dg>0) totalRows += `
      <div class="inv-total-row"><span>Subtotal</span><span>${fmt.format(sa)}</span></div>
      <div class="inv-total-row desc-row"><span><i class="bi bi-tag-fill"></i> Descuento general (${dg}%)</span><span>-${fmt.format(sa-parseFloat(f.total))}</span></div>`;

    d.filter(it=>parseFloat(it.descuento)>0&&(it.descuento_habilitado===true||it.descuento_habilitado==='true'||it.descuento_habilitado===1)).forEach(it=>{
      const ahorro=(parseFloat(it.precio_unit)*parseFloat(it.descuento)/100)*it.cantidad;
      totalRows += `<div class="inv-total-row desc-row"><span><i class="bi bi-tag"></i> Desc. ${esc(it.nombre)} (${it.descuento}%)</span><span>-${fmt.format(ahorro)}</span></div>`;
    });

    totalRows += `<div class="inv-total-row grand-total"><span>TOTAL A PAGAR</span><span>${fmt.format(f.total)}</span></div>`;

    const notasHtml = f.descripcion
      ? `<div class="inv-notes"><div class="inv-notes-label"><i class="bi bi-chat-left-text"></i> Observaciones</div>${esc(f.descripcion)}</div>`
      : '';

    const html = `
    <div class="invoice-wrap">

      <!-- Cabecera -->
      <div class="inv-head">
        <div class="inv-brand">
          <div class="inv-brand-logo">
            <div class="inv-brand-icon"><i class="bi bi-capsule-pill"></i></div>
            <div class="inv-brand-name">Farmy</div>
          </div>
          <div class="inv-brand-sub">Sistema de Gestión de Farmacia &nbsp;·&nbsp; NIT 000.000.000-0</div>
        </div>
        <div class="inv-number-block">
          <div class="inv-label">Factura de Venta</div>
          <div class="inv-number">#${String(f.id).padStart(5,'0')}</div>
          <div class="inv-date"><i class="bi bi-calendar3"></i> ${fechaLarga}<br><i class="bi bi-clock"></i> ${horaStr}</div>
        </div>
      </div>

      <!-- Banda de estado -->
      <div class="inv-status-bar">
        <div class="mp-info"><i class="bi ${MP_ICONO[mp]||'bi-cash-coin'}"></i> ${MP_LABEL[mp]||mp}</div>
        <span class="status-pill">✓ PAGADA</span>
        ${f.cajero?`<span style="opacity:.8;font-size:.78rem"><i class="bi bi-person-badge"></i> Cajero: ${esc(f.cajero)}</span>`:''}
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
          <div class="inv-party-name">${esc(f.cliente||'Cliente general')}</div>
          ${f.celular?`<div class="inv-party-detail"><i class="bi bi-phone"></i> ${esc(f.celular)}</div>`:''}
          ${f.direccion?`<div class="inv-party-detail"><i class="bi bi-geo-alt"></i> ${esc(f.direccion)}</div>`:''}
        </div>
      </div>

      ${notasHtml}

      <!-- Tabla de productos -->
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
          <tbody>
            ${filas||'<tr><td colspan="4" style="text-align:center;padding:1.5rem;color:#94a3b8">Sin ítems registrados</td></tr>'}
          </tbody>
        </table>
      </div>

      <!-- Totales -->
      <div class="inv-totals">
        <div class="inv-totals-box">
          ${totalRows}
        </div>
      </div>

      <!-- Pie -->
      <div class="inv-footer">
        <strong>Farmy — Sistema de Gestión de Farmacia</strong><br>
        Gracias por su compra. Este documento es un comprobante de venta válido.<br>
        ${f.actualizado_en?`<span style="font-size:.7rem">Última modificación: ${new Date(f.actualizado_en).toLocaleString('es-CO')}</span>`:''}
      </div>

    </div>`;

    document.getElementById('modalContent').innerHTML = html;

    // Guardar HTML para impresión
    facturaHtmlActual = html;

  } catch { document.getElementById('modalContent').innerHTML=`<p style="color:#dc2626">Error de conexión.</p>`; }

}

function imprimirFactura() {

  if (!facturaHtmlActual) return;

  const v = window.open('','_blank','width=820,height:900');

  v.document.write(`<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Factura #${facturaActual} — Farmy</title>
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
    ${facturaHtmlActual}
  </div>
  <script>window.onload=function(){window.print();};<\/script>
</body>
</html>`);

  v.document.close();

}

// ══ MODAL EDITAR ══════════════════════════════════════════════

async function abrirEditar(id) {


  // Bloqueo de seguridad preventivo en el cliente
  if (!esAdmin) {
    toast('No tienes permisos para editar facturas', 'error');
    return;
  }

  editFacturaId = id;

  editItems     = [];

  document.getElementById('editFacturaId').textContent = `#${id}`;

  document.getElementById('editAlertMsg').style.display = 'none';

  document.getElementById('eItemsTbody').innerHTML = '';

  document.getElementById('eEmptyItems').style.display = 'none';

  document.getElementById('eDescGlobal').value = '0';

  document.getElementById('eTotalPreview').textContent = '$0';

  abrirModal('modalEditar');

  try {

    const res  = await fetch(`../../api/facturas/detalle.php?id=${id}`);

    const data = await res.json();

    if (!data.success){ toast(data.error||'Error al cargar factura','error'); cerrarModal('modalEditar'); return; }

    const f = data.factura;

    const d = data.detalle ?? [];

    // Poblar campos de cliente

    document.getElementById('eCliente').value    = f.cliente    || '';

    document.getElementById('eCelular').value    = f.celular    || '';

    document.getElementById('eDireccion').value  = f.direccion  || '';

    document.getElementById('eDescripcion').value= f.descripcion|| '';

    // Método de pago

    const mp = f.metodo_pago || 'efectivo';

    const radioMp = document.querySelector(`input[name=eMetodoPago][value="${mp}"]`);

    if (radioMp) radioMp.checked = true;

    // Descuento global

    document.getElementById('eDescGlobal').value = parseFloat(f.descuento_global)||0;

    // Ítems

    editItems = d.map(item => ({

      medicina_id : item.medicina_id,

      nombre      : item.nombre,

      precio      : parseFloat(item.precio_unit),

      stock       : parseInt(item.stock_actual)||999,

      cantidad    : parseInt(item.cantidad),

      descuento   : parseFloat(item.descuento)||0,

      descHabil   : item.descuento_habilitado===true||item.descuento_habilitado==='true'||item.descuento_habilitado===1,

    }));

    renderEditItems();

  } catch { toast('Error de conexión','error'); cerrarModal('modalEditar'); }

}

// Buscador en modal editar

const eBuscar   = document.getElementById('eBuscarMed');

const eDropdown = document.getElementById('eDropdown');

eBuscar.addEventListener('input', function(){

  const q = this.value.toLowerCase().trim();

  if (!q){ eDropdown.style.display='none'; return; }

  const fil = catalogo.filter(m=>m.nombre.toLowerCase().includes(q)||(m.categoria||'').toLowerCase().includes(q)).slice(0,10);

  eDropdown.innerHTML = fil.length ? fil.map(m=>{

    const noStock = m.stock<=0;

    return `<div class="e-med-opt${noStock?' disabled':''}" ${!noStock?`onclick='eAgregarItem(${JSON.stringify(m)})'`:''}>

      <span>${esc(m.nombre)} ${m.categoria?`<small style="color:#94a3b8">(${esc(m.categoria)})</small>`:''}${noStock?' <span style="color:#ef4444;font-size:.75rem">Agotada</span>':''}</span>

      <span style="font-weight:700;color:#2563eb;font-size:.82rem">${fmt.format(m.precio)}</span>

    </div>`;

  }).join('') : '<div class="e-med-opt disabled">Sin resultados</div>';

  eDropdown.style.display='block';

});

document.addEventListener('click', e=>{ if(!e.target.closest('.e-med-wrap')) eDropdown.style.display='none'; });

function eAgregarItem(med) {

  const ex = editItems.find(i=>i.medicina_id==med.id);

  if (ex){ ex.stock>ex.cantidad?ex.cantidad++:toast('Stock máximo alcanzado','error'); }

  else editItems.push({ medicina_id:med.id, nombre:med.nombre, precio:+med.precio, stock:+med.stock, cantidad:1, descuento:0, descHabil:true });

  eBuscar.value=''; eDropdown.style.display='none'; renderEditItems();

}

function renderEditItems() {

  const tbody   = document.getElementById('eItemsTbody');

  const emptyEl = document.getElementById('eEmptyItems');

  const dg      = Math.max(0,Math.min(100,parseFloat(document.getElementById('eDescGlobal').value)||0));

  if (!editItems.length){ tbody.innerHTML=''; emptyEl.style.display='block'; document.getElementById('eTotalPreview').textContent='$0'; return; }

  emptyEl.style.display='none';

  let suma=0;

  tbody.innerHTML = editItems.map((it,idx)=>{

    const da  = it.descHabil?it.descuento:0;

    const sub = it.precio*(1-da/100)*it.cantidad;

    suma += sub;

    return `<tr>

      <td><strong>${esc(it.nombre)}</strong></td>

      <td>${fmt.format(it.precio)}</td>

      <td><input class="e-qty" type="number" min="1" max="${it.stock}" value="${it.cantidad}" oninput="eQty(${idx},this.value)"></td>

      <td>

        <input class="e-desc" type="number" min="0" max="100" step="0.5" value="${it.descuento}" ${!it.descHabil?'disabled':''} oninput="eDescChange(${idx},this.value)">

        <label class="e-no-desc"><input type="checkbox" ${!it.descHabil?'checked':''} onchange="eToggleDesc(${idx},this.checked)"> S/D</label>

      </td>

      <td><strong>${fmt.format(sub)}</strong>${da>0?`<br><small style="color:#16a34a;font-size:.7rem">-${da}%</small>`:''}</td>

      <td><button class="e-rm" onclick="eQuitarItem(${idx})"><i class="bi bi-trash3"></i></button></td>

    </tr>`;

  }).join('');

  const total = suma*(1-dg/100);

  document.getElementById('eTotalPreview').textContent = fmt.format(total);

}

function eQty(idx,v){ const n=parseInt(v)||1; editItems[idx].cantidad=Math.max(1,Math.min(n,editItems[idx].stock)); renderEditItems(); }

function eDescChange(idx,v){ editItems[idx].descuento=Math.max(0,Math.min(100,parseFloat(v)||0)); renderEditItems(); }

function eToggleDesc(idx,sinDesc){ editItems[idx].descHabil=!sinDesc; if(!editItems[idx].descHabil)editItems[idx].descuento=0; renderEditItems(); }

function eQuitarItem(idx){ editItems.splice(idx,1); renderEditItems(); }

async function guardarEdicion() {

  const alertEl = document.getElementById('editAlertMsg');

  alertEl.style.display='none';

  if (!editItems.length){ alertEl.textContent='Agrega al menos un producto.'; alertEl.style.display='block'; return; }

  const mp = document.querySelector('input[name=eMetodoPago]:checked')?.value;

  if (!mp){ alertEl.textContent='Selecciona un método de pago.'; alertEl.style.display='block'; return; }

  const btn = document.getElementById('btnGuardar');

  btn.disabled=true; btn.innerHTML='<i class="bi bi-hourglass-split"></i> Guardando…';

  const dg = Math.max(0,Math.min(100,parseFloat(document.getElementById('eDescGlobal').value)||0));

  const payload = {

    id              : editFacturaId,

    cliente         : document.getElementById('eCliente').value.trim()    ||'Cliente general',

    celular         : document.getElementById('eCelular').value.trim(),

    direccion       : document.getElementById('eDireccion').value.trim(),

    descripcion     : document.getElementById('eDescripcion').value.trim(),

    metodo_pago     : mp,

    descuento_global: dg,

    items: editItems.map(i=>({ medicina_id:i.medicina_id, cantidad:i.cantidad, descuento:i.descHabil?i.descuento:0, descuento_habilitado:i.descHabil }))

  };

  try {

    const res  = await fetch('../../api/facturas/editar.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)});

    const data = await res.json();

    if (data.success){

      toast('Factura actualizada correctamente','success');

      cerrarModal('modalEditar');

      cargarFacturas();

    } else {

      alertEl.textContent = data.error||'Error al guardar.';

      alertEl.style.display='block';

    }

  } catch { alertEl.textContent='Error de conexión.'; alertEl.style.display='block'; }

  btn.disabled=false; btn.innerHTML='<i class="bi bi-check-lg"></i> Guardar cambios';

}

// ── Eliminar ──────────────────────────────────────────────────

async function eliminarFactura(id) {

  if (!confirm(`¿Eliminar la factura #${id}?\nEsta acción no se puede deshacer.`)) return;

  const fd=new FormData(); fd.append('id',id);

  try {

    const res=await fetch('../../api/facturas/eliminar.php',{method:'POST',body:fd});

    const data=await res.json();

    if(data.success){toast('Factura eliminada','success');cargarFacturas();}

    else toast(data.error||'Error al eliminar','error');

  } catch { toast('Error de conexión','error'); }

}

// ── Ordenamiento ──────────────────────────────────────────────

document.querySelectorAll('thead th.sortable').forEach(th=>{

  th.addEventListener('click',()=>{

    const col=th.dataset.col;

    if(sortCol===col)sortDir=sortDir==='asc'?'desc':'asc';

    else{ sortCol=col; sortDir=(col==='id'||col==='creado_en')?'desc':'asc'; }

    document.querySelectorAll('thead th').forEach(t=>t.classList.remove('sorted-asc','sorted-desc'));

    th.classList.add(sortDir==='asc'?'sorted-asc':'sorted-desc');

    renderTabla();

  });

});

// ── Filtros events ────────────────────────────────────────────

document.getElementById('buscar').addEventListener('input', aplicarFiltros);

document.getElementById('filtroPeriodo').addEventListener('change',function(){ if(this.value){document.getElementById('filtroDesde').value='';document.getElementById('filtroHasta').value='';} aplicarFiltros(); });

document.getElementById('filtroDesde').addEventListener('change',function(){ if(this.value)document.getElementById('filtroPeriodo').value=''; aplicarFiltros(); });

document.getElementById('filtroHasta').addEventListener('change',function(){ if(this.value)document.getElementById('filtroPeriodo').value=''; aplicarFiltros(); });

// ── Utilidades ────────────────────────────────────────────────

function abrirModal(id){ document.getElementById(id).classList.add('open'); }

function cerrarModal(id){ document.getElementById(id).classList.remove('open'); }

document.querySelectorAll('.modal-overlay').forEach(m=>{ m.addEventListener('click',e=>{ if(e.target===m)m.classList.remove('open'); }); });

function esc(s){ return String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

function toast(msg,tipo='success'){ const t=document.getElementById('toast'); t.textContent=msg; t.className='show '+tipo; setTimeout(()=>t.className='',3200); }

// ── Init ──────────────────────────────────────────────────────

cargarFacturas();

</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>