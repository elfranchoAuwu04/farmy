-- seed.sql corregido (ejecutar migrate.php es mejor opción)
INSERT INTO usuarios (nombre, correo, password, rol)
VALUES (
    'Administrador',
    'admin@farmy.com',
    '$2y$12$HASH_GENERADO_POR_migrate.php',  -- usa migrate.php mejor
    'admin'
)
ON CONFLICT (correo) DO NOTHING;