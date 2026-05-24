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
$id = (int)($_POST['id'] ?? 0);

if (!$id) {
    echo json_encode(['error' => 'ID inválido']);
    exit;
}

try {
    $pdo = getDB();

    // Verificar que la medicina existe
    $check = $pdo->prepare("SELECT id FROM medicinas WHERE id = ?");
    $check->execute([$id]);
    if (!$check->fetch()) {
        echo json_encode(['error' => 'Medicina no encontrada']);
        exit;
    }

    // Los detalles de factura tienen ON DELETE SET NULL para medicina_id,
    // así que se puede eliminar libremente.
    $pdo->prepare("DELETE FROM medicinas WHERE id = ?")->execute([$id]);

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    error_log('Error eliminar medicina: ' . $e->getMessage());
    echo json_encode(['error' => 'Error al eliminar la medicina']);
}