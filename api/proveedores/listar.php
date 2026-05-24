<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
header('Content-Type: application/json');

try {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT * FROM proveedores ORDER BY nombre ASC");
    $proveedores = $stmt->fetchAll();
    echo json_encode(['success' => true, 'proveedores' => $proveedores]);
} catch (PDOException $e) {
    error_log('Error listar proveedores: ' . $e->getMessage());
    echo json_encode(['error' => 'Error al obtener proveedores']);
}

