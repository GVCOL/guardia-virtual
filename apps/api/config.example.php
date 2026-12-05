<?php

// Copiar a ~/guardia-config/config.php (fuera del web root) y completar.
// Permisos: directorio 700, archivo 600. Nunca versionar el archivo real.
return [
    'db' => [
        'dsn' => 'mysql:host=localhost;dbname=CUENTA_guardia;charset=utf8mb4',
        'user' => 'CUENTA_usuario',
        'pass' => 'CAMBIAR',
    ],
    // Vacío = no se envía correo (solo desarrollo). En producción, todas las claves son obligatorias.
    // secure: 'ssl' (puerto 465, SMTPS) o 'tls' (puerto 587, STARTTLS). Siempre con verificación del certificado.
    'smtp' => [],
    // 'smtp' => [
    //     'host' => 'mail.example.com', 'port' => 465, 'secure' => 'ssl',
    //     'user' => 'cotizaciones@example.com', 'pass' => 'CAMBIAR',
    //     'from_email' => 'cotizaciones@example.com', 'from_name' => 'Guardia Virtual',
    // ],
    // Responsable del tratamiento que se muestra en el correo al cliente (opcional, por defecto 'Guardia Virtual').
    'company_name' => 'Guardia Virtual',
    // Correo para ejercer derechos sobre los datos (opcional; si falta, no se muestra en el correo).
    'privacy_contact_email' => 'privacidad@example.com',
    // Carpeta (FUERA del web root, permisos 700) donde purge.php y backup-dump.php escriben la hora de su ultima ejecucion exitosa.
    'status_dir' => '/home/CUENTA/guardia-status',
    // Respaldo cifrado (bin/backup-dump.php). Solo la clave PUBLICA va aqui; la privada nunca sale de la maquina del dueno.
    // Generar el par con: php ops/backup/decrypt-dump.php keygen
    'backup' => [
        'dir' => '/home/CUENTA/guardia-backups',
        'public_key' => 'CAMBIAR_BASE64_CLAVE_PUBLICA',
        'keep' => 7,
    ],
    // Contacto impreso en el PDF de la cotización (opcional; si se quita la clave, el PDF muestra {{pendiente}}).
    // Las tres claves son obligatorias si se define; `email` debe ser un correo válido. Reemplazar los CAMBIAR antes del lanzamiento.
    'company_contact' => [
        'phone' => 'CAMBIAR_TELEFONO',
        'whatsapp' => 'CAMBIAR_WHATSAPP',
        'email' => 'contacto@example.com',
    ],
    'turnstile_secret' => 'CAMBIAR',
    // Al menos 32 caracteres aleatorios, p. ej. `openssl rand -hex 32`. Si se cambia, los ip_hash previos dejan de coincidir.
    'ip_hash_secret' => 'CAMBIAR_MINIMO_32_CARACTERES_ALEATORIOS',
    // Al menos 32 caracteres aleatorios, DISTINTOS de ip_hash_secret (`openssl rand -hex 32`). Los derechos del titular
    // (bin/subject-request.php) guardan en privacy_log solo el HMAC del correo con esta clave. Si se cambia, las filas
    // viejas de privacy_log dejan de poder compararse con un correo.
    'privacy_hash_secret' => 'CAMBIAR_MINIMO_32_CARACTERES_ALEATORIOS_DISTINTOS',
    'owners_emails' => ['dueno@example.com'],
    // versión de la política => sha256 del texto publicado en esa versión.
    // Agregue la entrada ANTES de desplegar el sitio con la política nueva;
    // `pnpm --filter @guardia/web policy:entry` imprime la línea exacta.
    // Los valores de abajo son de ejemplo, no son reales.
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
