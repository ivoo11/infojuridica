# CMS de INFO JURÍDICA — primera etapa

Implementado en local; no se publicó ni se conectó al hosting. El portal conserva su modo de demostración hasta habilitar la conexión. No se importan artículos ficticios a la base real.

## Qué permite

- Ingresar a `/admin/` con un usuario privado; cerrar sesión y caducidad de 30 minutos de inactividad.
- Crear/editar noticias y columnas de opinión. Guardar borradores, consultar su vista previa privada, publicar ahora o indicar una fecha futura (Argentina, GMT-3).
- Retirar una publicación volviéndola a borrador, sin borrar contenido.
- Cargar autores con nombre, cargo y fotografía; seleccionarlos en las publicaciones.
- Subir/reemplazar imagen, descripción accesible y epígrafe/crédito. JPG, PNG y WebP, hasta 5 MB y 20 megapíxeles. Se convierte a JPG y reduce a un máximo de 2000 px; las transparencias quedan sobre blanco.
- Elegir destacados y En contexto, con opciones de ubicación: Últimas noticias, Noticia principal o Destacada junto a la principal. El primer destacado es la noticia principal; el resto ocupa hasta tres lugares laterales. Si no hay destacados, se usa la noticia más reciente. Últimas noticias muestra hasta seis noticias; Opinión, hasta tres columnas; En contexto, hasta tres publicaciones seleccionadas.
- Las publicaciones visibles alimentan portada, noticia/opinión, categorías y búsqueda. Los borradores y fechas futuras no son públicos. La fecha futura se evalúa al cargar la página y no requiere cron.
- Seleccionar un párrafo y aplicar Cita destacada, Subtítulo o Párrafo con los botones del editor; consultar la vista del formato. Internamente se conservan los marcadores de texto compatibles con las notas existentes. Se guarda texto plano; HTML no se ejecuta. Un editor enriquecido, enlaces editoriales e inserción de imágenes dentro del cuerpo quedan pendientes.

El compartir sigue al final del artículo. Se conserva el versionado CSS/JS con `filemtime()`. La configuración `app/home-settings.php` sigue controlando AHORA y publicidad; Agenda se oculta al activar la base para evitar publicar actividades ficticias. Su administración, publicidad, usuarios/roles y SEO avanzado son etapas posteriores.

## Requisitos

