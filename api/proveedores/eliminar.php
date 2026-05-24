<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');
requiereAdmin();

$id = (int)($_POST['id'] ?? 0);

if (!$id) {
    echo json_encode(['error' => 'ID inválido']);
    exit;
}

try {
    $pdo = getDB();

    // validar si está en uso
    $check = $pdo->prepare("SELECT id FROM medicinas WHERE proveedor_id = ?");
    $check->execute([$id]);

    if ($check->fetch()) {
        echo json_encode(['error' => 'No puedes eliminar este proveedor porque tienes medicinas asociadas']);
        exit;
    }

    $pdo->prepare("DELETE FROM proveedores WHERE id=?")->execute([$id]);

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['error' => 'Error al eliminar']);
}