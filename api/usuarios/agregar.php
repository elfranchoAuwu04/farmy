<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constantes.php';

header('Content-Type: application/json');
requiereAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

csrfVerificar();

// datos de cuenta
$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');
$rol      = trim($_POST['rol'] ?? ROL_OPERATIVO);

// datos personales
$nombre          = trim($_POST['nombre'] ?? '');
$apellidos       = trim($_POST['apellidos'] ?? '');
$tipoDoc         = trim($_POST['tipo_documento'] ?? 'CC');
$numDoc          = trim($_POST['num_documento'] ?? '');
$celular         = trim($_POST['celular'] ?? '');
$correoPersonal  = trim($_POST['correo_personal'] ?? '');
$fechaNacimiento = trim($_POST['fecha_nacimiento'] ?? '');

if (empty($nombre) || empty($apellidos) || empty($username) || empty($password)) {
    echo json_encode(['error' => 'Nombre, apellidos, usuario y contraseña son obligatorios']);
    exit;
}

// Validar username
if (!preg_match('/^[a-zA-Z0-9._-]+$/', $username)) {
    echo json_encode(['error' => 'El usuario solo puede tener letras, números, puntos, guiones y guiones bajos']);
    exit;
}

if (strlen($password) < 8) {
    echo json_encode(['error' => 'La contraseña debe tener al menos 8 caracteres']);
    exit;
}

if (!in_array($rol, [ROL_ADMIN, ROL_OPERATIVO])) {
    echo json_encode(['error' => 'Rol no válido']);
    exit;
}

// ── Validaciones de datos personales ────────────────────────
$tiposDocValidos = ['CC', 'TI', 'CE', 'PA', 'NIT'];
if (!in_array($tipoDoc, $tiposDocValidos)) {
    echo json_encode(['error' => 'Tipo de documento inválido']);
    exit;
}

if ($correoPersonal && !filter_var($correoPersonal, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['error' => 'Correo personal inválido']);
    exit;
}

if ($fechaNacimiento && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaNacimiento)) {
    echo json_encode(['error' => 'Fecha de nacimiento inválida']);
    exit;
}

$correo = strtolower($username) . '@farmy.com';

try {
    $pdo = getDB();

    // Verificar correo único
    $check = $pdo->prepare("SELECT id FROM usuarios WHERE correo = ?");
    $check->execute([$correo]);
    if ($check->fetch()) {
        echo json_encode(['error' => 'Ya existe un usuario con ese correo']);
        exit;
    }

    // Verificar documento único
    if ($numDoc) {
        $checkDoc = $pdo->prepare("SELECT id FROM usuarios WHERE num_documento = ? AND tipo_documento = ?");
        $checkDoc->execute([$numDoc, $tipoDoc]);
        if ($checkDoc->fetch()) {
            echo json_encode(['error' => 'Ya existe un usuario con ese número de documento']);
            exit;
        }
    }

    // ✅ CORREGIDO: Orden correcto de parámetros
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = $pdo->prepare("
        INSERT INTO usuarios (
            nombre, apellidos, correo, password, rol, 
            tipo_documento, num_documento, celular, correo_personal, 
            fecha_nacimiento
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $nombre,           // 1. nombre
        $apellidos ?: null, // 2. apellidos
        $correo,           // 3. correo ✅ CORREGIDO
        $hash,             // 4. password ✅ CORREGIDO
        $rol,              // 5. rol
        $tipoDoc,          // 6. tipo_documento
        $numDoc ?: null,   // 7. num_documento
        $celular ?: null,  // 8. celular
        $correoPersonal ?: null, // 9. correo_personal
        $fechaNacimiento ?: null // 10. fecha_nacimiento
    ]);

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    error_log('Error agregar usuario: ' . $e->getMessage());
    echo json_encode(['error' => 'Error al crear el usuario: ' . $e->getMessage()]);
}
?>