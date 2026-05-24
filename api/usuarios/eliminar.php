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

if (!$id) {
    echo json_encode([
        'error' => 'ID inválido'
    ]);
    exit;
}

// Evitar eliminarse a sí mismo
if ($id === (int) $_SESSION['user_id']) {

    echo json_encode([
        'error' => 'No puedes eliminar tu propia cuenta'
    ]);

    exit;
}

try {

    $pdo = getDB();

    $stmt = $pdo->prepare("
        DELETE FROM usuarios
        WHERE id = ?
    ");

    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {

        echo json_encode([
            'error' => 'Usuario no encontrado'
        ]);

        exit;
    }

    echo json_encode([
        'success' => true
    ]);

} catch (PDOException $e) {

    error_log($e->getMessage());

    echo json_encode([
        'error' => 'Error al eliminar usuario'
    ]);
}