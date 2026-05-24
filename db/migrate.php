<?php
require_once __DIR__ . '/../config/database.php';

try {
    $pdo = getDB();
    echo "Conexión exitosa a Neon.\n";

    $schema = file_get_contents(__DIR__ . '/schema.sql');
    
    // Ejecutar sentencia por sentencia para mejor manejo de errores
    $sentencias = array_filter(
        array_map('trim', explode(';', $schema)),
        fn($s) => $s !== ''
    );

    foreach ($sentencias as $sql) {
        $pdo->exec($sql);
    }
    echo "Tablas creadas correctamente.\n";

    // Crear admin inicial
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE correo = ?");
    $stmt->execute(['admin@farmy.com']);

    if (!$stmt->fetch()) {
        $hash = password_hash('1234abcd..', PASSWORD_BCRYPT, ['cost' => 12]);
        $pdo->prepare("INSERT INTO usuarios (nombre, correo, password, rol) VALUES (?, ?, ?, 'admin')")
            ->execute(['Administrador', 'admin@farmy.com', $hash]);
        echo "Admin creado: admin@farmy.com / 1234abcd..\n";
    } else {
        echo "Admin ya existe.\n";
    }

} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}