# Manual interno de políticas y procedimientos de datos personales
Estado: BORRADOR, no publicar hasta revisión legal

Nota: no es asesoría legal. La Ley 1581 de 2012 (art. 17, literal k) exige que el responsable adopte un manual interno para cumplir la ley y atender consultas y reclamos. Este borrador reúne cómo se hace hoy en Guardia Virtual; un abogado debe revisarlo. [VALIDAR CON ABOGADO: contenido mínimo y numeración de los artículos citados.]

## 1. Quién es responsable

- Responsable del tratamiento y de atender solicitudes: los propietarios, a través de guardiavirtual.co@gmail.com.
- Persona designada para las solicitudes de titulares: los representantes legales, Hernán Darío Muñoz Carrillo y Jhon Mario Quintero Muñoz. [VALIDAR CON ABOGADO: si debe haber una persona o área designada formalmente.]
- Todo el que tenga acceso al panel conoce este manual y la política.

## 2. Qué datos se tratan y dónde

| Dato | Dónde | Quién accede | Plazo |
|---|---|---|---|
| Cotizaciones (nombre, correo, teléfono, municipio, detalle) y notas de seguimiento | Base de datos, tabla `quotes` | Propietarios, por el panel | 12 meses, purga automática |
| Autorizaciones (fecha, versión, hash de la política, hash de la IP) | Tabla `consents` | Propietarios (base de datos) | Mientras exista la cotización o reseña |
| Reseñas | Tabla `reviews` | Propietarios, por el panel | No aprobadas 12 meses; rechazadas 1 día; aprobadas hasta que el autor pida retirarlas |
| Registro de solicitudes de titulares | Tabla `privacy_log` | Propietarios | Evidencia de atención, sin datos personales (solo hash del correo) |
| Contador de visitas | Tablas `page_hits` y `hit_salts` | Propietarios, solo agregado en el panel | 120 días; la sal diaria se borra al día siguiente |
| Copias de seguridad cifradas | Cloudflare R2 (almacenamiento de copias de seguridad cifradas; el proveedor no puede leerlas porque la llave de descifrado solo la tienen los propietarios) | Propietarios (llave de descifrado) | Las copias rotan según `backup.keep` |

No se recogen datos sensibles ni de menores. Si alguien los envía por error, se eliminan y se anota la solicitud.

## 3. Control de acceso al panel

- Cada propietario tiene su propia cuenta, con contraseña. Se crean con `bin/create-admin.php`.
- La sesión caduca a los 30 minutos sin uso y a las 8 horas en total. Hay bloqueo temporal tras intentos fallidos.
- La exportación a CSV contiene datos personales: se usa solo cuando hace falta, se guarda en un lugar seguro y se borra al terminar.
- Las notas de seguimiento no deben contener datos sensibles (salud, orientación, creencias, datos de menores) ni datos de terceros.
- Quien deje la empresa pierde el acceso el mismo día. [VALIDAR CON ABOGADO: si se requiere un acuerdo de confidencialidad con quien acceda al panel.]

## 4. Solicitudes de titulares (consultas y reclamos)

El procedimiento detallado, con los comandos, está en `procedimiento-derechos-titular.md`. En resumen:

1. Registrar la fecha de recibo de la solicitud (correo a guardiavirtual.co@gmail.com).
2. Verificar la identidad de quien pide, con el correo o teléfono usado en la cotización. [VALIDAR CON ABOGADO: qué verificación exigir.]
3. Consulta: responder en máximo 10 días hábiles (prórroga de 5 con aviso del motivo). Reclamo: máximo 15 días hábiles (prórroga de 8). Si el reclamo está incompleto, pedir lo que falta dentro de los 5 días siguientes; sin respuesta en 2 meses se entiende desistido. [VALIDAR CON ABOGADO: plazos.]
4. Ejecutar: consulta y supresión con `bin/subject-request.php export|delete` (la exportación incluye el estado y las notas de seguimiento); la rectificación se hace a mano según el procedimiento. Entregar el resultado y borrar los archivos temporales.
5. Los datos borrados pueden quedar en copias de seguridad cifradas hasta que roten; se informa al titular.
6. Guardar el registro de que se atendió (`privacy_log`).

## 5. Revocación de la autorización

La revocación se trata como una solicitud de supresión (punto 4). Si la persona tiene una relación contractual con la empresa, se explica qué datos deben conservarse por ley.

## 6. Incidentes de seguridad

Un incidente es cualquier pérdida, acceso no autorizado, robo o alteración de datos personales (por ejemplo, una cuenta del panel comprometida, una copia de seguridad perdida o una exportación CSV enviada por error).

1. Detectar y avisar de inmediato a los propietarios.
2. Contener: cambiar contraseñas, cerrar sesiones, revocar accesos, aislar el servidor si es necesario.
3. Evaluar: qué datos, cuántas personas y qué riesgo corren.
4. Notificar a la Superintendencia de Industria y Comercio (SIC) por el canal que ella indique, en el plazo que establezca. [VALIDAR CON ABOGADO: plazo y canal; entiendo que la SIC pide reportar dentro de los 15 días hábiles siguientes a la detección, pero debe confirmarse.]
5. Informar a las personas afectadas cuando el riesgo lo justifique. [VALIDAR CON ABOGADO.]
6. Registrar el incidente, sus causas y las medidas tomadas.

## 7. Proveedores (encargados)

Antes de usar un proveedor que trate datos por cuenta de la empresa, se revisa dónde los guarda y se deja constancia del contrato o de las condiciones aceptadas. Hoy: alojamiento (Hetzner, Alemania, a través de Latinoamérica Hosting), correo de las cotizaciones (el servidor de correo del mismo hosting, con un buzón del dominio), Cloudflare Turnstile y Cloudflare R2 (almacenamiento de copias de seguridad cifradas; el proveedor no puede leerlas porque la llave de descifrado solo la tienen los propietarios). El aviso interno de cada solicitud llega al correo de los propietarios: si ese buzón es de un servicio externo (por ejemplo Gmail), ese servicio también recibe los datos de la solicitud y debe contarse como proveedor. [VALIDAR CON ABOGADO: si hace falta un contrato de transmisión de datos con cada uno.]

## 8. Retención y eliminación

La eliminación es automática (`bin/purge.php`, tarea programada diaria). Debe verificarse cada mes que la tarea corre: los archivos de latido (`status_dir`) y el log muestran la última ejecución. La tarea también borra las sales del contador de visitas.

## 9. Cambios y revisión

- Cualquier cambio en qué datos se recogen, para qué o con quién se comparten requiere actualizar la política (cada versión nueva tiene un hash y las autorizaciones anteriores conservan su versión).
- Los cambios sustanciales se comunican a los titulares antes de aplicarlos.
- Este manual se revisa al menos una vez al año y cada vez que se agregue una función que trate datos (por ejemplo, la venta en línea).
