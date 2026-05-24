<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
requiereAdmin();

$pageTitle = 'Nuevo Proveedor';
$pageSubtitle = 'Registra un nuevo aliado comercial en el sistema';

require_once __DIR__ . '/../../includes/header.php';
?>

<style>
    .form-container {
        max-width: 700px;
        margin: 2rem auto;
    }
    .card-form {
        background: #fff;
        border: none;
        border-radius: 16px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        padding: 2.5rem;
    }
    .form-label {
        font-weight: 600;
        font-size: 0.85rem;
        color: #475569;
        margin-bottom: 0.5rem;
    }
    .form-control {
        border-radius: 10px;
        padding: 0.65rem 1rem;
        border: 1px solid #e2e8f0;
        transition: all 0.2s;
    }
    .form-control:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }
    .input-group-text {
        background: #f8fafc;
        border-color: #e2e8f0;
        color: #94a3b8;
        border-radius: 10px 0 0 10px;
    }
    .input-group .form-control {
        border-radius: 0 10px 10px 0;
    }
    .btn-save {
        padding: 0.8rem;
        border-radius: 10px;
        font-weight: 600;
        letter-spacing: 0.5px;
        transition: all 0.3s;
    }
    .header-icon {
        width: 48px;
        height: 48px;
        background: #eff6ff;
        color: #3b82f6;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        margin-bottom: 1.5rem;
    }
</style>

<div class="container-fluid">
    <div class="form-container">
        <a href="gest.php" class="btn btn-link text-decoration-none text-muted mb-3 p-0">
            <i class="bi bi-arrow-left me-1"></i> Volver al listado
        </a>

        <div class="card-form">
            <div class="header-icon">
                <i class="bi bi-truck"></i>
            </div>
            <h4 class="fw-bold text-dark mb-1">Agregar Proveedor</h4>
            <p class="text-muted small mb-4">Complete todos los campos obligatorios marcados con asterisco (*)</p>

            <form id="formProveedor" novalidate>
                <div class="row">
                    <div class="col-md-7 mb-3">
                        <label class="form-label">Nombre / Razón Social *</label>
                        <input type="text" name="nombre" class="form-control" 
                               placeholder="Ej: Farmacéutica del Norte S.A.S" required maxlength="150">
                    </div>
                    
                    <div class="col-md-5 mb-3">
                        <label class="form-label">NIT / Identificación *</label>
                        <input type="text" name="nit" class="form-control" 
                               placeholder="900.123.456-1" required maxlength="20">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Persona de Contacto *</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" name="contacto" class="form-control" 
                               placeholder="Nombre del asesor o representante" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Teléfono de Contacto *</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                            <input type="tel" name="telefono" class="form-control" 
                                   placeholder="Fijo o celular" required>
                        </div>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Correo Electrónico *</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" name="correo" class="form-control" 
                                   placeholder="proveedor@ejemplo.com" required>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Dirección (Opcional)</label>
                    <textarea name="direccion" class="form-control" rows="2" 
                              placeholder="Dirección física del punto de despacho"></textarea>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-save shadow-sm">
                        <i class="bi bi-check-circle me-2"></i>Registrar Proveedor
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.getElementById('formProveedor').addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = e.target;

    // Validación básica de campos requeridos antes de enviar
    if (!form.checkValidity()) {
        e.stopPropagation();
        form.classList.add('was-validated');
        
        Swal.fire({
            icon: 'error',
            title: 'Campos incompletos',
            text: 'Por favor, rellena todos los campos obligatorios antes de continuar.',
            confirmButtonColor: '#3b82f6'
        });
        return;
    }

    // Muestra estado de carga
    const btn = form.querySelector('button[type="submit"]');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>Guardando...`;

    try {
        const fd = new FormData(form);
        const res = await fetch('../../api/proveedores/agregar.php', { 
            method: 'POST', 
            body: fd 
        });
        
        const data = await res.json();

        if(data.success) {
            Swal.fire({
                icon: 'success',
                title: '¡Excelente!',
                text: 'El proveedor ha sido registrado exitosamente.',
                showConfirmButton: false,
                timer: 2000,
                timerProgressBar: true
            }).then(() => {
                window.location.href = 'gest.php';
            });
        } else {
            throw new Error(data.error || 'Error desconocido al guardar');
        }
    } catch (error) {
        Swal.fire({
            icon: 'error',
            title: 'Oops...',
            text: error.message,
            confirmButtonColor: '#3b82f6'
        });
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>