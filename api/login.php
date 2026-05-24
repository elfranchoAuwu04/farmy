<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constantes.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_secure', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Strict');
    session_start();
}

header('Content-Type: application/json');

// ── CORS: solo dominios propios (FIXED: no reflejar cualquier origen) ─────
$origenesPermitidos = ALLOWED_ORIGINS;
$origen = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origen, $origenesPermitidos, true)) {
    header("Access-Control-Allow-Origin: {$origen}");
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
}
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

// ── Rate limiting por IP (FIXED: sin brute force) ────────────────────────
$ip       = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$cacheKey = 'login_attempts_' . md5($ip);

if (!isset($_SESSION[$cacheKey])) {
    $_SESSION[$cacheKey] = ['count' => 0, 'since' => time()];
}

$ventana = time() - $_SESSION[$cacheKey]['since'];
if ($ventana > LOGIN_WINDOW_SECONDS) {
    $_SESSION[$cacheKey] = ['count' => 0, 'since' => time()];
}

if ($_SESSION[$cacheKey]['count'] >= LOGIN_MAX_ATTEMPTS) {
    $espera = LOGIN_WINDOW_SECONDS - $ventana;
    http_response_code(429);
    echo json_encode(['error' => "Demasiados intentos. Espera {$espera} segundos."]);
    exit;
}

// ── Soporte JSON y FormData ───────────────────────────────────────────────
$input = $_POST;
if (empty($input)) {
    $raw   = file_get_contents('php://input');
    $input = json_decode($raw, true) ?? [];
}

$correo = trim($input['correo']   ?? '');
$pass   = trim($input['password'] ?? '');

if (empty($correo) || empty($pass)) {
    echo json_encode(['error' => 'Correo y contraseña son requeridos']);
    exit;
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['error' => 'Correo inválido']);
    exit;
}

try {
    $pdo  = getDB();
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE correo = ? AND activo = TRUE");
    $stmt->execute([$correo]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($pass, $user['password'])) {
        $_SESSION[$cacheKey]['count']++;
        // Respuesta genérica (no revelar si el correo existe)
        echo json_encode(['error' => 'Credenciales incorrectas']);
        exit;
    }

    // ── Login exitoso ─────────────────────────────────────────────────────
    $_SESSION[$cacheKey] = ['count' => 0, 'since' => time()];
    session_regenerate_id(true); // FIXED: prevenir session fixation

    $_SESSION['user_id']       = $user['id'];
    $_SESSION['nombre']        = $user['nombre'];
    $_SESSION['correo']        = $user['correo'];
    $_SESSION['rol']           = $user['rol'];
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token']    = bin2hex(random_bytes(32));

    $pdo->prepare("UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?")
        ->execute([$user['id']]);

    echo json_encode(['success' => true, 'rol' => $user['rol']]);

} catch (PDOException $e) {
    error_log('Login error: ' . $e->getMessage());
    echo json_encode(['error' => 'Error interno del servidor']);
}
