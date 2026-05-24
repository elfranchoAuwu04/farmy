<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');
requiereAdmin();

$id = (int)($_POST['id'] ?? 0);
$nombre = trim($_POST['nombre'] ?? '');

if (!$id || !$nombre) {
    echo json_encode(['error' => 'Datos inválidos']);
    exit;
}

try {
    $pdo = getDB();

    $check = $pdo->prepare("SELECT id FROM categorias WHERE LOWER(nombre)=LOWER(?) AND id!=?");
    $check->execute([$nombre, $id]);

    if ($check->fetch()) {
        echo json_encode(['error' => 'Ese nombre ya existe']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE categorias SET nombre=? WHERE id=?");
    $stmt->execute([$nombre, $id]);

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['error' => 'Error al actualizar']);
}