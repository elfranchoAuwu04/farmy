<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');
requiereAdmin();

$id = (int)($_POST['id'] ?? 0);
$nombre = trim($_POST['nombre'] ?? '');
$nit = trim($_POST['nit'] ?? '');
$contacto = trim($_POST['contacto'] ?? '');
$telefono = trim($_POST['telefono'] ?? '');
$correo = trim($_POST['correo'] ?? '');
$direccion = trim($_POST['direccion'] ?? '');

if (!$id || !$nombre) {
    echo json_encode(['error' => 'Datos inválidos']);
    exit;
}

if ($correo && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['error' => 'Correo inválido']);
    exit;
}

try {
    $pdo = getDB();

    $check = $pdo->prepare("SELECT id FROM proveedores WHERE LOWER(nombre)=LOWER(?) AND id!=?");
    $check->execute([$nombre, $id]);

    if ($check->fetch()) {
        echo json_encode(['error' => 'Ese nombre ya está en uso']);
        exit;
    }

    $stmt = $pdo->prepare("
        UPDATE proveedores SET 
            nombre=?, nit = ?, contacto=?, telefono=?, correo=?, direccion = ?
        WHERE id=?
    ");

    $stmt->execute([$nombre, $nit, $contacto, $telefono, $correo, $direccion ,$id]);
    
    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['error' => 'Error al actualizar']);
}