<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../config/database.php';
header('Content-Type: application/json');
requiereAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit(json_encode(['error' => 'Método no permitido']));
}

$nombre    = trim($_POST['nombre'] ?? '');
$nit       = trim($_POST['nit'] ?? '');
$contacto  = trim($_POST['contacto'] ?? '');
$telefono  = trim($_POST['telefono'] ?? '');
$correo    = trim($_POST['correo'] ?? '');
$direccion = trim($_POST['direccion'] ?? '');

if (empty($nombre)) {
    exit(json_encode(['error' => 'El nombre del proveedor es obligatorio']));
}

try {
    $pdo = getDB();
    $sql = "INSERT INTO proveedores (nombre, nit, contacto, telefono, correo, direccion) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $pdo->prepare($sql)->execute([$nombre, $nit, $contacto, $telefono, $correo, $direccion]);
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    error_log('Error agregar proveedor: ' . $e->getMessage());
    echo json_encode(['error' => 'Error al guardar el proveedor.']);
}