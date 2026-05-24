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

    // Los detalles se eliminan en cascada (ON DELETE CASCADE)
    $stmt = $pdo->prepare("DELETE FROM facturas WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        echo json_encode(['error' => 'Factura no encontrada']);
        exit;
    }

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    error_log('Error eliminar factura: ' . $e->getMessage());
    echo json_encode(['error' => 'Error al eliminar la factura']);
}