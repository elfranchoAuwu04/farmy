<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/csrf.php';

header('Content-Type: application/json');
requiereAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

csrfVerificar();
$id       = (int) ($_POST['id']       ?? 0);
$password = trim($_POST['password']   ?? '');

if (!$id || strlen($password) < 8) {
    echo json_encode(['error' => 'Datos inválidos. La contraseña debe tener al menos 8 caracteres']);
    exit;
}

try {
    $pdo  = getDB();
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    $stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
    $stmt->execute([$hash, $id]);

    if ($stmt->rowCount() === 0) {
        echo json_encode(['error' => 'Usuario no encontrado']);
        exit;
    }

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    error_log('Error cambiar clave: ' . $e->getMessage());
    echo json_encode(['error' => 'Error al cambiar la contraseña']);
}