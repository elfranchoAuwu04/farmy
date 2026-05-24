<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../includes/csrf.php';
requiereAdmin();




$pageTitle    = 'Gestionar Usuarios';
$pageSubtitle = 'Administra los usuarios del sistema';

require_once __DIR__ . '/../../includes/header.php';
?>

<style>
/* ── Layout ────────────────────────────────────────────────── */
.toolbar { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.75rem; margin-bottom:1.25rem; }
.search-input {
    padding:.55rem 1rem .55rem 2.5rem; border:1.5px solid #e2e8f0; border-radius:9px;
    font-size:.9rem; outline:none; width:300px; max-width:100%;
    background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%2394a3b8' viewBox='0 0 16 16'%3E%3Cpath d='M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398l3.85 3.85a1 1 0 0 0 1.415-1.415l-3.868-3.833zm-5.242 1.156a5.5 5.5 0 1 1 0-11 5.5 5.5 0 0 1 0 11z'/%3E%3C/svg%3E") no-repeat .75rem center #fff;
    transition:border-color .2s;
}
.search-input:focus { border-color:#2563eb; }

.btn-add {
    background:#2563eb; color:#fff; border:none; padding:.55rem 1.2rem;
    border-radius:9px; font-size:.9rem; font-weight:600; cursor:pointer;
    text-decoration:none; display:inline-flex; align-items:center; gap:.4rem;
    transition:background .2s;
}
.btn-add:hover { background:#1d4ed8; color:#fff; }

/* ── Tabla ─────────────────────────────────────────────────── */
.table-card { background:#fff; border-radius:14px; box-shadow:0 2px 12px rgba(0,0,0,.07); overflow:hidden; }
table { width:100%; border-collapse:collapse; }
thead { background:#f1f5f9; }
thead th { padding:.85rem 1.1rem; text-align:left; font-size:.78rem; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:.04em; }
tbody tr { border-bottom:1px solid #f1f5f9; transition:background .15s; }
tbody tr:last-child { border-bottom:none; }
tbody tr:hover { background:#f8fafc; }
tbody td { padding:.85rem 1.1rem; font-size:.88rem; color:#1e293b; vertical-align:middle; }

.badge-rol { display:inline-block; padding:.2rem .65rem; border-radius:20px; font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; }
.badge-admin     { background:#dbeafe; color:#1d4ed8; }
.badge-operativo { background:#f0fdf4; color:#15803d; }
.badge-activo   { background:#dcfce7; color:#166534; }
.badge-inactivo { background:#fee2e2; color:#991b1b; }

/* ── Acciones ──────────────────────────────────────────────── */
.acciones { display:flex; gap:.4rem; align-items:center; }
.btn-accion {
    border:none; padding:.38rem .8rem; border-radius:7px; font-size:.8rem;
    cursor:pointer; font-weight:600; display:inline-flex; align-items:center;
    gap:.3rem; transition:opacity .15s, transform .1s; text-decoration:none; white-space:nowrap;
}
.btn-accion:hover { opacity:.85; transform:translateY(-1px); }
.btn-editar  { background:#e0f2fe; color:#0369a1; }
.btn-eliminar { background:#fee2e2; color:#991b1b; }

/* ── Toast ─────────────────────────────────────────────────── */
#toast {
    position:fixed; bottom:1.5rem; right:1.5rem; background:#1e293b; color:#fff;
    padding:.75rem 1.2rem; border-radius:10px; font-size:.88rem;
    box-shadow:0 4px 16px rgba(0,0,0,.18); z-index:9999;
    opacity:0; transform:translateY(12px);
    transition:opacity .3s, transform .3s; pointer-events:none;
}
#toast.show { opacity:1; transform:translateY(0); }
#toast.success { border-left:4px solid #22c55e; }
#toast.error   { border-left:4px solid #ef4444; }

/* ── Modal base ────────────────────────────────────────────── */
.modal-overlay {
    display:none; position:fixed; inset:0;
    background:rgba(0,0,0,.48); z-index:2000;
    align-items:center; justify-content:center; padding:1rem;
}
.modal-overlay.open { display:flex; }
.modal-box {
    background:#fff; border-radius:18px; width:100%; max-width:620px;
    box-shadow:0 12px 48px rgba(0,0,0,.22); position:relative;
    max-height:92vh; display:flex; flex-direction:column; overflow:hidden;
}
.modal-header {
    padding:1.4rem 1.6rem 0;
    display:flex; align-items:center; justify-content:space-between; flex-shrink:0;
}
.modal-header h3 { margin:0; font-size:1.1rem; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:.5rem; }
.modal-close { background:none; border:none; font-size:1.4rem; cursor:pointer; color:#94a3b8; line-height:1; padding:.25rem; }
.modal-close:hover { color:#475569; }

/* ── Pestañas del modal ────────────────────────────────────── */
.modal-tabs { display:flex; gap:0; border-bottom:2px solid #f1f5f9; padding:0 1.6rem; margin-top:1.2rem; flex-shrink:0; }
.tab-btn {
    background:none; border:none; padding:.6rem 1rem; font-size:.83rem; font-weight:600;
    color:#94a3b8; cursor:pointer; border-bottom:2px solid transparent;
    margin-bottom:-2px; transition:color .2s, border-color .2s; white-space:nowrap;
    display:flex; align-items:center; gap:.35rem;
}
.tab-btn.active { color:#2563eb; border-bottom-color:#2563eb; }
.tab-btn:hover:not(.active) { color:#475569; }

/* ── Cuerpo scrollable ─────────────────────────────────────── */
.modal-body { padding:1.4rem 1.6rem; overflow-y:auto; flex:1; }
.tab-panel { display:none; }
.tab-panel.active { display:block; }

/* ── Formulario grid ───────────────────────────────────────── */
.form-grid { display:grid; grid-template-columns:1fr 1fr; gap:.9rem 1.2rem; }
.form-grid .span2 { grid-column:span 2; }
.form-group { display:flex; flex-direction:column; gap:.3rem; }
.form-group label { font-size:.78rem; font-weight:700; color:#475569; text-transform:uppercase; letter-spacing:.04em; }
.form-group input, .form-group select {
    padding:.55rem .9rem; border:1.5px solid #e2e8f0; border-radius:9px;
    font-size:.9rem; outline:none; box-sizing:border-box; background:#fafafa;
    transition:border-color .2s, background .2s;
}
.form-group input:focus, .form-group select:focus { border-color:#2563eb; background:#fff; }
.form-group input:read-only { background:#f8fafc; color:#64748b; cursor:default; border-color:#f1f5f9; }

.input-domain { display:flex; align-items:center; border:1.5px solid #e2e8f0; border-radius:9px; background:#fafafa; overflow:hidden; transition:border-color .2s; }
.input-domain:focus-within { border-color:#2563eb; background:#fff; }
.input-domain input { border:none; background:transparent; box-shadow:none; flex:1; padding:.55rem .4rem .55rem .9rem; font-size:.9rem; outline:none; width:auto; }
.domain-suffix { padding-right:.9rem; font-size:.88rem; color:#2563eb; font-weight:700; white-space:nowrap; user-select:none; }

/* ── Panel de contraseña ───────────────────────────────────── */
.pass-wrapper { position:relative; }
.pass-wrapper input { padding-right:2.8rem; }
.toggle-eye { position:absolute; right:.8rem; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:#94a3b8; font-size:1rem; }
.toggle-eye:hover { color:#2563eb; }

/* ── Panel de estado ───────────────────────────────────────── */
.estado-card {
    border-radius:12px; padding:1.2rem 1.4rem;
    display:flex; align-items:center; justify-content:space-between; gap:1rem;
    border:1.5px solid #e2e8f0; margin-bottom:1rem;
}
.estado-card .info p { margin:0; }
.estado-card .info .titulo { font-weight:700; font-size:.95rem; }
.estado-card .info .sub { font-size:.82rem; color:#64748b; }
.btn-toggle-estado {
    border:none; padding:.5rem 1.1rem; border-radius:8px; font-size:.85rem;
    font-weight:700; cursor:pointer; white-space:nowrap; transition:opacity .2s;
}
.btn-toggle-estado:hover { opacity:.85; }
.btn-activar-u   { background:#dcfce7; color:#166534; }
.btn-desactivar-u{ background:#fee2e2; color:#991b1b; }

/* ── Footer modal ──────────────────────────────────────────── */
.modal-footer { padding:1rem 1.6rem 1.4rem; display:flex; gap:.75rem; justify-content:flex-end; flex-shrink:0; border-top:1px solid #f1f5f9; }
.btn-cancel { background:#f1f5f9; color:#475569; border:none; padding:.6rem 1.3rem; border-radius:9px; font-size:.9rem; font-weight:600; cursor:pointer; }
.btn-cancel:hover { background:#e2e8f0; }
.btn-save { background:#2563eb; color:#fff; border:none; padding:.6rem 1.5rem; border-radius:9px; font-size:.9rem; font-weight:600; cursor:pointer; display:flex; align-items:center; gap:.4rem; transition:background .2s; }
.btn-save:hover { background:#1d4ed8; }
.btn-save.loading { opacity:.7; pointer-events:none; }

.modal-error { color:#dc2626; font-size:.82rem; margin-top:.75rem; display:none; padding:.5rem .75rem; background:#fef2f2; border-radius:7px; }

/* ── Modal confirmación ────────────────────────────────────── */
.modal-confirm { max-width:400px; }
.confirm-icon { font-size:2.5rem; text-align:center; margin-bottom:.5rem; }
.confirm-msg { text-align:center; font-size:.95rem; color:#475569; margin:.5rem 0 1.5rem; }
.confirm-nombre { font-weight:700; color:#0f172a; }

.empty-row td { text-align:center; padding:3rem 1rem; color:#94a3b8; }
.empty-row i { font-size:2rem; display:block; margin-bottom:.5rem; }

@media(max-width:580px) {
    .form-grid { grid-template-columns:1fr; }
    .form-grid .span2 { grid-column:span 1; }
    .modal-box { max-width:100%; }
}
</style>

<div class="toolbar">
    <input type="text" id="buscar" class="search-input" placeholder="Buscar por nombre, correo o rol…">
    <a href="agg.php" class="btn-add"><i class="bi bi-person-plus"></i> Agregar usuario</a>
</div>

<div class="table-card">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Nombre</th>
                <th>Correo</th>
                <th>Rol</th>
                <th>Estado</th>
                <th>Último acceso</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody id="tbodyUsuarios">
            <tr class="empty-row"><td colspan="7"><i class="bi bi-arrow-repeat"></i>Cargando…</td></tr>
        </tbody>
    </table>
</div>

<!-- ══════════════════════════════════════════════════════════
     MODAL EDITAR — 3 pestañas
═══════════════════════════════════════════════════════════ -->
<div class="modal-overlay" id="modalEditar">
    <div class="modal-box">
        <div class="modal-header">
            <h3><i class="bi bi-person-gear"></i> Editar Usuario</h3>
            <button class="modal-close" onclick="cerrarModal('modalEditar')">&times;</button>
        </div>

        <div class="modal-tabs">
            <button class="tab-btn active" onclick="switchTab('tabDatos')"    id="btnTabDatos">
                <i class="bi bi-person-vcard"></i> Datos personales
            </button>
            <button class="tab-btn" onclick="switchTab('tabCuenta')"  id="btnTabCuenta">
                <i class="bi bi-at"></i> Cuenta
            </button>
            <button class="tab-btn" onclick="switchTab('tabClave')"   id="btnTabClave">
                <i class="bi bi-key"></i> Contraseña
            </button>
            <button class="tab-btn" onclick="switchTab('tabEstado')"  id="btnTabEstado">
                <i class="bi bi-toggle-on"></i> Estado
            </button>
        </div>

        <div class="modal-body">
            <input type="hidden" id="editId">

            <!-- Pestaña 1: Datos personales -->
            <div class="tab-panel active" id="tabDatos">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nombre <span style="color:#ef4444">*</span></label>
                        <input type="text" id="editNombre" placeholder="Ej: Juan" maxlength="80">
                    </div>
                    <div class="form-group">
                        <label>Apellidos <span style="color:#ef4444">*</span></label>
                        <input type="text" id="editApellidos" placeholder="Ej: García López" maxlength="80">
                    </div>
                    <div class="form-group">
                        <label>Tipo de documento</label>
                        <select id="editTipoDoc">
                            <option value="CC">Cédula de ciudadanía</option>
                            <option value="TI">Tarjeta de identidad</option>
                            <option value="CE">Cédula de extranjería</option>
                            <option value="PA">Pasaporte</option>
                            <option value="NIT">NIT</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Número de documento</label>
                        <input type="text" id="editNumDoc" placeholder="Ej: 1234567890" maxlength="20">
                    </div>
                    <div class="form-group">
                        <label>Celular</label>
                        <input type="tel" id="editCelular" placeholder="Ej: 300 000 0000" maxlength="20">
                    </div>
                    <div class="form-group">
                        <label>Correo personal</label>
                        <input type="email" id="editCorreoPersonal" placeholder="correo@gmail.com" maxlength="150">
                    </div>
                    <div class="form-group">
                        <label>Fecha de nacimiento</label>
                        <input type="date" id="editFechaNac" max="<?= date('Y-m-d') ?>">
                    </div>
                </div>
                <p class="modal-error" id="errorDatos"></p>
            </div>

            <!-- Pestaña 2: Cuenta -->
            <div class="tab-panel" id="tabCuenta">
                <div class="form-grid">
                    <div class="form-group span2">
                        <label>Correo corporativo <span style="color:#ef4444">*</span></label>
                        <div class="input-domain">
                            <input type="text" id="editUsername" placeholder="nombre.apellido" autocomplete="off">
                            <span class="domain-suffix">@farmy.com</span>
                        </div>
                    </div>
                    <div class="form-group span2">
                        <label>Rol</label>
                        <select id="editRol">
                            <option value="operativo">Operativo</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>
                </div>
                <p class="modal-error" id="errorCuenta"></p>
            </div>

            <!-- Pestaña 3: Contraseña -->
            <div class="tab-panel" id="tabClave">
                <p style="font-size:.85rem;color:#64748b;margin-bottom:1.2rem;">
                    Establece una nueva contraseña para este usuario. Mínimo 8 caracteres.
                </p>
                <div class="form-grid">
                    <div class="form-group span2">
                        <label>Nueva contraseña</label>
                        <div class="pass-wrapper">
                            <input type="password" id="nuevaClave" placeholder="Mínimo 8 caracteres">
                            <button type="button" class="toggle-eye" onclick="toggleOjo('nuevaClave',this)"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    <div class="form-group span2">
                        <label>Confirmar contraseña</label>
                        <div class="pass-wrapper">
                            <input type="password" id="confirmarClave" placeholder="Repite la contraseña">
                            <button type="button" class="toggle-eye" onclick="toggleOjo('confirmarClave',this)"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                </div>
                <p class="modal-error" id="errorClave"></p>
            </div>

            <!-- Pestaña 4: Estado -->
            <div class="tab-panel" id="tabEstado">
                <div class="estado-card" id="estadoCard">
                    <div class="info">
                        <p class="titulo" id="estadoTitulo">—</p>
                        <p class="sub"   id="estadoSub">—</p>
                    </div>
                    <button class="btn-toggle-estado" id="btnToggleEstado" onclick="toggleEstadoDesdeModal()">—</button>
                </div>
                <p style="font-size:.82rem;color:#94a3b8;">
                    <i class="bi bi-info-circle me-1"></i>
                    Un usuario inactivo no puede iniciar sesión, pero su historial de facturas se conserva.
                </p>
            </div>
        </div><!-- /modal-body -->

        <div class="modal-footer">
            <button class="btn-cancel" onclick="cerrarModal('modalEditar')">Cerrar</button>
            <button class="btn-save" id="btnGuardarModal" onclick="guardarTab()">
                <i class="bi bi-floppy"></i> Guardar
            </button>
        </div>
    </div>
</div>

<!-- Modal confirmar eliminar -->
<div class="modal-overlay" id="modalEliminar">
    <div class="modal-box modal-confirm">
        <div class="modal-header" style="justify-content:center; padding-bottom:.5rem;">
            <h3><i class="bi bi-trash3" style="color:#dc2626"></i> Eliminar usuario</h3>
        </div>
        <div class="modal-body" style="text-align:center;">
            <div class="confirm-icon">⚠️</div>
            <p class="confirm-msg">
                ¿Estás seguro de que deseas eliminar a<br>
                <span class="confirm-nombre" id="eliminarNombreConfirm">—</span>?
                <br><br>
                <small style="color:#94a3b8;">Esta acción no se puede deshacer. El historial de facturas se conservará.</small>
            </p>
            <input type="hidden" id="eliminarId">
        </div>
        <div class="modal-footer" style="justify-content:center;">
            <button class="btn-cancel" onclick="cerrarModal('modalEliminar')">Cancelar</button>
            <button class="btn-save" id="btnConfirmarEliminar" onclick="confirmarEliminar()"
                style="background:#dc2626;">
                <i class="bi bi-trash3"></i> Eliminar
            </button>
        </div>
    </div>
</div>

<div id="toast"></div>

<script>
    let usuarios = [];
    let tabActual = 'tabDatos';
    let activoActual = 1;
    const CSRF_TOKEN = '<?= csrfToken() ?>';

    /* =========================================================
    CARGAR USUARIOS
    ========================================================= */
    async function cargarUsuarios() {

        const tbody = document.getElementById('tbodyUsuarios');

        tbody.innerHTML = `
            <tr class="empty-row">
                <td colspan="7">
                    <i class="bi bi-arrow-repeat"></i>
                    Cargando usuarios...
                </td>
            </tr>
        `;

        try {

            const response = await fetch('../../api/usuarios/listar.php');
            const data = await response.json();

            usuarios = Array.isArray(data.usuarios)
                ? data.usuarios
                : [];

            renderTabla(usuarios);

        } catch (error) {

            console.error(error);

            tbody.innerHTML = `
                <tr class="empty-row">
                    <td colspan="7">
                        <i class="bi bi-exclamation-triangle"></i>
                        Error al cargar usuarios
                    </td>
                </tr>
            `;
        }
    }

    /* =========================================================
    RENDER TABLA
    ========================================================= */
    function renderTabla(lista = []) {

        const tbody = document.getElementById('tbodyUsuarios');

        if (!lista.length) {

            tbody.innerHTML = `
                <tr class="empty-row">
                    <td colspan="7">
                        <i class="bi bi-people"></i>
                        No hay usuarios registrados
                    </td>
                </tr>
            `;

            return;
        }

        tbody.innerHTML = lista.map((u, index) => {

            const nombre = esc(u.nombre || '');

            const apellidos = esc(u.apellidos || '');

            const correo = esc(
                u.correo ||
                u.email ||
                ''
            );

            const rol = esc(
                u.rol || 'operativo'
            );

            const activo = Boolean(u.activo);

            return `
                <tr>

                    <td style="color:#94a3b8;font-size:.8rem">
                        ${index + 1}
                    </td>

                    <td>
                        <div style="font-weight:600">
                            ${nombre}
                        </div>

                        ${
                            apellidos
                            ? `
                                <div style="
                                    font-size:.78rem;
                                    color:#94a3b8;
                                ">
                                    ${apellidos}
                                </div>
                            `
                            : ''
                        }
                    </td>

                    <td style="font-size:.83rem">
                        ${correo}
                    </td>

                    <td>
                        <span class="badge-rol badge-${rol}">
                            ${rol}
                        </span>
                    </td>

                    <td>
                        <span class="badge-rol badge-${activo ? 'activo' : 'inactivo'}">
                            ${activo ? 'Activo' : 'Inactivo'}
                        </span>
                    </td>

                    <td style="
                        font-size:.82rem;
                        color:#64748b;
                    ">
                        ${
                            u.ultimo_login
                            ? formatFecha(u.ultimo_login)
                            : '<span style="color:#cbd5e1">Nunca</span>'
                        }
                    </td>

                    <td>
                        <div class="acciones">

                            <button
                                class="btn-accion btn-editar"
                                onclick="abrirEditar(${u.id})"
                            >
                                <i class="bi bi-pencil-square"></i>
                                Editar
                            </button>

                            <button
                                class="btn-accion btn-eliminar"
                                onclick="abrirEliminar(${u.id})"
                            >
                                <i class="bi bi-trash3"></i>
                            </button>

                        </div>
                    </td>

                </tr>
            `;

        }).join('');
    }


    function guardarTab() {
        if (tabActual === 'tabDatos' || tabActual === 'tabCuenta') {
            guardarDatos();
        } else if (tabActual === 'tabClave') {
            guardarClave();
        }
    }




    async function guardarDatos() {
        const btn = document.getElementById('btnGuardarModal');
        const err = document.getElementById('errorDatos');

        err.style.display = 'none';

        const nombre = document.getElementById('editNombre').value.trim();
        if (!nombre) {
            err.textContent = 'El nombre es obligatorio';
            err.style.display = 'block';
            return;
        }

        const username = document.getElementById('editUsername').value.trim();
        if (!username) {
            err.textContent = 'El usuario es obligatorio';
            err.style.display = 'block';
            return;
        }

        const fd = new FormData();
        fd.append('_token', CSRF_TOKEN); // ✅ Ahora existe

        fd.append('id', document.getElementById('editId').value);
        fd.append('nombre', nombre);
        fd.append('username', username);
        fd.append('rol', document.getElementById('editRol').value);
        fd.append('apellidos', document.getElementById('editApellidos').value.trim());
        fd.append('tipo_documento', document.getElementById('editTipoDoc').value);
        fd.append('num_documento', document.getElementById('editNumDoc').value.trim());
        fd.append('celular', document.getElementById('editCelular').value.trim());
        fd.append('correo_personal', document.getElementById('editCorreoPersonal').value.trim());
        fd.append('fecha_nacimiento', document.getElementById('editFechaNac').value);

        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        btn.classList.add('loading');

        try {
            const response = await fetch('../../api/usuarios/editar.php', {
                method: 'POST',
                body: fd
            });

            const data = await response.json();

            if (data.success) {
                cerrarModal('modalEditar');
                toast('Usuario actualizado correctamente', 'success');
                cargarUsuarios();
            } else {
                document.getElementById('errorDatos').textContent = data.error || 'Error al guardar';
                document.getElementById('errorDatos').style.display = 'block';
            }
        } catch (error) {
            console.error(error);
            document.getElementById('errorDatos').textContent = 'Error de conexión';
            document.getElementById('errorDatos').style.display = 'block';
        }

        btn.innerHTML = '<i class="bi bi-floppy"></i> Guardar';
        btn.classList.remove('loading');
    }



    async function guardarClave() {
        const nuevaClave = document.getElementById('nuevaClave').value;
        const confirmarClave = document.getElementById('confirmarClave').value;
        const err = document.getElementById('errorClave');

        if (nuevaClave !== confirmarClave) {
            err.textContent = 'Las contraseñas no coinciden';
            err.style.display = 'block';
            return;
        }

        if (nuevaClave.length < 8) {
            err.textContent = 'La contraseña debe tener al menos 8 caracteres';
            err.style.display = 'block';
            return;
        }

        const fd = new FormData();
        fd.append('_token', CSRF_TOKEN);
        fd.append('id', document.getElementById('editId').value);
        fd.append('password', nuevaClave);

        const btn = document.getElementById('btnGuardarModal');
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        btn.classList.add('loading');

        try {
            const response = await fetch('../../api/usuarios/cambiar_clave.php', {
                method: 'POST',
                body: fd
            });

            const data = await response.json();

            if (data.success) {
                cerrarModal('modalEditar');
                toast('Contraseña actualizada correctamente', 'success');
                cargarUsuarios();
            } else {
                err.textContent = data.error || 'Error al cambiar contraseña';
                err.style.display = 'block';
            }
        } catch (error) {
            console.error(error);
            err.textContent = 'Error de conexión';
            err.style.display = 'block';
        }

        btn.innerHTML = '<i class="bi bi-floppy"></i> Guardar';
        btn.classList.remove('loading');
    }

    /* =========================================================
    TOGGLE ESTADO DESDE MODAL (NUEVA FUNCIÓN) ✅
    ========================================================= */
    async function toggleEstadoDesdeModal() {
        const nuevoEstado = activoActual === 1 ? 0 : 1;
        const id = document.getElementById('editId').value;
        const fd = new FormData();
        fd.append('_token', CSRF_TOKEN);
        fd.append('id', id);
        fd.append('activo', nuevoEstado);

        try {
            const response = await fetch('../../api/usuarios/toggle_estado.php', {
                method: 'POST',
                body: fd
            });

            const data = await response.json();

            if (data.success) {
                activoActual = nuevoEstado;
                refrescarPanelEstado({ activo: nuevoEstado });
                toast(`Usuario ${nuevoEstado ? 'activado' : 'desactivado'} correctamente`, 'success');
            } else {
                toast(data.error || 'Error al cambiar estado', 'error');
            }
        } catch (error) {
            console.error(error);
            toast('Error de conexión', 'error');
        }
    }

    /* =========================================================
    ABRIR ELIMINAR (NUEVA FUNCIÓN) ✅
    ========================================================= */
    function abrirEliminar(id) {
        const usuario = usuarios.find(u => u.id == id);
        if (!usuario) return;

        document.getElementById('eliminarId').value = id;
        document.getElementById('eliminarNombreConfirm').textContent = 
            `${usuario.nombre || ''} ${usuario.apellidos || ''}`.trim() || usuario.correo || 'Usuario';

        abrirModal('modalEliminar');
    }

    /* =========================================================
    CONFIRMAR ELIMINAR (NUEVA FUNCIÓN) ✅
    ========================================================= */
    async function confirmarEliminar() {
        const id = document.getElementById('eliminarId').value;
        const fd = new FormData();
        fd.append('_token', CSRF_TOKEN);
        fd.append('id', id);

        const btn = document.getElementById('btnConfirmarEliminar');
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Eliminando...';
        btn.disabled = true;

        try {
            const response = await fetch('../../api/usuarios/eliminar.php', {
                method: 'POST',
                body: fd
            });

            const data = await response.json();

            if (data.success) {
                cerrarModal('modalEliminar');
                toast('Usuario eliminado correctamente', 'success');
                cargarUsuarios();
            } else {
                toast(data.error || 'Error al eliminar', 'error');
            }
        } catch (error) {
            console.error(error);
            toast('Error de conexión', 'error');
        }

        btn.innerHTML = '<i class="bi bi-trash3"></i> Eliminar';
        btn.disabled = false;
    }

    /* =========================================================
    FUNCIONES DE UTILIDAD (AGREGAR ESTAS) ✅
    ========================================================= */
    function toggleOjo(idInput, btn) {
        const input = document.getElementById(idInput);
        const icon = btn.querySelector('i');
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    }




    /* =========================================================
    BUSCADOR
    ========================================================= */
    document
    .getElementById('buscar')
    .addEventListener('input', function () {

        const q = this.value.toLowerCase().trim();

        if (!q) {
            renderTabla(usuarios);
            return;
        }

        const filtrados = usuarios.filter(u => {

            return (

                (u.nombre || '')
                    .toLowerCase()
                    .includes(q)

                ||

                (u.apellidos || '')
                    .toLowerCase()
                    .includes(q)

                ||

                (u.correo || '')
                    .toLowerCase()
                    .includes(q)

                ||

                (u.rol || '')
                    .toLowerCase()
                    .includes(q)

            );
        });

        renderTabla(filtrados);
    });

    /* =========================================================
    ABRIR EDITAR
    ========================================================= */
    function abrirEditar(id) {

        const u = usuarios.find(x => x.id == id);

        if (!u) return;

        document.getElementById('editId').value = u.id;

        /* DATOS PERSONALES */
        document.getElementById('editNombre').value =
            u.nombre || '';

        document.getElementById('editApellidos').value =
            u.apellidos || '';

        document.getElementById('editTipoDoc').value =
            u.tipo_documento || 'CC';

        document.getElementById('editNumDoc').value =
            u.num_documento || '';

        document.getElementById('editCelular').value =
            u.celular || '';

        document.getElementById('editCorreoPersonal').value =
            u.correo_personal || '';

        document.getElementById('editFechaNac').value =
            u.fecha_nacimiento
                ? u.fecha_nacimiento.split('T')[0]
                : '';

        /* CUENTA */
        const correo = u.correo || '';

        document.getElementById('editUsername').value =
            correo.replace('@farmy.com', '');

        document.getElementById('editRol').value =
            u.rol || 'operativo';

        /* CONTRASEÑA */
        document.getElementById('nuevaClave').value = '';
        document.getElementById('confirmarClave').value = '';

        /* ESTADO */
        activoActual = Boolean(u.activo) || 0;

        refrescarPanelEstado(u);

        /* LIMPIAR ERRORES */
        [
            'errorDatos',
            'errorCuenta',
            'errorClave'
        ].forEach(id => {

            const el = document.getElementById(id);

            el.style.display = 'none';
            el.textContent = '';
        });

        switchTab('tabDatos');

        abrirModal('modalEditar');
    }

    /* =========================================================
    REFRESCAR PANEL ESTADO
    ========================================================= */
    function refrescarPanelEstado(u) {

        const activo = Boolean(u.activo);

        document.getElementById('estadoTitulo').textContent =
            activo
                ? '✅ Cuenta activa'
                : '🔴 Cuenta inactiva';

        document.getElementById('estadoSub').textContent =
            activo
                ? 'Este usuario puede iniciar sesión.'
                : 'Este usuario no puede iniciar sesión.';

        const btn = document.getElementById('btnToggleEstado');

        btn.textContent =
            activo
                ? 'Desactivar cuenta'
                : 'Activar cuenta';

        btn.className =
            'btn-toggle-estado ' +
            (
                activo
                    ? 'btn-desactivar-u'
                    : 'btn-activar-u'
            );
    }

    /* =========================================================
    SWITCH TABS
    ========================================================= */
    function switchTab(tab) {

        tabActual = tab;

        document
        .querySelectorAll('.tab-panel')
        .forEach(p => p.classList.remove('active'));

        document
        .querySelectorAll('.tab-btn')
        .forEach(b => b.classList.remove('active'));

        document
        .getElementById(tab)
        .classList.add('active');

        const map = {
            tabDatos: 'btnTabDatos',
            tabCuenta: 'btnTabCuenta',
            tabClave: 'btnTabClave',
            tabEstado: 'btnTabEstado'
        };

        document
        .getElementById(map[tab])
        .classList.add('active');

        document.getElementById(
            'btnGuardarModal'
        ).style.display =
            tab === 'tabEstado'
                ? 'none'
                : 'flex';
    }

    /* =========================================================
    GUARDAR DATOS
    ========================================================= */
    async function guardarDatos() {

        const btn = document.getElementById('btnGuardarModal');

        const err = document.getElementById('errorDatos');

        err.style.display = 'none';

        const nombre =
            document
            .getElementById('editNombre')
            .value
            .trim();

        if (!nombre) {

            err.textContent =
                'El nombre es obligatorio';

            err.style.display = 'block';

            return;
        }

        const fd = new FormData();

        fd.append('_token', CSRF_TOKEN);

        fd.append(
            'id',
            document.getElementById('editId').value
        );

        fd.append('nombre', nombre);

        fd.append(
            'username',
            document
            .getElementById('editUsername')
            .value
            .trim()
        );

        fd.append(
            'rol',
            document.getElementById('editRol').value
        );

        fd.append(
            'apellidos',
            document
            .getElementById('editApellidos')
            .value
            .trim()
        );

        fd.append(
            'tipo_documento',
            document.getElementById('editTipoDoc').value
        );

        fd.append(
            'num_documento',
            document.getElementById('editNumDoc').value.trim()
        );

        fd.append(
            'celular',
            document.getElementById('editCelular').value.trim()
        );

        fd.append(
            'correo_personal',
            document.getElementById('editCorreoPersonal').value.trim()
        );

        fd.append(
            'fecha_nacimiento',
            document.getElementById('editFechaNac').value
        );

        btn.innerHTML =
            '<span class="spinner-border spinner-border-sm"></span>';

        btn.classList.add('loading');

        try {

            const response = await fetch(
                '../../api/usuarios/editar.php',
                {
                    method: 'POST',
                    body: fd
                }
            );

            const data = await response.json();

            if (data.success) {

                cerrarModal('modalEditar');

                toast(
                    'Usuario actualizado correctamente',
                    'success'
                );

                cargarUsuarios();

            } else {

                err.textContent =
                    data.error || 'Error al guardar';

                err.style.display = 'block';
            }

        } catch (error) {

            console.error(error);

            err.textContent =
                'Error de conexión';

            err.style.display = 'block';
        }

        btn.innerHTML =
            '<i class="bi bi-floppy"></i> Guardar';

        btn.classList.remove('loading');
    }

    /* =========================================================
    UTILIDADES
    ========================================================= */
    function abrirModal(id) {
        document.getElementById(id)
            .classList.add('open');
    }

    function cerrarModal(id) {
        document.getElementById(id)
            .classList.remove('open');
    }

    function esc(str) {

        return String(str || '')
        .replace(/[&<>"']/g, s => ({
            '&':'&amp;',
            '<':'&lt;',
            '>':'&gt;',
            '"':'&quot;',
            "'":'&#39;'
        })[s]);
    }

    function formatFecha(fecha) {

        if (!fecha) return '—';

        const d = new Date(
            fecha.replace(' ', 'T')
        );

        if (isNaN(d)) return fecha;

        return d.toLocaleString('es-CO', {
            timeZone: 'America/Bogota',
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    function toast(msg, tipo = 'success') {

        const t = document.getElementById('toast');

        t.textContent = msg;

        t.className = 'show ' + tipo;

        setTimeout(() => {
            t.className = '';
        }, 3200);
    }

    /* =========================================================
    CERRAR MODAL AFUERA
    ========================================================= */
    document
    .querySelectorAll('.modal-overlay')
    .forEach(modal => {

        modal.addEventListener('click', e => {

            if (e.target === modal) {
                modal.classList.remove('open');
            }
        });
    });

    /* =========================================================
    INIT
    ========================================================= */
    cargarUsuarios();



</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>