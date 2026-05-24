<?php
function cargarEnv(string $ruta): void {
    if (!file_exists($ruta)) return;
    $lineas = file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lineas as $linea) {
        $linea = trim($linea);
        if ($linea === '' || str_starts_with($linea, '#')) continue;
        if (!str_contains($linea, '=')) continue;
        [$clave, $valor] = explode('=', $linea, 2);
        $_ENV[trim($clave)] = trim($valor);
        putenv(trim($clave) . '=' . trim($valor));
    }
}

cargarEnv(__DIR__ . '/../.env');
cargarEnv(__DIR__ . '/../../.env'); // por si se llama desde db/

function getDB(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $host     = $_ENV['DB_HOST']     ?? '';
    $db       = $_ENV['DB_NAME']     ?? '';
    $user     = $_ENV['DB_USER']     ?? '';
    $pass     = $_ENV['DB_PASS']     ?? '';
    $port     = $_ENV['DB_PORT']     ?? '5432';
    $endpoint = $_ENV['DB_ENDPOINT'] ?? '';
    
    // Intentar los 3 formatos que Neon acepta, del más al menos compatible
    $intentos = [
        // Formato 1: options con endpoint (estándar Neon para libpq sin SNI)
        "pgsql:host={$host};port={$port};dbname={$db};sslmode=require;options=endpoint={$endpoint}",
        // Formato 2: con %3D (URL-encoded)
        "pgsql:host={$host};port={$port};dbname={$db};sslmode=require;options=endpoint%3D{$endpoint}",
        // Formato 3: --cluster con comillas simples
        "pgsql:host={$host};port={$port};dbname={$db};sslmode=require;options='--cluster={$endpoint}'",
    ];

    $ultimoError = null;

    foreach ($intentos as $dsn) {
        try {
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,  
            ]);
            $pdo->exec("SET timezone = 'America/Bogota'");
            return $pdo; // Conectó — salir
        } catch (PDOException $e) {
            $ultimoError = $e;
            $pdo = null;
        }
    }

    // Ninguno funcionó
    error_log('DB Error: ' . $ultimoError->getMessage());
    http_response_code(500);
    die(json_encode(['error' => 'Error de conexión: ' . $ultimoError->getMessage()]));
}

