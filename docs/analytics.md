# GA4: medición mínima con consentimiento previo

ID: `G-G7LEBNWNLS`. Integración directa, sin GTM.

## Arquitectura y reversión

- `config/analytics.php`: configuración pública, responsable y dos interruptores. `enabled=false` impide emitir el gestor de consentimiento y cargar GA4 en nuevas páginas. `google_settings_verified=false` también bloquea la integración. No hay claves secretas ni cambios en MySQL.
- Un archivo privado opcional `config/analytics.local.php` (ignorado por Git y protegido por la carpeta config) puede sobrescribir valores. La variable de entorno `INFOJURIDICA_ANALYTICS_CONFIG` permite una configuración aislada para pruebas.
- `includes/analytics.php`, incluido una vez al final de `index.php`, `includes/noticia-head.php` e `includes/listing-head.php`. La constante de inclusión y la guarda del navegador impiden inicializarlo dos veces.
- No se incluye en `padron/index.php`, CMS ni plantilla de correo. Las vistas previas y ocultas quedan bloqueadas aunque utilicen un head público.
- `assets/js/analytics.js`: consentimiento básico; no descarga Google ni envía pings sin aceptación. No usa Google Tag Manager.
- `privacidad/`: política y cambio de preferencias. El footer suma únicamente el enlace de privacidad; el diseño editorial, URLs y formularios existentes no se modifican.
- Para revertir completamente, revertir el commit de esta integración. Para desactivar rápidamente, cambiar `enabled` a `false` y desplegar. Un documento ya abierto necesita recargarse; el bloqueo no elimina datos que Google haya recibido anteriormente.

## Configuración de la propiedad

El responsable confirmó para este ID:

1. Medición mejorada desactivada por completo, incluidas búsquedas, formularios, historial, clics, descargas, vídeos y scroll.
2. Google Signals desactivado.
3. Recopilación de datos proporcionados por usuarios desactivada.
4. Retención de usuarios y eventos en dos meses, sin restablecimiento por actividad.

Google indicó que los cambios de retención pueden tardar 24 horas en aplicarse. Los informes agregados no están sujetos a ese plazo de retención. Revisar estos ajustes si se modifica la propiedad: son una condición de la integración, no pueden imponerse de forma íntegra desde PHP. No vincular destinos publicitarios ni añadir etiquetas paralelas. El código mantiene denegados ad_storage, ad_user_data y ad_personalization y desactiva señales/publicidad en la configuración del tag.

## Datos y rutas permitidas

Solo HTTPS en el host exacto `infojuridica.com.ar`, con aplicación habilitada y lectura GET. Localhost, otros hosts, puertos alternativos, HTTP, POST, CMS, previews, borradores, ocultas y errores no se miden.

Lista permitida: home, listados de noticias/secciones, Opinión, Agenda, publicaciones públicas y actividades públicas. No se miden buscadores (incluido el buscador general), formularios del newsletter, altas, bajas ni tokens. Padrón queda excluido por ruta, por ausencia física del include y por la guarda del navegador, hasta una revisión específica futura.

- Ningún término de búsqueda, correo, DNI, tomo/folio, campo de formulario, enlace clickeado ni resultado del padrón se incorpora al dataLayer.
- Se rechazan páginas con parámetros no previstos. Solo se admite `pagina` entero en los listados y el ID validado de una actividad publicada; sus query strings nunca se envían. Esto también excluye visitas con UTM, `_gl`, tokens o parámetros arbitrarios: se prioriza privacidad sobre atribución de campañas.
- Los listados envían su ruta fija y un título fijo. Las notas envían una ruta estadística como `/noticias/articulo-42` o `/opinion/articulo-42`, y `Noticia #42` / `Opinión #42`; no se usa el slug ni el título real. Son identificadores estadísticos, no nuevas URL públicas; el ID se corresponde con el del CMS. La agenda usa `/agenda/actividad-7`.
- `page_location`, `page_title` y `page_referrer` se fijan antes del tag. El referente se deja vacío; también se utiliza `ignore_referrer`. La descarga del tag usa `referrerPolicy=no-referrer`; el documento medido establece `strict-origin-when-cross-origin` para evitar URL completas en cabeceras a terceros.
- Los fragmentos no se envían. Los únicos fragmentos que permiten medir la ruta base son las anclas editoriales conocidas de la home; cualquier otro fragmento impide cargar el tag.
- Una única configuración con `send_page_view:false` y un único evento manual `page_view` por documento. No se añaden escuchas de formularios, búsqueda ni clics. Si detecta otra instalación de gtag/GTM, esta integración no arranca.
- GA4 puede producir eventos técnicos propios de sesión/engagement. Por eso se fijan los mismos campos depurados globalmente y se exige desactivar la medición mejorada en la propiedad.

