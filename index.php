<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_secure', '1');
    ini_set('session.cookie_samesite', 'None');
    session_start();
}
if (!empty($_SESSION['user_id'])) {
    header('Location: pages/dashboard.php');
    exit;
}
$expired = isset($_GET['expired']) ? 'Tu sesión expiró. Inicia sesión de nuevo.' : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmy — Iniciar sesión</title>
    <link rel="stylesheet" href="assets/css/login.css">
    <style>
        #loginError { color: #e53935; font-size: 13px; margin: 8px 0; display: none; }
        #loginExpired { color: #e67e22; font-size: 13px; margin: 8px 0; }
        .loading { opacity: 0.7; pointer-events: none; }
    </style>
</head>
<body>
<div class="container" id="container">
    <div class="form-container sign-in-container">
        <form id="loginForm" autocomplete="off">
            <h1>INICIAR SESIÓN</h1>
            <?php if ($expired): ?>
                <p id="loginExpired"><?= htmlspecialchars($expired) ?></p>
            <?php endif; ?>
            <input type="email"    id="correo"   name="correo"   placeholder="Correo"     required />
            <input type="password" id="password"  name="password"  placeholder="Contraseña" required />
            <p id="loginError"></p>
            <button type="submit" id="btnLogin">ACCEDER</button>
        </form>
    </div>
    <div class="overlay-container">
        <div class="overlay">
            <div class="overlay-panel overlay-right">
                <h1>Bienvenido a Farmy!</h1>
                <p>Control para tu farmacia en un solo clic.</p>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('loginForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const btn = document.getElementById('btnLogin');
    const errEl = document.getElementById('loginError');

    btn.textContent = 'Verificando...';
    btn.classList.add('loading');
    errEl.style.display = 'none';

    const fd = new FormData();
    fd.append('correo',   document.getElementById('correo').value.trim());
    fd.append('password', document.getElementById('password').value);

    try {
        const res  = await fetch('api/login.php', { method: 'POST', body: fd });
        const data = await res.json();

        if (data.success) {
            window.location.href = 'pages/dashboard.php';
        } else {
            errEl.textContent = data.error || 'Error desconocido';
            errEl.style.display = 'block';
            btn.textContent = 'ACCEDER';
            btn.classList.remove('loading');
        }
    } catch (err) {
        errEl.textContent = 'No se pudo conectar con el servidor.';
        errEl.style.display = 'block';
        btn.textContent = 'ACCEDER';
        btn.classList.remove('loading');
    }
});
</script>
</body>
</html>