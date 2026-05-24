<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/roles.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../config/database.php';

$pdo      = getDB();
$userId   = (int)$_SESSION['user_id'];
$esAdmin  = esAdmin();

// Cargar datos ACTUALIZADOS directamente de la DB
$stmt = $pdo->prepare("
    SELECT 
        id, nombre, apellidos, correo, rol, activo, 
        tipo_documento, num_documento, celular, correo_personal, fecha_nacimiento,
        creado_en, ultimo_login
    FROM usuarios 
    WHERE id = ?
");
$stmt->execute([$userId]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    session_destroy();
    header('Location: ../index.php');
    exit;
}

$pageTitle    = 'Mi Perfil';
$pageSubtitle = 'Información y seguridad de tu cuenta';
require_once __DIR__ . '/../includes/header.php';
?>

<style>
/* Estilos base del perfil */
.perfil-container { max-width: 800px; margin: 0 auto; }
.card-perfil { 
    border: none; border-radius: 20px; 
    box-shadow: 0 10px 40px rgba(0,0,0,0.08);
    overflow: hidden; transition: all 0.3s ease; background: #fff;
}
.avatar-perfil {
    width: 72px; height: 72px; border-radius: 50%;
    background: linear-gradient(135deg, #2563eb, #1e40af);
    display: flex; align-items: center; justify-content: center;
    color: white; font-size: 1.6rem; font-weight: 700; margin: 0 auto 1rem;
}
.section-title {
    color: #1e293b; font-weight: 700; font-size: 1.3rem;
    margin-bottom: 1.5rem; padding-bottom: 0.75rem;
    border-bottom: 3px solid #e2e8f0;
}
.field-readonly { background: #f8fafc; border: 2px solid #e2e8f0; color: #475569; cursor: default; }
.field-editable { border: 2px solid #e2e8f0; transition: all 0.3s; }
.field-editable:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,0.1); outline: none; }

/* Toast unificado con gest.php */
#toast-perfil {
    position: fixed; bottom: 1.5rem; right: 1.5rem;
    background: #1e293b; color: #fff; padding: .75rem 1.2rem;
    border-radius: 10px; font-size: .88rem; font-weight: 500;
    box-shadow: 0 4px 16px rgba(0,0,0,.18); z-index: 9999;
    opacity: 0; transform: translateY(12px); transition: all .3s;
    min-width: 300px; pointer-events: none;
}
#toast-perfil.show { opacity: 1; transform: translateY(0); }
#toast-perfil.success { border-left: 4px solid #22c55e; }
#toast-perfil.error { border-left: 4px solid #ef4444; }

.btn-editar-perfil { background: #2563eb; color: white; border: none; padding: 0.7rem 1.5rem; border-radius: 10px; font-weight: 600; }
.btn-guardar-perfil { background: #10b981; color: white; border: none; padding: 0.7rem 1.5rem; border-radius: 10px; font-weight: 600; }
.btn-cancelar-perfil { background: #f1f5f9; color: #475569; border: none; padding: 0.7rem 1.5rem; border-radius: 10px; font-weight: 600; margin-right: 10px; }
</style>

<div class="perfil-container mb-5">
    <div class="card-perfil mb-4">
        <div class="card-body p-5 text-center">
            <div class="avatar-perfil"><?= strtoupper(substr($usuario['nombre'], 0, 1)) ?></div>
            <h4 class="fw-bold mb-1"><?= htmlspecialchars($usuario['nombre'] . ' ' . ($usuario['apellidos'] ?? '')) ?></h4>
            <p class="text-muted"><?= htmlspecialchars($usuario['correo']) ?></p>
            <span class="badge rounded-pill bg-primary p-2 px-3"><?= strtoupper($usuario['rol']) ?></span>
        </div>
    </div>

    <div class="card-perfil mb-4">
        <div class="card-body p-5">
            <h3 class="section-title"><i class="bi bi-person-vcard me-2"></i> Datos personales</h3>
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-bold">Nombre</label>
                    <input type="text" class="form-control field-readonly" id="nombrePerfil" value="<?= htmlspecialchars($usuario['nombre']) ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">Apellidos</label>
                    <input type="text" class="form-control field-readonly" id="apellidosPerfil" value="<?= htmlspecialchars($usuario['apellidos'] ?? '') ?>" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Documento</label>
                    <input type="text" class="form-control field-readonly text-center" id="tipoDocPerfil" value="<?= htmlspecialchars($usuario['tipo_documento'] ?? '') ?>" readonly>
                </div>
                <div class="col-md-8">
                    <label class="form-label fw-bold">Número</label>
                    <input type="text" class="form-control field-readonly" id="numDocPerfil" value="<?= htmlspecialchars($usuario['num_documento'] ?? '') ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">Celular</label>
                    <input type="tel" class="form-control field-readonly" id="celularPerfil" value="<?= htmlspecialchars($usuario['celular'] ?? '') ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">Fecha de Nacimiento</label>
                    <input type="date" class="form-control field-readonly" id="fechaNacPerfil" value="<?= $usuario['fecha_nacimiento'] ?>" readonly>
                </div>
                <div class="col-12">
                    <label class="form-label fw-bold">Correo Personal</label>
                    <input type="email" class="form-control field-readonly" id="correoPersonalPerfil" value="<?= htmlspecialchars($usuario['correo_personal'] ?? '') ?>" readonly>
                </div>
            </div>

            <?php if ($esAdmin): ?>
            <div class="mt-4" id="seccionBotones">
                <button class="btn-editar-perfil" id="btnEditarPerfil"><i class="bi bi-pencil me-2"></i>Editar mi perfil</button>
            </div>
            <div class="mt-4" id="accionesPerfil" style="display: none;">
                <button class="btn-cancelar-perfil" onclick="location.reload()">Cancelar</button>
                <button class="btn-guardar-perfil" id="btnGuardarPerfil">Guardar cambios</button>
            </div>
            <?php endif; ?>
        </div>
    </div>


<!-- ═══════════════════════════════════════════════════════════════
             INFORMACIÓN DE CUENTA
        ═══════════════════════════════════════════════════════════════ -->
        <div class="col-12">
            <div class="card-perfil">
                <div class="card-body p-5">
                    <h3 class="section-title">
                        <i class="bi bi-shield-check me-2"></i>
                        Información de cuenta
                    </h3>
                    
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="text-center p-4 border rounded-3" style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);">
                                <i class="bi bi-calendar-check display-5 text-success mb-3"></i>
                                <h6 class="fw-semibold mb-1">Registrado desde</h6>
                                <p class="mb-0 fw-medium fs-5"><?= $usuario['creado_en'] ? date('d/m/Y', strtotime($usuario['creado_en'])) : '—' ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-center p-4 border rounded-3" style="background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);">
                                <i class="bi bi-clock-history display-5 text-warning mb-3"></i>
                                <h6 class="fw-semibold mb-1">Último acceso</h6>
                                <p class="mb-0 fw-medium fs-5"><?= $usuario['ultimo_login'] ? date('d/m/Y H:i', strtotime($usuario['ultimo_login'])) : 'Primera sesión' ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <hr class="my-4">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="fw-semibold mb-2">Correo corporativo</h6>
                            <p class="mb-0 fs-5 fw-medium"><?= htmlspecialchars($usuario['correo']) ?></p>
                            <small class="text-muted">No se puede cambiar</small>
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-semibold mb-2">Rol del sistema</h6>
                            <p class="mb-0 fs-5 fw-medium"><?= ucfirst($usuario['rol']) ?></p>
                            <small class="text-muted">Asignado por administrador</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


</div>



 


<div id="toast-perfil"></div>

<script>
const CSRF_TOKEN = '<?= csrfToken() ?>';

function toast(msg, tipo = 'success') {
    const t = document.getElementById('toast-perfil');
    t.textContent = msg;
    t.className = 'show ' + tipo;
    setTimeout(() => { t.className = ''; }, 3000);
}

<?php if ($esAdmin): ?>
document.getElementById('btnEditarPerfil').addEventListener('click', function() {
    document.getElementById('seccionBotones').style.display = 'none';
    document.getElementById('accionesPerfil').style.display = 'block';
    
    // Habilitar campos editables
    ['nombrePerfil', 'apellidosPerfil', 'celularPerfil', 'correoPersonalPerfil', 'fechaNacPerfil'].forEach(id => {
        const campo = document.getElementById(id);
        campo.removeAttribute('readonly');
        campo.classList.replace('field-readonly', 'field-editable');
    });
});

document.getElementById('btnGuardarPerfil').addEventListener('click', async function() {
    const btn = this;
    btn.disabled = true;
    btn.innerHTML = 'Guardando...';

    const formData = new FormData();
    formData.append('_token', CSRF_TOKEN);
    formData.append('id', <?= $userId ?>);
    formData.append('nombre', document.getElementById('nombrePerfil').value.trim());
    formData.append('apellidos', document.getElementById('apellidosPerfil').value.trim());
    formData.append('celular', document.getElementById('celularPerfil').value.trim());
    formData.append('correo_personal', document.getElementById('correoPersonalPerfil').value.trim());
    formData.append('fecha_nacimiento', document.getElementById('fechaNacPerfil').value);
    
    // Incluir documentos (aunque sean fijos en esta vista, la API los requiere)
    formData.append('tipo_documento', document.getElementById('tipoDocPerfil').value);
    formData.append('num_documento', document.getElementById('numDocPerfil').value);
    
    // Datos obligatorios para editar.php
    formData.append('username', '<?= str_replace('@farmy.com', '', $usuario['correo']) ?>');
    formData.append('rol', '<?= $usuario['rol'] ?>');

    try {
        const response = await fetch('../api/usuarios/editar.php', { method: 'POST', body: formData });
        const data = await response.json();

        if (data.success) {
            toast('Perfil actualizado correctamente', 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            toast(data.error || 'Error al guardar', 'error');
            btn.disabled = false;
            btn.innerHTML = 'Guardar cambios';
        }
    } catch (e) {
        toast('Error de conexión', 'error');
        btn.disabled = false;
    }
});
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>