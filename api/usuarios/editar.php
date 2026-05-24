<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/csrf.php';

header('Content-Type: application/json');

requiereAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'error' => 'Método no permitido'
    ]);
    exit;
}

csrfVerificar();

$id = (int) ($_POST['id'] ?? 0);

$nombre            = trim($_POST['nombre'] ?? '');
$username          = trim($_POST['username'] ?? '');
$rol               = trim($_POST['rol'] ?? 'operativo');

$apellidos         = trim($_POST['apellidos'] ?? '');
$tipo_documento    = trim($_POST['tipo_documento'] ?? 'CC');
$num_documento     = trim($_POST['num_documento'] ?? '');
$celular           = trim($_POST['celular'] ?? '');
$correo_personal   = trim($_POST['correo_personal'] ?? '');
$fecha_nacimiento  = trim($_POST['fecha_nacimiento'] ?? '');

if (!$id || empty($nombre) || empty($username)) {
    echo json_encode([
        'error' => 'Nombre y usuario son obligatorios'
    ]);
    exit;
}

$correo = $username . '@farmy.com';

try {

    $pdo = getDB();

    // Verificar si el correo ya existe
    $check = $pdo->prepare("
        SELECT id
        FROM usuarios
        WHERE correo = ?
        AND id != ?
    ");

    $check->execute([$correo, $id]);

    if ($check->fetch()) {
        echo json_encode([
            'error' => 'El correo corporativo ya está en uso'
        ]);
        exit;
    }

    $sql = "
        UPDATE usuarios
        SET
            nombre = ?,
            correo = ?,
            rol = ?,
            apellidos = ?,
            tipo_documento = ?,
            num_documento = ?,
            celular = ?,
            correo_personal = ?,
            fecha_nacimiento = ?
        WHERE id = ?
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $nombre,
        $correo,
        $rol,
        $apellidos,
        $tipo_documento,
        $num_documento,
        $celular,
        $correo_personal,
        $fecha_nacimiento ?: null,
        $id
    ]);

    echo json_encode([
        'success' => true
    ]);

} catch (PDOException $e) {

    error_log($e->getMessage());

    echo json_encode([
        'error' => 'Error al actualizar usuario'
    ]);
}