<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

requiereAdmin();

try {

    $pdo = getDB();

    $sql = "
        SELECT
            id,
            nombre,
            apellidos,
            correo,
            rol,
            activo,
            tipo_documento,
            num_documento,
            celular,
            correo_personal,
            fecha_nacimiento,
            creado_en,
            ultimo_login
        FROM usuarios
        ORDER BY creado_en ASC
    ";

    $stmt = $pdo->query($sql);

    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'  => true,
        'usuarios' => $usuarios
    ]);

} catch (PDOException $e) {

    error_log(
        'Error listar usuarios: ' .
        $e->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'error'   => 'Error al obtener usuarios',
        'detalle' => $e->getMessage()
    ]);
}