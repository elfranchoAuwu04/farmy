<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
requiereAdmin();

$pageTitle = 'Categorías';
$pageSubtitle = 'Administra las clasificaciones de los productos';
require_once __DIR__ . '/../../includes/header.php';
?>

<style>
    .toolbar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1.25rem; }
    .search-wrap { position: relative; max-width: 400px; width: 100%; }
    .search-wrap i { position: absolute; left: 0.75rem; top: 50%; transform: translateY(-50%); color: #94a3b8; }
    .search-wrap input { padding-left: 2.2rem !important; border-radius: 8px; border: 1px solid #e2e8f0; }
    
    .table-card { background:#fff; border-radius:12px; box-shadow:0 4px 6px -1px rgba(0,0,0,0.1); overflow:hidden; border: none; }
    .table thead th { background: #f8fafc; color: #64748b; text-transform: uppercase; font-size: 0.75rem; padding: 1rem; border-bottom: 2px solid #edf2f7; }
    
    .badge-count { background: #eff6ff; color: #2563eb; font-weight: 700; padding: 0.4rem 0.8rem; border-radius: 8px; font-size: 0.85rem; }
    
    .acciones { display: flex; gap: 0.5rem; justify-content: center; }
    .btn-acc { padding: 0.4rem 0.7rem; font-size: 0.75rem; border-radius: 6px; display: inline-flex; align-items: center; gap: 0.4rem; transition: all 0.2s; border: 1px solid #e2e8f0; background: white; color: #475569; }
    .btn-edit:hover { background: #f0fdf4; border-color: #bbf7d0; color: #16a34a; }
    .btn-delete { color: #ef4444; }
    .btn-delete:hover { background: #fef2f2; border-color: #fecaca; }
</style>

<div class="container-fluid py-4">
    <div class="toolbar">
        <div class="search-wrap">
            <i class="bi bi-search"></i>
            <input type="text" id="buscar" class="form-control shadow-sm" placeholder="Buscar categoría...">
        </div>
        <a href="agg.php" class="btn btn-primary shadow-sm" style="border-radius: 8px;">
            <i class="bi bi-plus-lg me-2"></i>Nueva Categoría
        </a>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th width="10%">#</th>
                        <th>Nombre de Categoría</th>
                        <th class="text-center">Total Medicinas</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tbody">
                    <tr>
                        <td colspan="4" class="text-center py-5">
                            <div class="spinner-border spinner-border-sm text-primary me-2"></div> Cargando categorías...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalCategoria" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 15px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold text-primary">
                    <i class="bi bi-tags me-2"></i>Editar Categoría
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formEditar">
                <div class="modal-body">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Nombre de la Categoría *</label>
                        <input type="text" name="nombre" id="edit_nombre" class="form-control shadow-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Descripción</label>
                        <textarea name="descripcion" id="edit_descripcion" class="form-control shadow-sm" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary px-4">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
let categorias = [];
let bootstrapModal;

// Inicialización segura
document.addEventListener('DOMContentLoaded', () => {
    const modalElement = document.getElementById('modalCategoria');
    bootstrapModal = new bootstrap.Modal(modalElement);
    cargar();
});

async function cargar() {
    try {
        const res = await fetch('../../api/categorias/listar.php');
        const data = await res.json();
        
        if (data.success) {
            categorias = data.categorias || [];
            render(categorias);
        } else {
            console.error("Error API:", data.error);
            document.getElementById('tbody').innerHTML = `<tr><td colspan="4" class="text-center text-danger">Error al cargar: ${data.error}</td></tr>`;
        }
    } catch (e) {
        console.error("Error conexión:", e);
        document.getElementById('tbody').innerHTML = `<tr><td colspan="4" class="text-center text-danger">Error de conexión con el servidor</td></tr>`;
    }
}

function render(lista) {
    const tbody = document.getElementById('tbody');
    
    if (!lista || lista.length === 0) {
        tbody.innerHTML = `<tr><td colspan="4" class="text-center py-5 text-muted">No hay categorías registradas</td></tr>`;
        return;
    }

    tbody.innerHTML = lista.map((c, i) => `
        <tr id="fila-${c.id}">
            <td class="text-muted small">#${i + 1}</td>
            <td><span class="fw-bold text-dark">${c.nombre || 'Sin nombre'}</span></td>
            <td class="text-center">
                <span class="badge-count">${c.total_medicinas || 0}</span>
            </td>
            <td>
                <div class="acciones">
                    <button class="btn-acc btn-edit" onclick='abrirEditar(${JSON.stringify(c)})'>
                        <i class="bi bi-pencil-square"></i> Editar
                    </button>
                    <button class="btn-acc btn-delete" onclick="eliminar(${c.id}, '${c.nombre.replace(/'/g, "\\'")}')">
                        <i class="bi bi-trash3"></i>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
}

function abrirEditar(c) {
    document.getElementById('edit_id').value = c.id;
    document.getElementById('edit_nombre').value = c.nombre;
    document.getElementById('edit_descripcion').value = c.descripcion || '';
    bootstrapModal.show();
}

document.getElementById('formEditar').addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    
    try {
        const res = await fetch('../../api/categorias/editar.php', { method: 'POST', body: fd });
        const data = await res.json();
        
        if (data.success) {
            bootstrapModal.hide();
            Swal.fire({ 
                icon: 'success', 
                title: '¡Actualizado!', 
                showConfirmButton: false, 
                timer: 1500 
            });
            cargar();
        } else {
            Swal.fire('Error', data.error, 'error');
        }
    } catch (e) { 
        Swal.fire('Error', 'Problema de conexión', 'error'); 
    }
});

async function eliminar(id, nombre) {
    const result = await Swal.fire({
        title: '¿Eliminar categoría?',
        text: `Se eliminará "${nombre}". Asegúrese de que no tenga medicinas asociadas.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    });

    if (result.isConfirmed) {
        const fd = new FormData();
        fd.append('id', id);
        
        try {
            const res = await fetch('../../api/categorias/eliminar.php', { method: 'POST', body: fd });
            const data = await res.json();

            if (data.success) {
                Swal.fire('Eliminado', 'La categoría ha sido borrada.', 'success');
                cargar();
            } else {
                Swal.fire('Atención', data.error, 'warning');
            }
        } catch (e) {
            Swal.fire('Error', 'No se pudo procesar la solicitud', 'error');
        }
    }
}

document.getElementById('buscar').addEventListener('input', e => {
    const val = e.target.value.toLowerCase().trim();
    const filtrados = categorias.filter(c => c.nombre.toLowerCase().includes(val));
    render(filtrados);
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>