<?php

// Copiar a ~/guardia-config/config.php (fuera del web root) y completar.
// Permisos: directorio 700, archivo 600. Nunca versionar el archivo real.
return [
    'db' => [
        'dsn' => 'mysql:host=localhost;dbname=CUENTA_guardia;charset=utf8mb4',
        'user' => 'CUENTA_usuario',
        'pass' => 'CAMBIAR',
    ],
    // Aceptado pero sin uso hasta la tarea 5 (correo).
    'smtp' => [],
    'turnstile_secret' => 'CAMBIAR',
    // Al menos 32 caracteres aleatorios, p. ej. `openssl rand -hex 32`. Si se cambia, los ip_hash previos dejan de coincidir.
    'ip_hash_secret' => 'CAMBIAR_MINIMO_32_CARACTERES_ALEATORIOS',
    'owners_emails' => ['dueno@example.com'],
    // versión de la política => sha256 del texto publicado en esa versión.
    'policy_versions' => [
        '2026-12' => '0000000000000000000000000000000000000000000000000000000000000000',
    ],
    // Origen exacto del sitio (esquema + host, sin barra final ni ruta).
    'site_origin' => 'https://example.com',
    // Solo pruebas/desarrollo: permite peticiones sin Origin ni Sec-Fetch-Site. Dejar en false.
    'allow_missing_origin' => false,
    // Solo desarrollo local: se rechaza (error fatal) si site_origin no es localhost/127.0.0.1. Dejar en false.
    'turnstile_dev_bypass' => false,
];
