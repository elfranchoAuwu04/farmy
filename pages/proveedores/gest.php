<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../config/database.php';
requiereAdmin();

$pageTitle    = 'Gestión de Proveedores';
$pageSubtitle = 'Administra la lista de proveedores y sus contactos';

require_once __DIR__ . '/../../includes/header.php';

$pdo = getDB();

// Obtener todos los proveedores
$stmt = $pdo->query("
    SELECT id, nombre, nit, contacto, telefono, correo, direccion, creado_en 
    FROM proveedores 
    ORDER BY nombre ASC
");
$proveedores = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
    /* ── Layout e idéntico a Medicinas ── */
    .toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
        margin-bottom: 1.25rem;
    }

    /* ── Buscador (Diseño idéntico a medicinas) ── */
    .search-wrap { position: relative; max-width: 400px; width: 100%; }
    .search-wrap i {
        position: absolute;
        left: 0.75rem;
        top: 50%;

        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 0.9rem;
    }
    .search-wrap input {
        padding-left: 2.2rem !important;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
    }

    /* ── Tabla Estilo Moderno ── */
    .table { vertical-align: middle; margin-bottom: 0; }
    .table thead th {
        background: #f8fafc;
        color: #64748b;
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.025em;
        padding: 1rem;
        border-bottom: 2px solid #edf2f7;
    }
    .table tbody td { padding: 1rem; color: #334155; border-bottom: 1px solid #f1f5f9; }
    .prov-name { font-weight: 600; color: #1e293b; display: block; }
    .prov-nit { font-size: 0.8rem; color: #64748b; }

    /* ── Botones de Acciones (Idénticos a Medicinas) ── */
    .acciones { display: flex; gap: 0.4rem; justify-content: center; }
    .btn-acc {
        padding: 0.4rem 0.7rem;
        font-size: 0.75rem;
        font-weight: 500;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        transition: all 0.2s;
        border: 1px solid #e2e8f0;
        background: white;
    }
    .btn-ver:hover { background: #eff6ff; border-color: #bfdbfe; color: #2563eb; }
    .btn-editar:hover { background: #f0fdf4; border-color: #bbf7d0; color: #16a34a; }
    .btn-borrar { color: #ef4444; }
    .btn-borrar:hover { background: #fef2f2; border-color: #fecaca; }

    .empty-state {
        text-align: center;
        padding: 3rem;
        color: #94a3b8;
    }
    .empty-state i { font-size: 3rem; margin-bottom: 1rem; display: block; opacity: 0.5; }
</style>

<div class="container-fluid py-4">
    <div class="toolbar">
        <div class="toolbar-left">
            <h4 class="mb-0 me-3 text-primary fw-bold">
                <i class="bi bi-truck me-2"></i>
                Proveedores (<?= count($proveedores) ?>)
            </h4>
            <div class="search-wrap">
                <i class="bi bi-search"></i>
                <input type="text" id="buscar" class="form-control shadow-sm" placeholder="Buscar nombre, NIT o contacto...">
            </div>
        </div>
        <a href="agg.php" class="btn btn-primary shadow-sm" style="border-radius: 8px;">
            <i class="bi bi-plus-lg me-2"></i>Nuevo Proveedor
        </a>
    </div>

    <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table" id="dataTableProveedores">
                    <thead>
                        <tr>
                            <th width="5%">ID</th>
                            <th>Proveedor</th>
                            <th>Contacto</th>
                            <th>Teléfono</th>
                            <th>Correo</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($proveedores) > 0): ?>
                            <?php foreach ($proveedores as $prov): ?>
                                <tr id="fila-<?= $prov['id'] ?>">
                                    <td class="text-muted">#<?= $prov['id'] ?></td>
                                    <td>
                                        <span class="prov-name"><?= htmlspecialchars($prov['nombre']) ?></span>
                                        <span class="prov-nit">NIT: <?= htmlspecialchars($prov['nit'] ?? 'N/A') ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($prov['contacto'] ?? '—') ?></td>
                                    <td><i class="bi bi-telephone me-1 text-muted"></i> <?= htmlspecialchars($prov['telefono'] ?? '—') ?></td>
                                    <td>
                                        <?php if ($prov['correo']): ?>
                                            <a href="mailto:<?= $prov['correo'] ?>" class="text-decoration-none" style="font-size: 0.85rem;">
                                                <i class="bi bi-envelope me-1"></i><?= htmlspecialchars($prov['correo']) ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="acciones">
                                            <button class="btn-acc btn-ver" onclick="abrirModal('ver', <?= htmlspecialchars(json_encode($prov)) ?>)">
                                                <i class="bi bi-eye"></i> Ver
                                            </button>
                                            <button class="btn-acc btn-editar" onclick="abrirModal('editar', <?= htmlspecialchars(json_encode($prov)) ?>)">
                                                <i class="bi bi-pencil"></i> Editar
                                            </button>
                                            <button class="btn-acc btn-borrar" onclick="eliminarProveedor(<?= $prov['id'] ?>, '<?= addslashes($prov['nombre']) ?>')">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <i class="bi bi-inbox"></i>
                                        No hay proveedores registrados aún.
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalProveedor" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border-radius: 15px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold text-primary" id="modalTitle">
                    <i class="bi bi-truck me-2"></i><span>Detalles del Proveedor</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formProveedor">
                <div class="modal-body" id="modalBody">
                    </div>
                <div class="modal-footer border-0" id="modalFooter">
                    </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Variables globales para el modal
    let modalElement;
    let bootstrapModal;

    document.addEventListener('DOMContentLoaded', function() {
        // Inicializamos el modal cuando la página esté lista
        modalElement = document.getElementById('modalProveedor');
        if (modalElement) {
            bootstrapModal = new bootstrap.Modal(modalElement);
        }

        // --- BUSCADOR ---
        document.getElementById('buscar').addEventListener('input', function() {
            const q = this.value.toLowerCase().trim();
            const filas = document.querySelectorAll('#dataTableProveedores tbody tr:not(.no-results)');
            let visible = 0;

            filas.forEach(f => {
                const texto = f.innerText.toLowerCase();
                const coincide = texto.includes(q);
                f.style.display = coincide ? '' : 'none';
                if (coincide) visible++;
            });

            const existingMsg = document.querySelector('.no-results');
            if (existingMsg) existingMsg.remove();

            if (visible === 0) {
                const tbody = document.querySelector('#dataTableProveedores tbody');
                const tr = document.createElement('tr');
                tr.className = 'no-results';
                tr.innerHTML = `<td colspan="6" class="text-center py-5 text-muted">
                    <i class="bi bi-search d-block mb-2 fs-2 opacity-50"></i>
                    No se encontraron proveedores que coincidan con "${q}"</td>`;
                tbody.appendChild(tr);
            }
        });
    });

    // --- FUNCIÓN PRINCIPAL PARA ABRIR EL MODAL ---
    function abrirModal(accion, proveedor) {
        // Verificamos que el modal esté inicializado
        if (!bootstrapModal) {
            modalElement = document.getElementById('modalProveedor');
            bootstrapModal = new bootstrap.Modal(modalElement);
        }

        const title = document.getElementById('modalTitle').querySelector('span');
        const body = document.getElementById('modalBody');
        const footer = document.getElementById('modalFooter');
        
        if (accion === 'ver') {
            title.innerText = 'Consultar Proveedor';
            footer.innerHTML = `<button type="button" class="btn btn-light" data-bs-dismiss="modal">Cerrar</button>`;
            body.innerHTML = `
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="small text-muted d-block">Nombre / Razón Social</label>
                        <div class="p-2 bg-light rounded fw-bold border">${proveedor.nombre}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="small text-muted d-block">NIT</label>
                        <div class="p-2 bg-light rounded border">${proveedor.nit || 'N/A'}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="small text-muted d-block">Contacto</label>
                        <div class="p-2 border-bottom">${proveedor.contacto || '—'}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="small text-muted d-block">Teléfono</label>
                        <div class="p-2 border-bottom">${proveedor.telefono || '—'}</div>
                    </div>
                    <div class="col-12">
                        <label class="small text-muted d-block">Dirección</label>
                        <div class="p-2 border-bottom">${proveedor.direccion || '—'}</div>
                    </div>
                </div>`;
        } 
        else if (accion === 'editar') {
            title.innerText = 'Editar Información del Proveedor';
            footer.innerHTML = `
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary px-4">Guardar Cambios</button>`;
            body.innerHTML = `
                <input type="hidden" name="id" value="${proveedor.id}">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Nombre <span class="text-danger">*</span></label>
                        <input type="text" name="nombre" class="form-control shadow-sm" value="${proveedor.nombre}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">NIT</label>
                        <input type="text" name="nit" class="form-control shadow-sm" value="${proveedor.nit || ''}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Persona de Contacto</label>
                        <input type="text" name="contacto" class="form-control shadow-sm" value="${proveedor.contacto || ''}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Teléfono</label>
                        <input type="text" name="telefono" class="form-control shadow-sm" value="${proveedor.telefono || ''}">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold small">Correo Electrónico</label>
                        <input type="email" name="correo" class="form-control shadow-sm" value="${proveedor.correo || ''}">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold small">Dirección</label>
                        <textarea name="direccion" class="form-control shadow-sm" rows="2">${proveedor.direccion || ''}</textarea>
                    </div>
                </div>`;
        }
        bootstrapModal.show();
    }

    // --- GUARDAR CAMBIOS (AJAX) ---
    document.getElementById('formProveedor').addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(e.target);
        
        try {
            const res = await fetch('../../api/proveedores/editar.php', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            
            if (data.success) {
                bootstrapModal.hide();
                Swal.fire({
                    icon: 'success',
                    title: '¡Actualizado!',
                    text: 'Datos actualizados correctamente.',
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => location.reload());
            } else {
                Swal.fire('Error', data.error || 'No se pudo actualizar', 'error');
            }
        } catch (error) {
            Swal.fire('Error', 'Error de conexión con el servidor', 'error');
        }
    });

    // --- ELIMINAR PROVEEDOR ---
    async function eliminarProveedor(id, nombre) {
        const result = await Swal.fire({
            title: '¿Estás seguro?',
            text: `Vas a eliminar a "${nombre}".`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar',
            reverseButtons: true
        });

        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('id', id);

            try {
                const res = await fetch('../../api/proveedores/eliminar.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.success) {
                    Swal.fire('¡Eliminado!', 'El proveedor ha sido borrado.', 'success');
                    const fila = document.getElementById(`fila-${id}`);
                    if(fila) fila.remove();
                } else {
                    Swal.fire('No se puede eliminar', data.error, 'error');
                }
            } catch (error) {
                Swal.fire('Error', 'No se pudo procesar la solicitud', 'error');
            }
        }
    }
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>