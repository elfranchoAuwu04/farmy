let usuarios = [];

async function cargarUsuarios() {
    try {
        const res  = await fetch('../../api/usuarios/listar.php');
        const data = await res.json();
        usuarios = data.usuarios ?? [];
        renderTabla(usuarios);
    } catch {
        document.getElementById('tbodyUsuarios').innerHTML =
            '<tr><td colspan="7" class="empty-state"><i class="bi bi-exclamation-circle"></i>Error al cargar usuarios.</td></tr>';
    }
}

function renderTabla(lista) {
    const tbody = document.getElementById('tbodyUsuarios');
    if (!lista.length) {
        tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state"><i class="bi bi-people"></i>No hay usuarios registrados.</div></td></tr>';
        return;
    }
    tbody.innerHTML = lista.map((u, i) => `
        <tr>
            <td>${i + 1}</td>
            <td><strong>${esc(u.nombre)}</strong></td>
            <td>${esc(u.correo)}</td>
            <td><span class="badge-rol badge-${u.rol}">${u.rol}</span></td>
            <td><span class="badge-estado badge-${u.activo == 1 ? 'activo' : 'inactivo'}">${u.activo == 1 ? 'Activo' : 'Inactivo'}</span></td>
            <td>${u.ultimo_login ? formatFecha(u.ultimo_login) : '<span style="color:#94a3b8">Nunca</span>'}</td>
            <td>
                <div class="acciones">
                    <button class="btn-accion btn-editar" onclick="abrirEditar(${u.id})">
                        <i class="bi bi-pencil"></i> Editar
                    </button>
                    <button class="btn-accion btn-clave" onclick="abrirClave(${u.id}, '${esc(u.nombre)}')">
                        <i class="bi bi-key"></i> Clave
                    </button>
                    <button class="btn-accion ${u.activo == 1 ? 'btn-desactivar' : 'btn-activar'}"
                        onclick="toggleEstado(${u.id}, ${u.activo})">
                        <i class="bi bi-${u.activo == 1 ? 'person-slash' : 'person-check'}"></i>
                        ${u.activo == 1 ? 'Desactivar' : 'Activar'}
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
}

document.getElementById('buscar').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    renderTabla(usuarios.filter(u =>
        u.nombre.toLowerCase().includes(q) ||
        u.correo.toLowerCase().includes(q) ||
        u.rol.toLowerCase().includes(q)
    ));
});

// ── Editar ──────────────────────────────────────────────
function abrirEditar(id) {
    const u = usuarios.find(x => x.id == id);
    if (!u) return;
    document.getElementById('editId').value     = u.id;
    document.getElementById('editNombre').value  = u.nombre;
    document.getElementById('editCorreo').value  = u.correo;
    document.getElementById('editRol').value     = u.rol;
    document.getElementById('editError').style.display = 'none';
    abrirModal('modalEditar');
}

async function guardarEdicion() {
    const btn = document.getElementById('btnGuardarEditar');
    const err = document.getElementById('editError');
    err.style.display = 'none';
    btn.textContent = 'Guardando…';
    btn.classList.add('loading');

    const fd = new FormData();
    fd.append('id',     document.getElementById('editId').value);
    fd.append('nombre', document.getElementById('editNombre').value.trim());
    fd.append('correo', document.getElementById('editCorreo').value.trim());
    fd.append('rol',    document.getElementById('editRol').value);

    try {
        const res  = await fetch('../../api/usuarios/editar.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            cerrarModal('modalEditar');
            toast('Usuario actualizado correctamente', 'success');
            cargarUsuarios();
        } else {
            err.textContent = data.error || 'Error al guardar';
            err.style.display = 'block';
        }
    } catch {
        err.textContent = 'Error de conexión';
        err.style.display = 'block';
    }

    btn.textContent = 'Guardar cambios';
    btn.classList.remove('loading');
}

// ── Cambiar clave ────────────────────────────────────────
function abrirClave(id, nombre) {
    document.getElementById('claveId').value   = id;
    document.getElementById('claveNombre').textContent = nombre;
    document.getElementById('nuevaClave').value    = '';
    document.getElementById('confirmarClave').value = '';
    document.getElementById('claveError').style.display = 'none';
    abrirModal('modalClave');
}

async function guardarClave() {
    const btn = document.getElementById('btnGuardarClave');
    const err = document.getElementById('claveError');
    const nueva     = document.getElementById('nuevaClave').value;
    const confirmar = document.getElementById('confirmarClave').value;
    err.style.display = 'none';

    if (nueva.length < 8) {
        err.textContent = 'La contraseña debe tener al menos 8 caracteres.';
        err.style.display = 'block'; return;
    }
    if (nueva !== confirmar) {
        err.textContent = 'Las contraseñas no coinciden.';
        err.style.display = 'block'; return;
    }

    btn.textContent = 'Cambiando…';
    btn.classList.add('loading');

    const fd = new FormData();
    fd.append('id',       document.getElementById('claveId').value);
    fd.append('password', nueva);

    try {
        const res  = await fetch('../../api/usuarios/cambiar_clave.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            cerrarModal('modalClave');
            toast('Contraseña actualizada', 'success');
        } else {
            err.textContent = data.error || 'Error al cambiar contraseña';
            err.style.display = 'block';
        }
    } catch {
        err.textContent = 'Error de conexión';
        err.style.display = 'block';
    }

    btn.textContent = 'Cambiar contraseña';
    btn.classList.remove('loading');
}

// ── Activar / Desactivar ─────────────────────────────────
async function toggleEstado(id, activo) {
    const accion = activo == 1 ? 'desactivar' : 'activar';
    if (!confirm(`¿Seguro que quieres ${accion} este usuario?`)) return;

    const fd = new FormData();
    fd.append('id',     id);
    fd.append('activo', activo == 1 ? 0 : 1);

    try {
        const res  = await fetch('../../api/usuarios/toggle_estado.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            toast(`Usuario ${accion === 'activar' ? 'activado' : 'desactivado'} correctamente`, 'success');
            cargarUsuarios();
        } else {
            toast(data.error || 'Error al cambiar estado', 'error');
        }
    } catch {
        toast('Error de conexión', 'error');
    }
}

// ── Helpers ──────────────────────────────────────────────
function abrirModal(id)  { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }
function esc(str) { return String(str).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }
function formatFecha(f) {
    const d = new Date(f);
    return isNaN(d) ? f : d.toLocaleDateString('es-CO', { day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' });
}
function toast(msg, tipo = 'success') {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className = 'show ' + tipo;
    setTimeout(() => t.className = '', 3000);
}

// Cerrar modal al hacer clic fuera
document.querySelectorAll('.modal-overlay').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.classList.remove('open'); });
});

cargarUsuarios();