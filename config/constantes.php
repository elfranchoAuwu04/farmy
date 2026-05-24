<?php
define('APP_NAME', 'Farmy');
define('ROL_ADMIN',     'admin');
define('ROL_OPERATIVO', 'operativo');
define('SESSION_TIMEOUT', 3600); // 1 hora

// ── Seguridad: Rate limiting en login ────────────────────────
define('LOGIN_MAX_ATTEMPTS',    5);   // intentos máximos
define('LOGIN_WINDOW_SECONDS',  300); // ventana de 5 minutos

// ── CORS: dominios permitidos ────────────────────────────────
// Agrega aquí el dominio donde esté desplegada tu app
define('ALLOWED_ORIGINS', [
    'http://localhost',
    'http://localhost:8080',
    'http://127.0.0.1',
    // 'https://tudominio.com', // <- descomenta y agrega en producción
]);

// ── Subida de imágenes: tipos MIME permitidos ─────────────────
define('ALLOWED_IMAGE_MIMES', [
    'image/jpeg',
    'image/png',
    'image/webp',
    'image/gif',
]);
define('MAX_IMAGE_SIZE_BYTES', 2 * 1024 * 1024); // 2 MB
