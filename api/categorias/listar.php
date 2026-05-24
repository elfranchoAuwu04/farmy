<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');
requiereAdmin();

try {
    $pdo = getDB();

    $stmt = $pdo->query("
        SELECT c.*, 
        (SELECT COUNT(*) FROM medicinas m WHERE m.categoria_id = c.id) AS total_medicinas
        FROM categorias c
        ORDER BY c.creado_en ASC
    ");

    echo json_encode([
        'success' => true,
        'categorias' => $stmt->fetchAll()
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['error' => 'Error al obtener categorías']);
}