## Consentimiento y política

No se reutiliza el consentimiento del newsletter. La elección explícita acepta/rechaza con botones equivalentes, enlace a política y aviso de tratamiento/transferencia internacional por Google. Rechazar mantiene el funcionamiento del sitio. La elección/version/fecha se guardan localmente durante 180 días, sin identificador aleatorio; no se crea una base de datos nueva de consentimientos.

Tras aceptar, las cookies GA propias duran hasta 30 días, sin renovación automática por cada visita. No se prometen visitas anónimas: Google recibe los datos técnicos/IP necesarios para la conexión. Al retirar consentimiento se activa `ga-disable`, se borran cookies `_ga` accesibles y se recarga para descargar el tag. Las pestañas escuchan cambios en la elección. No borra retroactivamente datos recibidos por Google.

Responsable, domicilio y correo proporcionados por el usuario: Ivan Montano; Av. Pte. Julio A. Roca 620; contacto@infojuridica.com.ar. La política describe la finalidad, destinatarios, transferencia internacional opcional, plazos, derechos y contacto, además de separar newsletter/padrón. El consentimiento expreso comprende el tratamiento y la transferencia indicada; esta revisión técnica no equivale a una certificación jurídica general del negocio.

Fuentes consultadas:
- Ley 25.326, arts. 5, 6 y 12: https://www.argentina.gob.ar/normativa/nacional/ley-25326-64790/texto
- AAIP, transferencias y consentimiento expreso: https://www.argentina.gob.ar/transferencias-internacionales
- Consentimiento básico (bloqueo de Google antes de aceptar): https://developers.google.com/tag-platform/security/guides/consent?consentmode=basic
- Page views manuales y duplicados: https://developers.google.com/analytics/devguides/collection/ga4/views
- PII en URL, títulos, búsquedas y formularios: https://support.google.com/analytics/answer/6366371
- Configuración de cookies: https://developers.google.com/tag-platform/security/guides/customize-cookies
- Retención y límites de informes agregados: https://support.google.com/analytics/answer/7667196

## Verificación sin enviar datos reales

```
php tools/check-analytics.php
node tools/check-analytics-browser.cjs
```

El segundo comando requiere Playwright instalado en el entorno local. Intercepta todas las solicitudes: no se envían eventos a Google. Comprueba ausencia de solicitudes antes de aceptar y después de rechazar/retirar, un solo page_view, datos de formulario ficticios fuera del dataLayer, URLs sensibles, consentimiento vencido y diseño a 320/393/768/1440 px. El primero no usa red ni base de datos.

También se comprobó la biblioteca real de gtag, descargada para una prueba aislada y con todos los endpoints de recolección interceptados: exactamente un page_view con ID interno, sin título/slug, correo o DNI ficticios ni referente del padrón. Ningún evento de esa prueba salió a Google.

Después de desplegar: una visita real solo aparece en GA4 si esa persona acepta. En el navegador, rechazar debe dejar cero solicitudes a googletagmanager/google-analytics; aceptar debe cargar un tag y un page_view, con dl/dt/dr depurados. Confirmar ausencia completa en padrón y CMS incluso con una aceptación previa. No probar con documentos o correos reales.
