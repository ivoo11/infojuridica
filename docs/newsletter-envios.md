# Envíos del newsletter

## Configuración privada en Hostinger

El código incluye PHPMailer y su autoloader para que el autodeploy no dependa de ejecutar Composer en Hostinger. No hay contraseñas en Git. La configuración MySQL config/local.php no se modifica.

Dentro de /home/u736192581/domains/infojuridica.com.ar/public_html:

```bash
cp -n config/mail.example.php config/mail.local.php
chmod 600 config/mail.local.php
nano config/mail.local.php
```

Completar smtp_password con la contraseña de noreply@infojuridica.com.ar en el servidor; nunca compartirla por chat. Mantener enabled=false durante la preparación. Hostinger SMTP usa smtp.hostinger.com, puerto 465 con TLS implícito. El código también admite 587 con STARTTLS. Ver https://www.hostinger.com/support/4305847-set-up-hostinger-email-on-your-applications-and-devices/ .

Verificar primero la configuración sin enviar un correo:

```bash
/opt/alt/php83/usr/bin/php tools/check-newsletter.php
```

Después de completar la contraseña, establecer enabled=true. Esto habilita el envío, pero NO crea campañas ni emite correos por sí solo. El archivo mail.local.php está excluido de Git y protegido por config/.htaccess.

## Proceso programado

Crear en Hostinger → Cron Jobs una tarea cada minuto con este comando, usando PHP 8.3 y la carpeta correcta:

```bash
/opt/alt/php83/usr/bin/php /home/u736192581/domains/infojuridica.com.ar/public_html/tools/newsletter-worker.php
```

El envío empieza en la solicitud de confirmación, procesando los destinatarios consecutivamente y reutilizando una conexión SMTP dentro de cada solicitud. No hay límite propio de cinco por minuto. Se conserva el límite diario de hasta 90 intentos en las últimas 24 horas compartido por pruebas y campañas. La antigua clave minute_limit ya no se utiliza; no hace falta modificar la configuración privada. Los límites reales y la velocidad de aceptación del proveedor siguen aplicando.

Cada solicitud tiene un presupuesto de 18 segundos para comenzar nuevos mensajes; una entrega SMTP en curso puede consumir su propio tiempo de conexión. Si queda cola, la página continúa inmediatamente con otra solicitud, sin esperar al minuto siguiente, incluso si la pestaña está en segundo plano mientras el navegador permita su ejecución. Mantenerla abierta hasta que termine. Si se cierra o pierde conexión, el cron existente retoma los pendientes como respaldo; no es el mecanismo principal. El worker también procesa consecutivamente durante su presupuesto de ejecución.
Antes de la primera prueba puede ejecutarse el worker a mano; sin mensajes preparados responde empty.

## Circuito editorial

Newsletter → Enviar → Enviar prueba prepara un correo individual e intenta enviarlo inmediatamente por su ID, sin procesar destinatarios ajenos. Si se alcanzó el cupo diario o el procesador está ocupado, queda en cola para el cron. El resultado usa una redirección para que recargar no repita el envío. No suscribe al destinatario y no manda mensajes a otros contactos. La edición de prueba contiene un pie aclaratorio; no tiene un token real de baja. El destinatario debe ser elegido expresamente en el CMS.

Enviar edición exige marcar que se revisó el contenido. Se congela la edición, noticias y agenda en un snapshot. Los destinatarios son los activos en ese momento. La misma edición no se puede preparar dos veces; para un próximo newsletter crear una edición nueva. Los cambios posteriores en el borrador no modifican una campaña preparada. El panel comienza a procesar la campaña confirmada mediante solicitudes POST autenticadas y protegidas con CSRF, mostrando progreso. Cada solicitud procesa consecutivamente los correos de esa campaña durante su presupuesto de ejecución y el navegador pide la siguiente sin demora artificial; el cron retoma la cola si se cierra la página. El bloqueo global de MySQL impide que ambos procesen simultáneamente. El procesador vuelve a comprobar el estado activo antes de cada correo.

Los errores SMTP quedan failed y nunca se reintentan automáticamente, porque una desconexión puede ocurrir después de que el servidor haya aceptado un correo. Si una ejecución se interrumpe, el mensaje queda processing: revisar con el proveedor antes de restaurarlo a queued para evitar duplicados. Enviar significa aceptado por el servidor SMTP; no garantiza que haya llegado a bandeja de entrada. No hay medición de aperturas ni gestión automática de rebotes en esta etapa.

## Altas sin correo de confirmación

Por decisión editorial, el formulario activa la suscripción al aceptar mediante el botón. Registra texto, versión, origen y fecha. No se verifica propiedad del correo, no se envían confirmaciones y confirmed_at permanece NULL. En el CMS se muestra Suscripto en lugar de Confirmado. Las solicitudes anteriores, creadas bajo el circuito pendiente, permanecen pendientes: pueden activarse expresamente desde Ver suscriptores si tienen consentimiento registrado.

Las bajas existentes se mantienen: enlace personal + confirmación sin sesión, y POST One-Click para clientes compatibles. Una nueva solicitud tras una baja vuelve a active por la nueva aceptación expresa, invalida los tokens anteriores y no hace pasar ese acto por una verificación de email. Un atacante puede registrar una dirección ajena; se mantienen validaciones, tokens de formulario, campo trampa, límites y baja sencilla.

## Activación y pruebas

Las pruebas locales usan exclusivamente una base temporal y un transporte simulado: se verifica MIME, TLS configurado, estados de cola, límite diario, envío consecutivo, snapshot, exclusión de bajas y duplicados. No se han enviado correos reales ni probado todavía las credenciales del servidor. Los datos del responsable y el contacto de privacidad siguen pendientes de completar; el texto de aceptación no sustituye esa información.

## Diseño de la edición
La noticia principal usa una imagen grande; las secundarias tienen miniaturas laterales con menor jerarquía. Imagen, título, bajada y enlaces mantienen destinos clickeables individuales compatibles con correo. «Incluir El Debate» agrega el último Debate publicado como bloque oscuro antes de Agenda; no se duplica si ya está elegido entre las noticias. Sin Debate publicado o con la opción desactivada, se omite. Al confirmar se congela también el Debate con su título, bajada e imagen. Las campañas anteriores sin ese dato no incorporan novedades durante su envío. Se usan tablas y estilos en línea; los lectores sin consultas de pantalla conservan el bloque de Debate horizontal. No se garantiza idéntica representación entre todos los lectores de correo.

Las secundarias reparten la fila de título e imagen en 60/40; la bajada ocupa el ancho debajo. «Incluir valores profesionales» añade al final una tabla de dos columnas con nombre e importe de todos los valores visibles del portal, sin animación. La edición enviada conserva los importes en su snapshot: no se consultan de nuevo por destinatario. Se excluyen referencias internas, elementos ocultos y vigencias futuras, igual que en la barra. Las campañas antiguas sin valores en su snapshot no los incorporan retroactivamente.

El bloque de Debate del correo muestra únicamente el título, la imagen en proporción 60/40 y el enlace, sin bajada. Los valores se distribuyen en cuatro columnas y, en lectores que admiten la adaptación móvil, en dos columnas hasta 420 px.
