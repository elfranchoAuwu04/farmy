<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

requiereAdmin();

csrfVerificar();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

$id     = (int) ($_POST['id']     ?? 0);
$activo = (int) ($_POST['activo'] ?? -1);

if (!$id || !in_array($activo, [0, 1])) {
    echo json_encode(['error' => 'Datos inválidos']);
    exit;
}

// No permitir que el admin se desactive a sí mismo
if ($id === (int) $_SESSION['user_id'] && $activo === 0) {
    echo json_encode(['error' => 'No puedes desactivar tu propia cuenta']);
    exit;
}

try {
    $pdo  = getDB();
    $stmt = $pdo->prepare("UPDATE usuarios SET activo = ? WHERE id = ?");
    $stmt->execute([$activo, $id]);

    if ($stmt->rowCount() === 0) {
        echo json_encode(['error' => 'Usuario no encontrado']);
        exit;
    }

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    error_log('Error toggle estado: ' . $e->getMessage());
    echo json_encode(['error' => 'Error al cambiar el estado']);
}