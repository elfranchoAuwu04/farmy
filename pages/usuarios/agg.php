<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../includes/csrf.php';
requiereAdmin();

$pageTitle    = 'Agregar Usuario';
$pageSubtitle = 'Crea una nueva cuenta con datos completos';

require_once __DIR__ . '/../../includes/header.php';
?>

<style>
/* ═══════════════════════════════════════════════════════════════
   LAYOUT PRINCIPAL
════════════════════════════════════════════════════════════════ */
.main-container {
    display: flex; flex-direction: column; align-items: center;
    padding: 2rem 1rem; min-height: 70vh;
}
.back-link-container { width: 100%; max-width: 720px; margin-bottom: 1rem; }
.back-link {
    display: inline-flex; align-items: center; gap: 0.5rem;
    color: #64748b; font-size: 0.9rem; font-weight: 500;
    text-decoration: none; transition: all 0.2s;
}
.back-link:hover { color: #2563eb; transform: translateX(-2px); }

.form-card {
    background: #fff; border-radius: 20px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.08);
    padding: 2.5rem; width: 100%; max-width: 720px;
    transition: all 0.3s ease;
}
.form-card:hover { box-shadow: 0 20px 60px rgba(0,0,0,0.12); }

/* ═══════════════════════════════════════════════════════════════
   CAMPOS Y FORMULARIO
════════════════════════════════════════════════════════════════ */
.form-tabs { 
    display: flex; gap: 0; border-bottom: 3px solid #f1f5f9;
    margin-bottom: 2rem; padding: 0 0.5rem;
}
.tab-btn {
    flex: 1; background: none; border: none; padding: 1rem 0;
    font-size: 0.9rem; font-weight: 600; color: #94a3b8; cursor: pointer;
    border-bottom: 3px solid transparent; transition: all 0.3s;
    display: flex; flex-direction: column; align-items: center; gap: 0.25rem;
}
.tab-btn.active { color: #2563eb; border-bottom-color: #2563eb; }
.tab-btn:hover:not(.active) { color: #475569; }

.tab-panel { display: none; }
.tab-panel.active { display: block; }

.form-grid {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1.25rem 1.5rem; margin-bottom: 1.5rem;
}
.form-grid .span2 { grid-column: span 2; }

.form-group { display: flex; flex-direction: column; gap: 0.5rem; }
.form-group label {
    font-size: 0.82rem; font-weight: 700; color: #475569;
    text-transform: uppercase; letter-spacing: 0.03em;
}
.form-group input, .form-group select {
    padding: 0.85rem 1rem; border: 2px solid #e2e8f0; border-radius: 12px;
    font-size: 0.92rem; background: #fafafa; transition: all 0.3s;
    box-sizing: border-box;
}
.form-group input:focus, .form-group select:focus {
    border-color: #2563eb; background: #fff;
    box-shadow: 0 0 0 4px rgba(37,99,235,0.08);
    outline: none;
}

/* ═══════════════════════════════════════════════════════════════
   INPUT ESPECIALES
════════════════════════════════════════════════════════════════ */
.input-domain {
    display: flex; align-items: center; border: 2px solid #e2e8f0;
    border-radius: 12px; background: #fafafa; overflow: hidden;
    transition: all 0.3s;
}
.input-domain:focus-within {
    border-color: #2563eb; background: #fff;
    box-shadow: 0 0 0 4px rgba(37,99,235,0.08);
}
.input-domain input {
    border: none; flex: 1; padding: 0.85rem 0.75rem 0.85rem 1.1rem;
    background: transparent; font-size: 0.92rem;
}
.domain-suffix {
    padding: 0.85rem 1.1rem 0.85rem 0.75rem;
    background: #eff6ff; color: #2563eb; font-weight: 700;
    font-size: 0.92rem; white-space: nowrap;
}
.correo-preview {
    grid-column: span 2; font-size: 0.85rem; color: #64748b;
    background: #f8fafc; padding: 0.75rem 1rem; border-radius: 10px;
    border-left: 4px solid #dbeafe;
}
.correo-preview span { color: #2563eb; font-weight: 700; }

.pass-wrapper { position: relative; }
.pass-wrapper input { padding-right: 3.2rem; }
.toggle-eye {
    position: absolute; right: 1rem; top: 50%; transform: translateY(-50%);
    background: none; border: none; cursor: pointer; color: #94a3b8;
    font-size: 1.1rem; padding: 0.25rem; line-height: 1;
}
.toggle-eye:hover { color: #2563eb; }

/* ═══════════════════════════════════════════════════════════════
   BOTONES Y ALERTAS
════════════════════════════════════════════════════════════════ */
.form-actions {
    display: flex; gap: 1rem; padding-top: 2rem; border-top: 2px solid #f1f5f9;
    margin-top: 2rem;
}
.btn-cancel {
    flex: 1; background: #f8fafc; color: #475569; border: 2px solid #e2e8f0;
    padding: 1rem 1.5rem; border-radius: 12px; font-weight: 600;
    font-size: 0.95rem; cursor: pointer; transition: all 0.3s;
    text-decoration: none; display: inline-flex; align-items: center;
    justify-content: center;
}
.btn-cancel:hover { background: #f1f5f9; transform: translateY(-1px); }

.btn-save {
    flex: 2; background: linear-gradient(135deg, #2563eb, #1d4ed8);
    color: #fff; border: none; padding: 1rem 1.5rem; border-radius: 12px;
    font-weight: 700; font-size: 0.95rem; cursor: pointer;
    display: inline-flex; align-items: center; justify-content: center;
    gap: 0.5rem; transition: all 0.3s; box-shadow: 0 4px 15px rgba(37,99,235,0.3);
}
.btn-save:hover:not(:disabled) {
    background: linear-gradient(135deg, #1d4ed8, #1e40af);
    transform: translateY(-2px); box-shadow: 0 8px 25px rgba(37,99,235,0.4);
}
.btn-save:disabled { opacity: 0.7; cursor: not-allowed; transform: none; }

.alert-msg {
    padding: 1rem 1.25rem; border-radius: 12px; margin-bottom: 1.5rem;
    font-size: 0.9rem; font-weight: 500; display: none;
}
.alert-error { color: #dc2626; background: #fef2f2; border: 2px solid #fecaca; }
.alert-success { color: #166534; background: #f0fdf4; border: 2px solid #bbf7d0; }

@media (max-width: 768px) {
    .form-grid { grid-template-columns: 1fr; gap: 1rem; }
    .form-grid .span2 { grid-column: span 1; }
    .form-card { padding: 2rem 1.5rem; margin: 0 0.5rem; }
}
</style>

<div class="main-container">
    <!-- Botón volver -->
    <div class="back-link-container">
        <a href="gest.php" class="back-link">
            <i class="bi bi-arrow-left"></i> Volver a gestionar usuarios
        </a>
    </div>

    <!-- Formulario principal -->
    <div class="form-card">
        <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1.5rem;">
            <div style="width: 48px; height: 48px; border-radius: 12px; background: linear-gradient(135deg, #2563eb, #1d4ed8); 
                        display: flex; align-items: center; justify-content: center; color: white; font-size: 1.2rem; font-weight: 700;">
                <i class="bi bi-person-plus"></i>
            </div>
            <div>
                <h3 class="mb-1 fw-bold" style="color: #1e293b;">Nuevo Usuario</h3>
                <p class="mb-0" style="color: #64748b; font-size: 0.95rem;">Completa todos los datos personales</p>
            </div>
        </div>

        <!-- PESTAÑAS -->
        <div class="form-tabs">
            <button class="tab-btn active" onclick="switchTab('datos')">
                <i class="bi bi-person-vcard"></i>
                <span>Datos personales</span>
            </button>
            <button class="tab-btn" onclick="switchTab('cuenta')">
                <i class="bi bi-person-gear"></i>
                <span>Cuenta</span>
            </button>
        </div>

        <!-- PANEL DATOS PERSONALES -->
        <div class="tab-panel active" id="panelDatos">
            <div class="form-grid">
                <div class="form-group">
                    <label>Nombre <span style="color: #ef4444">*</span></label>
                    <input type="text" id="nombre" placeholder="Ej: Juan">
                </div>
                <div class="form-group">
                    <label>Apellidos <span style="color: #ef4444">*</span></label>
                    <input type="text" id="apellidos" placeholder="Ej: Pérez García">
                </div>
                <div class="form-group">
                    <label>Tipo documento</label>
                    <select id="tipo_documento">
                        <option value="CC">Cédula de ciudadanía</option>
                        <option value="TI">Tarjeta de identidad</option>
                        <option value="CE">Cédula de extranjería</option>
                        <option value="PA">Pasaporte</option>
                        <option value="NIT">NIT</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Número documento <span style="color: #ef4444">*</span></label>
                    <input type="text" id="num_documento" placeholder="Ej: 1234567890">
                </div>
                <div class="form-group">
                    <label>Celular</label>
                    <input type="tel" id="celular" placeholder="Ej: 300 123 4567">
                </div>
                <div class="form-group">
                    <label>Correo personal</label>
                    <input type="email" id="correo_personal" placeholder="usuario@gmail.com">
                </div>
                <div class="form-group">
                    <label>Fecha nacimiento</label>
                    <input type="date" id="fecha_nacimiento" max="<?= date('Y-m-d') ?>">
                </div>
            </div>
            
            <div class="alert-msg alert-error" id="errorDatos"></div>
        </div>

        <!-- PANEL CUENTA -->
        <div class="tab-panel" id="panelCuenta">
            <div class="form-grid">
                <div class="form-group span2">
                    <label>Correo corporativo (Usuario) <span style="color: #ef4444">*</span></label>
                    <div class="input-domain">
                        <input type="text" id="username" placeholder="nombre.apellido" maxlength="80">
                        <span class="domain-suffix">@farmy.com</span>
                    </div>
                    <div class="correo-preview">
                        <i class="bi bi-envelope me-1"></i>
                        El usuario iniciará sesión con: <span id="correoPreview">usuario@farmy.com</span>
                    </div>
                </div>
                <div class="form-group">
                    <label>Contraseña <span style="color: #ef4444">*</span></label>
                    <div class="pass-wrapper">
                        <input type="password" id="password" placeholder="Mínimo 8 caracteres">
                        <button type="button" class="toggle-eye" onclick="togglePassword('password')">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <small class="hint" style="color: #94a3b8;">
                        Mínimo 8 caracteres. Se enviará al correo del usuario.
                    </small>
                </div>
                <div class="form-group">
                    <label>Rol <span style="color: #ef4444">*</span></label>
                    <select id="rol">
                        <option value="operativo">👤 Operativo</option>
                        <option value="admin">👑 Administrador</option>
                    </select>
                </div>
            </div>
            <div class="alert-msg alert-error" id="errorCuenta"></div>
        </div>

        <!-- Mensajes globales -->
        <div class="alert-msg alert-error" id="formErrorGlobal"></div>
        <div class="alert-msg alert-success" id="formSuccess"></div>

        <!-- Acciones -->
        <div class="form-actions" id="accionesDatos">
            <a href="gest.php" class="btn-cancel">
                <i class="bi bi-x-circle me-1"></i> Cancelar
            </a>
            <button class="btn-save" id="btnSiguiente">
                <i class="bi bi-arrow-right"></i> Siguiente
            </button>
        </div>

        <!-- Acciones para panel de cuenta (OCULTAS inicialmente) -->
        <div class="form-actions" id="accionesCuenta" style="display: none;">
            <button class="btn-cancel" onclick="switchTab('datos')">
                <i class="bi bi-arrow-left me-1"></i> Anterior
            </button>
            <button class="btn-save" id="btnCrearUsuario">
                <i class="bi bi-person-plus"></i> Crear usuario
            </button>
        </div>
    </div>
</div>

<script>
    const CSRF_TOKEN = '<?= csrfToken() ?>';
    let tabActual = 'datos';

    function switchTab(tab, skipValidation = false) {
        if (!skipValidation && tabActual === 'datos' && tab === 'cuenta') {
            // Validar antes de ir a cuenta
            if (!validarDatosPersonales()) return;
        }
        
        tabActual = tab;
        
        // Cambiar pestañas activas
        document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        
        document.getElementById(`panel${tab.charAt(0).toUpperCase() + tab.slice(1)}`).classList.add('active');
        event?.target?.classList.add('active');
        
        // Mostrar/ocultar acciones
        document.getElementById('accionesDatos').style.display = tab === 'datos' ? 'flex' : 'none';
        document.getElementById('accionesCuenta').style.display = tab === 'cuenta' ? 'flex' : 'none';
        
        // Limpiar errores
        ['errorDatos', 'errorCuenta'].forEach(id => {
            document.getElementById(id).style.display = 'none';
        });
    }

    function validarDatosPersonales() {
        const errores = {};
        const nombre = document.getElementById('nombre').value.trim();
        const apellidos = document.getElementById('apellidos').value.trim();
        const numDoc = document.getElementById('num_documento').value.trim();
        
        if (!nombre) errores.nombre = 'El nombre es obligatorio';
        if (!apellidos) errores.apellidos = 'Los apellidos son obligatorios';
        if (!numDoc) errores.numDoc = 'El número de documento es obligatorio';
        
        if (Object.keys(errores).length > 0) {
            document.getElementById('errorDatos').textContent = 
                Object.values(errores).join(' | ');
            document.getElementById('errorDatos').style.display = 'block';
            return false;
        }
        
        return true;
    }

    function togglePassword(id) {
        const input = document.getElementById(id);
        const btn = input.nextElementSibling;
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

    document.getElementById('username').addEventListener('input', function() {
        const val = this.value.trim();
        document.getElementById('correoPreview').textContent = 
            (val || 'usuario') + '@farmy.com';
    });

    // ═══════════════════════════════════════════════════════════════
    // BOTÓN SIGUIENTE (Datos personales)
    // ═══════════════════════════════════════════════════════════════
    document.getElementById('btnSiguiente').addEventListener('click', function() {
        switchTab('cuenta', true); // true = skip validation (ya validado)
    });

    // ═══════════════════════════════════════════════════════════════
    // BOTÓN CREAR USUARIO (Cuenta)
    // ═══════════════════════════════════════════════════════════════
    document.getElementById('btnCrearUsuario').addEventListener('click', async function() {
        const btn = this;
        const errores = {};
        
        // Re-validar datos personales
        if (!validarDatosPersonales()) {
            switchTab('datos');
            return;
        }
        
        // Validar cuenta
        const username = document.getElementById('username').value.trim();
        const password = document.getElementById('password').value;
        const rol = document.getElementById('rol').value;
        
        if (!username) errores.username = 'El usuario es obligatorio';
        if (!/^[a-zA-Z0-9._-]+$/.test(username)) errores.username = 'Usuario inválido';
        if (!password || password.length < 8) errores.password = 'Contraseña mínima de 8 caracteres';
        
        if (Object.keys(errores).length > 0) {
            document.getElementById('errorCuenta').textContent = 
                Object.values(errores).join(' | ');
            document.getElementById('errorCuenta').style.display = 'block';
            return;
        }
        
        // Enviar datos
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creando usuario...';
        
        const fd = new FormData();
        fd.append('_token', CSRF_TOKEN);
        fd.append('nombre', document.getElementById('nombre').value.trim());
        fd.append('apellidos', document.getElementById('apellidos').value.trim());
        fd.append('tipo_documento', document.getElementById('tipo_documento').value);
        fd.append('num_documento', document.getElementById('num_documento').value.trim());
        fd.append('celular', document.getElementById('celular').value.trim());
        fd.append('correo_personal', document.getElementById('correo_personal').value.trim());
        fd.append('fecha_nacimiento', document.getElementById('fecha_nacimiento').value);
        fd.append('username', username);
        fd.append('password', password);
        fd.append('rol', rol);
        
        try {
            const response = await fetch('../../api/usuarios/agregar.php', {
                method: 'POST',
                body: fd
            });
            const data = await response.json();
            
            if (data.success) {
                document.getElementById('formSuccess').innerHTML = 
                    '<strong>✅ ¡Usuario creado exitosamente!</strong><br>Redirigiendo...';
                document.getElementById('formSuccess').style.display = 'block';
                setTimeout(() => window.location.href = 'gest.php', 2000);
            } else {
                document.getElementById('formErrorGlobal').textContent = data.error || 'Error desconocido';
                document.getElementById('formErrorGlobal').style.display = 'block';
            }
        } catch (error) {
            console.error(error);
            document.getElementById('formErrorGlobal').textContent = 'Error de conexión';
            document.getElementById('formErrorGlobal').style.display = 'block';
        }
        
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-person-plus"></i> Crear usuario';
    });
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>