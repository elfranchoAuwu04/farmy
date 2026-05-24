<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
requiereAdmin();

$pageTitle = 'Nueva Categoría';
require_once __DIR__ . '/../../includes/header.php';
?>

<style>
    .form-container { max-width: 550px; margin: 3rem auto; }
    .card-form { background: #fff; border: none; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); padding: 2.5rem; }
    .header-icon { width: 50px; height: 50px; background: #f0f7ff; color: #0d6efd; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-bottom: 1.5rem; }
    .form-label { font-weight: 600; color: #475569; font-size: 0.9rem; }
    .form-control { border-radius: 10px; padding: 0.75rem 1rem; border: 1px solid #e2e8f0; }
    .form-control:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
</style>

<div class="container">
    <div class="form-container">
        <a href="gest.php" class="btn btn-link text-decoration-none text-muted mb-3 p-0">
            <i class="bi bi-arrow-left"></i> Ir a gestionar categorías
        </a>
        
        <div class="card-form">
            <div class="header-icon"><i class="bi bi-tag"></i></div>
            <h4 class="fw-bold mb-1">Nueva Categoría</h4>
            <p class="text-muted small mb-4">Define una nueva clasificación para organizar tus productos.</p>

            <form id="formCategoria">
                <div class="mb-3">
                    <label class="form-label">Nombre de la Categoría *</label>
                    <input type="text" name="nombre" id="nombre" class="form-control" 
                           placeholder="Ej: Antibióticos, Analgésicos..." required>
                </div>

                <div class="mb-4">
                    <label class="form-label">Descripción (Opcional)</label>
                    <textarea name="descripcion" id="descripcion" class="form-control" rows="3" 
                              placeholder="¿Qué tipo de productos incluye esta categoría?"></textarea>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary p-2 fw-bold shadow-sm" style="border-radius:10px;">
                        <i class="bi bi-check-circle me-2"></i>Guardar Categoría
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.getElementById('formCategoria').addEventListener('submit', async (e) => {
    e.preventDefault();
    const nombre = document.getElementById('nombre').value.trim();
    const descripcion = document.getElementById('descripcion').value.trim();

    if(!nombre) {
        Swal.fire('Atención', 'El nombre es obligatorio', 'warning');
        return;
    }

    const fd = new FormData();
    fd.append('nombre', nombre);
    fd.append('descripcion', descripcion);

    try {
        const res = await fetch('../../api/categorias/agregar.php', { method: 'POST', body: fd });
        const data = await res.json();

        if(data.success) {
            Swal.fire({
                icon: 'success',
                title: '¡Guardado!',
                text: 'Categoría creada con éxito',
                timer: 2000,
                showConfirmButton: false
            }).then(() => {
                window.location.href = 'gest.php';
            });
        } else {
            Swal.fire('Error', data.error || 'No se pudo guardar', 'error');
        }
    } catch (error) {
        Swal.fire('Error', 'Error de conexión', 'error');
    }
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>