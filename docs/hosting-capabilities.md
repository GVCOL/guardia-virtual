# Capacidades del hosting

Estado: CASI COMPLETO. Fecha: 2026-12-04. Fuentes: capturas de cPanel (inicio, PHP Selector, Cron jobs, Acceso SSH, Webmail), consulta pública del bloque de IP (RIPE) y comprobación de puertos y certificados desde la máquina de desarrollo.

## Confirmado

| Qué | Valor | Fuente |
|---|---|---|
| Proveedor y servidor | Latinoamérica Hosting, servidor `host43.latinoamericahosting.com` | Certificado TLS del FTP |
| Ubicación | Hetzner Online GmbH, Falkenstein, Alemania (`HETZNER-fsn1-dc7`, país DE) | Consulta RIPE |
| Panel | cPanel, tema jupiter | Captura |
| Dominio principal | `guardiavirtual.co`, SSL activo | Captura |
| PHP | Versión nativa 8.3 en uso. Disponibles 5.6, 7.0 a 7.4, 8.0 a 8.5 | Captura PHP Selector |
| Extensiones PHP | **Sin ver.** cPanel avisa que con la versión "native" no se pueden configurar extensiones: hay que elegir una versión explícita (por ejemplo 8.3 o 8.4) para verlas y activarlas | Captura PHP Selector |
| Cron jobs | Disponible. Ruta de PHP: `/usr/local/bin/php` o `/usr/local/bin/ea-php<versión>` (por ejemplo `ea-php83`) | Captura |
| Base de datos | MySQL/MariaDB (phpMyAdmin, "Manage My Databases", "Database Wizard") | Captura |
| FTP | Puerto 21 abierto con FTPS explícito (TLS 1.3, certificado válido para `host43.latinoamericahosting.com`) | Prueba de puerto y TLS |
| SSH | La página "Acceso SSH" existe (gestión de claves, sin claves instaladas), pero **el puerto 22 no responde** desde la máquina de desarrollo. Tratar SSH como no disponible | Captura y prueba de puerto |
| Git | "Control de versión de Git" disponible en cPanel | Captura |
| Correo saliente (SMTP) | Puertos 465 (SSL) y 587 abiertos. El certificado del servidor de correo es `guardiavirtual.co` (Let's Encrypt, válido) | Prueba de puerto y TLS |
| Correo entrante (IMAP) | Puerto 993 abierto | Prueba de puerto |
| Webmail | Roundcube. Cuota de 1 GB por buzón (visto en un buzón) | Captura |
| Backups del proveedor | "Backup", "Asistente de backup" y JetBackup 5 | Captura |

## Decisiones tomadas con estos datos

- **PHP:** fijar el dominio a **PHP 8.3** (no "native") para poder activar extensiones. Cumple el mínimo de 8.1 del plan 02 y 03.
- **Despliegue:** por **FTPS** desde GitHub Actions al servidor `host43.latinoamericahosting.com`. Respaldo: Git de cPanel con un archivo `.cpanel.yml`.
- **Migraciones de base de datos:** sin SSH, se ejecutan desde un script PHP protegido por token o, mientras tanto, desde phpMyAdmin. Esto reemplaza el uso de `php bin/migrate.php` por SSH que mencionan los planes 02 y 03.
- **Cron:** backups y borrado por retención se programan con cron de cPanel usando `/usr/local/bin/ea-php83`.
- **SMTP:** servidor `guardiavirtual.co`, puerto 465 con SSL, usuario y contraseña de un buzón dedicado (por ejemplo `cotizaciones@`). Pendiente crear ese buzón y confirmar SPF y DKIM.

## Por verificar

| Qué | Cómo | Si falla |
|---|---|---|
| Extensiones PHP `pdo_mysql`, `mbstring`, `openssl`, `ctype`, `filter`, `curl`, `gd`, `zip`, `xml`, `sodium` (`mbstring` y `openssl` los exige el envío de correo con PHPMailer) | En PHP Selector, elegir 8.3 y revisar la lista | Pedirlas al proveedor |
| Límites de PHP (`memory_limit`, `max_execution_time`) | En PHP Selector, "Opciones" | Reducir el tamaño del PDF |
| SPF, DKIM y DMARC del dominio | En cPanel, "Entregabilidad de email" | Configurarlos en el DNS |
| Si el puerto 22 responde desde otra red o está restringido a una lista de IP | Preguntar al proveedor | Seguir con FTPS |
| Cron: que la ejecución de un script PHP funciona con `ea-php83` | Crear una tarea de prueba que escriba un archivo | Ajustar la ruta |

## Consecuencias para el diseño

- **Correo y tiempo de ejecución:** la petición de cotización envía dos correos por SMTP en la misma petición (conexión única, 8 s de espera por paso; no se intenta el segundo correo si el primero falla por conexión o tarda más de 12 s). La espera típica en el peor caso es de unos 30 s, pero es una ESTIMACIÓN, no un tope: no están acotados la resolución DNS, el handshake TLS ni los pasos AUTH (hasta 8 s cada uno antes de la comprobación de 12 s), ni un servidor que se detenga a mitad de DATA. `max_execution_time` del hosting debe ser >= 60 s (pedir 60 s).
- **Transferencia internacional de datos:** los datos de las cotizaciones quedan en Alemania. La política de tratamiento y la casilla de autorización deben informarlo. Pregunta para el abogado (en `docs/legal/preguntas-para-abogado.md`).
- **Backups del proveedor:** JetBackup 5 ayuda, pero no reemplaza el respaldo propio cifrado fuera del hosting que pide el diseño.