PHP 8.3 o posterior (usar una versión con soporte vigente: https://www.php.net/supported-versions.php), extensiones PDO MySQL, mbstring, fileinfo y GD (con JPG/PNG/WebP), MySQL 8 o MariaDB 10.6+, Apache con `.htaccess` y HTTPS en el hosting. No requiere Composer. `uploads/` debe ser escribible por PHP; no usar permisos 777.

## Instalación en cPanel (cuando se autorice el despliegue)

1. Guardar una copia del sitio y de cualquier base existente. Crear una **base vacía nueva**, por ejemplo `cuenta_infojuridica`, en Bases de datos MySQL. Crear un usuario y asignarlo exclusivamente a esa base con sus privilegios. cPanel agrega un prefijo al nombre: copiar los nombres completos.
2. Importar `database/schema.sql` en esa base desde phpMyAdmin. No importar sobre una base que ya tenga estas tablas. El esquema contiene usuarios, categorías, autores, publicaciones y límite de intentos de acceso; no contiene contraseñas ni publicaciones de muestra.
3. Copiar `config/example.php` a `config/local.php` y completar host (habitualmente `localhost`), puerto, nombre completo de base, usuario y contraseña. Mantener `enabled => false` hasta terminar la preparación. No enviar credenciales por chat ni guardar este archivo en Git.
4. Crear el primer usuario desde Terminal de cPanel, estando dentro de la raíz del proyecto:

   ```sh
   php tools/create-admin.php editor@tu-dominio.com "Tu nombre"
   ```

   La contraseña se ingresa de forma privada y se guarda únicamente su hash. Usar entre 12 y 72 bytes. Si la base todavía está vacía y no se importó desde phpMyAdmin, `php tools/install.php` instala el esquema y se niega a trabajar sobre una base con tablas.
5. Si cPanel no ofrece Terminal, ejecutar **en la computadora local**:

   ```sh
   php tools/create-admin.php --sql editor@tu-dominio.com "Tu nombre"
   ```

   Copiar únicamente la sentencia `INSERT INTO users ...` generada y ejecutarla en la pestaña SQL de phpMyAdmin de la base nueva. No publicar esa sentencia ni la contraseña. El comando no se conecta a ninguna base en modo `--sql`.
6. Subir los archivos del proyecto con la raíz pública correcta, los `.htaccess` de `config/`, `app/`, `database/`, `tools/`, `admin/` y `uploads/`. No subir copias de trabajo, capturas, pruebas ni contenido de `.git`. El `.htaccess` de `uploads/` prohíbe ejecución de scripts y listado de archivos; los directorios privados no son descargables desde Apache.
7. Cambiar `enabled` a `true`. Ingresar a `/admin/`. Crear un borrador con imagen y probar vista previa. Publicarlo y comprobar portada, categoría, búsqueda, compartir y `/padron/`. La base vacía presenta una portada de inicio sin noticias ficticias; cargar contenido real antes de abrir el portal al público.
8. Antes de dar por terminado el despliegue, verificar HTTPS, PHP sin `display_errors`, límites de subida suficientes (por ejemplo `upload_max_filesize=6M` y `post_max_size=8M`), permisos de `uploads/` y que acceder por URL a los directorios privados devuelva 403. Apache/cPanel no se probó desde esta computadora.

No hay instalador web ni registro público de usuarios. Para crear otro editor, repetir el comando con otro correo. Esta primera versión tiene un único nivel de acceso editorial; no ofrece roles diferenciados ni una interfaz de recuperación de contraseña.

## Copias de seguridad

Exportar la base completa desde phpMyAdmin y guardar `uploads/`, `config/local.php` y el código. Base e imágenes deben respaldarse juntas. Mantener copias fuera de la raíz pública. Probar una restauración en otra base antes de depender del respaldo. Retirar una publicación no elimina su imagen; limpieza de archivos y respaldo automatizado están pendientes.

## Pruebas locales

Se probó el esquema en una instancia MySQL aislada y sin red, usando datos ficticios y una configuración temporal externa al proyecto (`INFOJURIDICA_CONFIG`). El entorno de prueba no habilita la base en el sitio habitual. Resultados y capturas están en el espacio de trabajo de esta conversación.

La base se guarda en UTC; el editor y la fecha pública usan Argentina. No se consultó ni modificó la API externa del padrón. No se hicieron commits, push ni despliegue.

## Uso del editor actualizado

- En Publicaciones, usar Editar para modificar una nota ya publicada. Guardar cambios actualiza su contenido conservando fecha y estado.
- Guardar borrador admite una nota incompleta con título; no la hace pública.
- Publicar ahora exige bajada/cuerpo y una imagen para noticias (autor para Opinión). Ignora una programación anterior del borrador y publica en el momento.
- Pasar a borrador retira una nota publicada.
- Programar para más adelante abre la fecha GMT-3 y la acción Programar publicación; requiere una fecha futura.
- Seleccionar un párrafo y pulsar Cita destacada aplica el estilo con la línea roja en la vista del editor y en el artículo.
- No hay campo numérico Orden en portada. Las ubicaciones son opciones descriptivas. Al elegir una nueva noticia principal publicada, la principal anterior pasa al grupo de destacados.

No hay cambios de esquema ni migración de la base para esta mejora. La ruta del logo compartido usa `/assets/img/logo-infojuridica.png`, válida también desde las categorías.

## Barra AHORA

En el panel, AHORA permite editar el texto y un enlace opcional. Vaciar el texto y guardar oculta la barra sin dejar espacio. Los cambios se guardan en MySQL. La tabla site_settings se crea automáticamente si todavía no existe (requiere permiso CREATE en la base); también puede importarse database/settings.sql. El aviso anterior se conserva hasta la primera edición. No hace falta volver a importar schema.sql sobre una base instalada.

## Archivo con fecha anterior

En el editor, desplegar Publicar con fecha anterior, indicar fecha/hora de Argentina y usar Publicar con esta fecha (Guardar con esta fecha para una nota ya visible). La publicación queda visible inmediatamente y Últimas noticias la ordena por la fecha seleccionada. Se conserva created_at como registro interno de creación. No requiere migración. Publicar ahora mantiene su comportamiento; Guardar cambios conserva la fecha existente y la programación futura sigue siendo una acción separada. Guardar borrador no aplica la fecha anterior.

## Enlaces legibles

Las publicaciones reales usan /noticias/slug y /opinion/slug. El CMS genera un slug desde el título, sin tildes ni espacios, y resuelve títulos repetidos con sufijos. En Enlace de la publicación puede editarse. Cambiar el título no cambia automáticamente un enlace existente. Los slugs anteriores y los enlaces noticia.php?id=… redirigen al actual; los borradores y fechas futuras siguen siendo privados.

Las tablas post_slugs y post_urls se crean automáticamente al activar la función (requiere CREATE). Los registros existentes reciben su slug sin modificar sus fechas, estado ni contenido. No reimportar schema.sql; database/slugs.sql permite preparar las tablas manualmente. En MAMP/Apache se usa .htaccess y mod_rewrite; para pruebas con php -S usar tools/router.php como router. Los enlaces de la maqueta continúan usando los IDs.

## Principal y laterales independientes

La pantalla Portada tiene cuatro posiciones manuales: principal y lateral 1/2/3. Publicar o cambiar fecha de una noticia no modifica esa selección. No hay relleno automático con noticias recientes. Una posición sin seleccionar, o cuya noticia pase a borrador, queda vacía. Todas las noticias visibles siguen en Últimas noticias por fecha (seis en home; archivo paginado en /noticias/).

La tabla home_slots se crea automáticamente con las selecciones destacadas existentes, sin rellenar posiciones desde Últimas noticias. No reimportar schema.sql; database/home-slots.sql es la opción manual. Los antiguos campos featured/home_order quedan conservados como datos históricos de compatibilidad; las selecciones actuales se guardan en home_slots. El editor de noticia enlaza a Portada; no administra posiciones desde la publicación.

## Agenda

La pantalla Agenda permite crear actividades con título, descripción, fecha/horario de inicio y finalización opcional (GMT-3), modalidad, lugar o plataforma, imagen opcional y enlace de inscripción. Guardar borrador requiere título; Publicar ahora exige descripción, inicio y lugar. Editar permite Guardar cambios o Pasar a borrador. Cancelar cambios confirma si hay modificaciones pendientes. La vista previa se abre en otra pestaña y requiere sesión editorial.

Las actividades publicadas aparecen en el carrusel de portada y /agenda/ ordenadas por inicio. Finalizado el evento se retira de próximas actividades sin borrarlo. Si no hay finalización, se conserva hasta el fin del día de inicio en Argentina. Con la base activa y sin actividades próximas, la sección de portada se oculta. Las actividades pasadas publicadas conservan su página directa.

La tabla events se crea automáticamente al usar Agenda; en una base existente puede importarse únicamente database/events.sql. No reimportar schema.sql. No se agregan actividades ficticias a la base real.

## Negritas dentro del cuerpo

Seleccionar palabras o una frase dentro del párrafo y pulsar Negrita (Ctrl+B o ⌘B). Repetir sobre la selección para quitarla. Se conserva como **texto** y se representa en negrita en la vista previa y en el artículo, incluidas las citas. El pegado de texto con negritas también conserva ese formato. No requiere cambios de base; HTML sigue escapado.

## Actividades con varias jornadas

Fechas y horarios permite agregar un día por fila, con fecha y horas de inicio/cierre separadas y opcionales. Agregar otra fecha conserva los horarios de la última fila para facilitar jornadas iguales. Cada día puede tener otro horario. No se muestra medianoche como hora si no fue indicada. Las actividades se mantienen en próximas hasta la última jornada (cierre conocido o fin del día).

La tabla adicional event_days se crea automáticamente (permiso CREATE), o importar solo database/event-days.sql en la base existente. No reimportar schema.sql. Los eventos anteriores conservan sus fechas y se muestran con compatibilidad; para convertir un rango continuo en jornadas, editar y confirmar las fechas y horarios.


## Newsletter: preparación editorial

Desde Newsletter → Nueva edición se propone una principal y cinco noticias, tomadas de las publicaciones visibles más recientes. Se pueden reemplazar, quitar o reordenar usando los seis lugares. Se excluyen borradores, publicaciones programadas y columnas de opinión. La selección del newsletter no modifica la portada. Por ahora se proponen las seis más recientes; no se lleva un historial de noticias enviadas porque el envío aún no está implementado.

Guardar borrador vuelve al listado. Guardar y ver preview guarda la edición y abre su vista previa en otra pestaña; la pestaña original queda vinculada al mismo borrador. Cancelar cambios confirma si se descarta contenido modificado. Las vistas previas requieren sesión de editor y no son públicas.

La plantilla usa tablas, estilos en línea, imágenes y enlaces absolutos del dominio de producción. Incluye una introducción opcional y hasta tres próximas actividades; la agenda se oculta si no hay actividades. Al editar, se usan los contenidos vigentes de las noticias; todavía no se congela una versión para enviar.

Esta etapa NO envía correos: no hay botón de envío, conexión SMTP, programación ni baja pública. El registro inicial de suscriptores se describe a continuación. El pie muestra una aclaración de vista previa, no un enlace ficticio de baja. El próximo paso es implementar estos componentes con noreply@infojuridica.com.ar y límite inicial de 90 destinatarios por 24 horas, más envíos de prueba contabilizados. La configuración newsletter de config/example.php es únicamente una reserva deshabilitada para esa integración. No copiar ni reemplazar la configuración completa de una base ya configurada. No guardar contraseñas de correo en Git.


## Solicitudes de suscripción y consentimiento

El banner compartido permite ingresar el correo y suscribirse en la misma página. El botón expresa la aceptación del texto visible; se registra su versión y fecha. El alta deja al suscriptor activo inmediatamente y muestra «Ya estás suscripto». No se envía un correo de confirmación ni se verifica la propiedad de la dirección. Repetir el alta no duplica el registro.

La baja automática utiliza un enlace personal incluido en cada correo. GET muestra la confirmación y POST registra la baja; también admite List-Unsubscribe=One-Click. El historial de consentimiento se conserva. Una nueva suscripción voluntaria vuelve a activar la dirección e invalida los enlaces de baja anteriores.

Newsletter → Ver suscriptores permite activar solicitudes antiguas pendientes únicamente si tienen consentimiento registrado. Los envíos comprueban el estado activo antes de entregar cada correo. Para configurar SMTP, previsualizar, enviar una prueba y preparar una edición, consultar [newsletter-envios.md](newsletter-envios.md). La información del responsable de datos y contacto todavía debe completarse.

## Fallo o documento adjunto

En el editor de publicaciones, abrir «Adjuntar fallo o documento PDF (opcional)», subir el PDF y guardar. Se permite un archivo por publicación de hasta 10 MB y un nombre visible editable, por defecto «Fallo completo». Si PHP tiene un límite de subida inferior, ampliarlo en Hostinger (upload_max_filesize al menos 10M, post_max_size mayor que el PDF más los demás campos). La tabla post_documents se crea automáticamente, o puede importarse database/post-documents.sql sin reemplazar tablas existentes.

El bloque aparece después del cuerpo y antes de compartir, solo si hay un adjunto. «Ver documento» abre otra pestaña y «Descargar PDF» fuerza la descarga. Se puede reemplazar o quitar desde el editor; subir un archivo nuevo reemplaza el anterior aunque se haya marcado quitar. Los PDFs se guardan en uploads/documents con acceso directo denegado mediante .htaccess; documento.php comprueba que la nota esté publicada y su fecha haya llegado. Un editor autenticado puede abrirlos desde la vista previa. Ocultar una nota también oculta su PDF. Los registros de adjuntos se eliminan en cascada al borrar la publicación.

## Recuperación del editor

El editor guarda una copia local del texto en el navegador al escribir y la sincroniza con una copia privada en editor_recovery después de una pausa. No publica ni actualiza posts automáticamente: las publicaciones y sus fechas solo cambian al guardar o publicar explícitamente. Cada copia pertenece al editor autenticado y a esa nota; una publicación nueva recibe una clave propia en su URL. Los respaldos se ofrecen durante siete días.

Si vence la sesión, el texto permanece en el mismo navegador y se ofrece iniciar sesión con regreso al editor. «Recuperar texto» restaura los campos; «Descartar respaldo» conserva la versión guardada. Un guardado correcto limpia ambas copias. Cancelar cambios conserva la confirmación existente y descarta el respaldo si se confirma salir. El texto se guarda localmente incluso sin conexión si el navegador permite almacenamiento. Evitar limpiar los datos del navegador antes de recuperar. Las imágenes y PDFs no se incluyen: guardar la publicación para conservar los archivos o volver a seleccionarlos después de una interrupción.

La tabla se crea automáticamente desde database/editor-recovery.sql. No cambia la duración de la sesión; solo se sincronizan cambios nuevos, sin mantener una sesión abierta artificialmente cuando no se escribe. Pruebas aisladas cubren cierre de sesión, retorno seguro, recuperación desde navegador y servidor, guardado de nuevo borrador y aislamiento entre usuarios.

## Enlaces dentro del cuerpo

Seleccionar una palabra o frase y pulsar Enlace (Ctrl+K o ⌘K). Completar el texto y una dirección http:// o https:// y pulsar Aplicar enlace; Cancelar conserva el cuerpo anterior. Para editar o quitar un enlace, ubicar el cursor dentro de él y volver a pulsar Enlace. El editor conserva la sintaxis [texto](https://direccion) en el cuerpo y muestra el resultado en Ver formato del texto. Las URLs con paréntesis se codifican al insertarlas. Los enlaces se abren en otra pestaña y se muestran en bordó institucional, subrayados. También se conservan los enlaces absolutos válidos al pegar contenido HTML. El renderizado escapa HTML y rechaza protocolos ejecutables y URLs con credenciales. No requiere cambios de base de datos.

## Portada automática y posiciones fijas

La selección existente se conserva al activar esta mejora. Cuando aparece una noticia publicada nueva (incluida una programada al llegar su fecha), se completan principal y tres laterales por published_at descendente y por id en caso de empate. Opiniones, borradores y noticias futuras quedan fuera. Los cambios de contenido no disparan rotación. Las notas con fecha anterior se ubican por esa fecha, no por el momento de edición.

Portada permite cambiar las cuatro noticias manualmente. Una selección sin fijar dura hasta la próxima noticia nueva. «Fijar esta posición» reserva ese lugar y excluye esa noticia del resto para evitar repeticiones. «Completar con las más recientes» guarda los fijos elegidos y recalcula ahora los demás lugares. Cancelar cambios conserva su confirmación habitual. Una posición fija cuya nota se oculta queda reservada y no muestra contenido privado; eliminar esa noticia libera el lugar y su fijación. Sin suficientes noticias visibles, quedan posiciones vacías. Últimas noticias conserva su orden independiente y sigue mostrando todas las noticias publicadas.

Se crean home_slot_pins y el estado home_auto_seen en site_settings sin modificar los registros existentes de publicaciones. Los SQL están en database/home-automatic.sql. La sincronización bloquea posiciones dentro de una transacción para que las actualizaciones de portada no mezclen selecciones.

## Newsletter en el lateral de portada

La home incluye una pieza editorial de suscripción debajo de las noticias secundarias: fondo bordó, titular en serif y formulario integrado. Reutiliza el mismo endpoint, texto de aceptación, CSRF, campo trampa y alta directa del newsletter existente; no genera correos de confirmación. Al aparecer este bloque se omite el banner de newsletter del pie solo en la home. En las páginas interiores, y si no hay lateral de noticias, se mantiene el banner compartido. En tablet la pieza ocupa todo el ancho del lateral y en móvil queda debajo de las secundarias. No altera las posiciones ni las fijaciones de portada.

## Archivo de Opinión

/opinion/ reúne las columnas publicadas y visibles, con autor, retrato circular, bajada y fecha, de más reciente a más antigua y con seis columnas por página. La home sigue mostrando solo las últimas tres. «Todas las columnas» aparece debajo de ese bloque únicamente cuando hay más de tres columnas visibles; en ese mismo umbral, Opinión en el menú y el footer lleva al archivo en lugar de /#opinion. Los borradores y las publicaciones programadas aún futuras no se cuentan. El cambio se activa automáticamente sin configuración del CMS.


## Fotos dentro de entrevistas

Solo el formato Entrevista muestra el panel «Fotos dentro de la entrevista». Admite hasta 12 bloques independientes: foto única horizontal, mosaico de dos fotos en mitades iguales o mosaico con una imagen grande y cuatro pequeñas. El mosaico de dos mantiene sus columnas también en celular y usa la misma separación de 6 píxeles que el de cinco. Cada bloque se inserta con «Insertar aquí» como un párrafo `[[fotos:N]]`; se puede mover esa marca o repetirla. El cuerpo conserva preguntas, respuestas, negritas, citas y enlaces.

Las imágenes se validan y optimizan con el mismo cargador de la portada y se guardan junto con la publicación. Los archivos recién seleccionados no forman parte del respaldo automático de texto; deben seleccionarse nuevamente si se abandona el editor antes de guardar. La configuración, epígrafes y marcas sí forman parte de ese respaldo. El editor respeta el límite de archivos por subida de PHP; se pueden guardar bloques en varias tandas.

Quitar una marca oculta el bloque en la web después de guardar, pero conserva sus fotos para reinsertarlo. «Eliminar bloque y sus fotos» requiere confirmación y solo elimina al guardar con éxito. Un guardado fallido no borra imágenes existentes; tampoco se eliminan archivos todavía referenciados por otros bloques, portadas o autores. Si dos editores cambian los bloques simultáneamente se pide revisar la versión guardada antes de sobrescribirlos. El almacenamiento adicional se crea automáticamente en `interview_photo_blocks` (definición en `database/interview-photos.sql`) y no cambia URLs ni posiciones de portada.

Cada foto interior permite ajustar el encuadre por arrastre con mouse o dedo y volver a centrarlo con «Centrar foto». También admite flechas del teclado al enfocar la imagen y la tecla Inicio para centrar. La posición se guarda por imagen dentro de sus metadatos; no se modifica el archivo original. Las fotos previas conservan el centro (50/50) hasta que se ajusten.

## Recorte de retratos en Autores

Autores permite centrar cada retrato por arrastre y ajustar el zoom de 1× a 4×. Funciona al subir una foto y al editar una existente de uploads. La guía circular corresponde al uso del retrato en el sitio; Guardar autor genera un JPEG cuadrado de hasta 800 × 800 píxeles, sin guardar una copia de la foto completa nueva. Para recuperar zonas excluidas de un recorte ya guardado hay que volver a cargar la original.

Editar nombre o cargo sin ajustar ni reemplazar el retrato conserva su archivo actual. Al aplicar un recorte se crea un archivo nuevo y la referencia del autor se actualiza al guardar; el anterior se retira únicamente si no lo usan otros autores, portadas o bloques de entrevista. Se validan tamaño, formato y rango de zoom, se respeta la orientación EXIF de JPEG y se detectan cambios de retrato realizados desde otra edición. No cambia la estructura de la base de datos.

## El Debate
En Tipo elegí Debate. Usa el mismo cuerpo, imagen, enfoque y acciones de una noticia normal; la categoría queda guardada para clasificación interna, mientras que las etiquetas públicas y la ubicación muestran DEBATE. Las URL y los slugs conservan el formato /noticias/. La home muestra solamente el Debate publicado más reciente, debajo de En contexto; borradores, ocultas y programadas para el futuro no entran. Si no hay Debates publicados, no aparece el bloque. Los Debates quedan fuera de las tres tarjetas de En contexto.

La publicación destacada de El Debate no se repite en las posiciones superiores de portada ni en Últimas noticias. Si ocupaba una posición fija, se libera ese lugar y se completa por fecha; los demás fijos se conservan. El listado general y las búsquedas siguen incluyéndola.
