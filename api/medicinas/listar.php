<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

try {
    $pdo = getDB();

    $sql = "SELECT 
                m.id,
                m.nombre,
                m.descripcion,
                m.precio,
                m.stock,
                m.stock_minimo,
                m.fecha_vencimiento,
                m.imagen,
                m.categoria_id,
                m.proveedor_id,
                c.nombre AS categoria,
                p.nombre AS proveedor
            FROM medicinas m
            LEFT JOIN categorias c ON m.categoria_id = c.id
            LEFT JOIN proveedores p ON m.proveedor_id = p.id
            ORDER BY m.id DESC";

    $stmt = $pdo->query($sql);
    $medicinas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'medicinas' => $medicinas
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}