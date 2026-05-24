<?php
/**
 * includes/csrf.php
 * Funciones para protección CSRF.
 *
 * Uso en vistas (formularios HTML):
 *   <?= csrfInput() ?>
 *
 * Uso en endpoints API (JSON):
 *   csrfVerificar();  // aborta con 403 si el token no es válido
 *
 * Uso en endpoints que reciben FormData:
 *   csrfVerificarPost();
 */

if (session_status() === PHP_SESSION_NONE) session_start();

/** Genera el token si no existe y lo retorna. */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Retorna un campo oculto listo para insertar en un <form>. */
function csrfInput(): string {
    $token = csrfToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * Verifica el token enviado en una petición JSON (header X-CSRF-Token)
 * o en FormData ($_POST['csrf_token']).
 * Aborta con 403 si no es válido.
 */
function csrfVerificar(): void {
    $esperado = $_SESSION['csrf_token'] ?? '';

    // Buscar en header (peticiones fetch/axios)
    $enviado = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    // Si no viene en header, buscar en body POST (FormData)
    if (!$enviado) {
        $enviado = $_POST['csrf_token'] ?? '';
    }

    // Si no viene en ningún lado, leer del body JSON
    if (!$enviado) {
        $raw     = file_get_contents('php://input');
        $json    = json_decode($raw, true) ?? [];
        $enviado = $json['csrf_token'] ?? '';
    }

    if (!$esperado || !hash_equals($esperado, $enviado)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Token CSRF inválido']);
        exit;
    }
}
