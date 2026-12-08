# NORCENTRO – asistente Gemini

1. Haz una copia de tu proyecto actual. Copia los archivos de este ZIP sobre tu carpeta de trabajo, conservando tu .git local y tus imágenes/datos locales.
2. Copia configuracion/gemini.ini.example a configuracion/gemini.ini (o conserva tu archivo existente). Introduce tu API_KEY y MODEL=gemini-3.8-flash. No compartas la clave. Preferiblemente configura GEMINI_API_KEY como variable de entorno del servidor o NORCENTRO_GEMINI_CONFIG con una ruta fuera de htdocs.
3. Copia configuracion/database.ini.example a configuracion/database.ini y configura el usuario, contraseña, puerto y base de datos de tu instalación existente. Se mantienen las variables NORCENTRO_DB_* como prioridad. Se retiró la contraseña incrustada del PHP: rota esa contraseña si fue compartida o publicada.
4. En XAMPP activa PHP curl y mbstring y PDO MySQL. Reinicia Apache si cambias php.ini. No desactives la verificación TLS.
5. Comprueba que Apache rechaza acceso HTTP a configuracion/gemini.ini y database.ini (403/404). No publiques estos archivos. En producción sirve únicamente public/.
6. Abre el sitio, recarga Ctrl+F5 y prueba: «Tengo 13000 soles, ¿qué moto recomiendas?», «Compara NS160 y NS200», «¿Y cuál tiene stock?». Debe aparecer Respuesta con IA si Gemini responde; Modo de atención básica si falla. Revisa error.log para códigos HTTP 403/429/404. La lista de modelos no garantiza cuota.
7. Reiniciar conversación elimina el historial de la sesión. Se conservan hasta cuatro intercambios exitosos. El catálogo y las ofertas se consultan en cada turno. No se envían registros de clientes; los mensajes del usuario se envían a Google cuando se usa IA. El filtro de datos personales es básico, no exhaustivo. Revisa las condiciones de tratamiento de datos del proveedor antes de producción.
8. Antes de git add, ejecuta git status y git check-ignore configuracion/gemini.ini configuracion/database.ini. Si estaban registrados, retíralos del índice y rota claves expuestas. No uses git push --force.

Endpoint existente POST public/api/asistente.php: JSON {"mensaje":"..."}, encabezado X-CSRF-TOKEN de la sesión. Devuelve respuesta y modo (gemini/local). Para reiniciar: {"mensaje":"Reiniciar","accion":"reiniciar"}. Conserva el límite por sesión de 20/minuto; para producción agrega límites globales/IP y presupuesto de API. No se implementan endpoints independientes de crédito, voz, imágenes o compras; el asistente no realiza transacciones.

Validación realizada: php -l en archivos PHP modificados y node --check en JavaScript. No se ha ejecutado con MariaDB ni con una API Key real en este entorno.
