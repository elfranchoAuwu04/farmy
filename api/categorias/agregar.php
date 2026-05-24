<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');
requiereAdmin();

$nombre = trim($_POST['nombre'] ?? '');

if (!$nombre) {
    echo json_encode(['error' => 'El nombre es obligatorio']);
    exit;
}

try {
    $pdo = getDB();

    $check = $pdo->prepare("SELECT id FROM categorias WHERE LOWER(nombre)=LOWER(?)");
    $check->execute([$nombre]);

    if ($check->fetch()) {
        echo json_encode(['error' => 'La categoría ya existe']);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO categorias (nombre) VALUES (?)");
    $stmt->execute([$nombre]);

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['error' => 'Error al crear categoría']);
}