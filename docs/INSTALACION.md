# Manual de instalación y configuración — Norcentro

Guía para poner en marcha el sistema en una PC con XAMPP y en un hosting con PHP y MySQL.
Complementa la sección de instalación del `README.md`.

## 1. Requisitos

| Componente | Versión / detalle |
|---|---|
| PHP | 8.2 o superior (8.3 si también se publica `backend-laravel/`) |
| Extensiones PHP | `pdo_mysql`, `mbstring`, `curl`, `openssl`, `zip` (reporte Excel), `fileinfo` (subida de fotos) |
| Base de datos | MySQL 8 o MariaDB 10.6+ con cotejamiento `utf8mb4_unicode_ci` |
| Servidor web | Apache o LiteSpeed con `mod_rewrite` y archivos `.htaccess` habilitados |
| Producción | Certificado SSL (HTTPS) activo |

## 2. Instalación local (XAMPP)

1. Copia el proyecto en `C:\xampp\htdocs\nor_centro` e inicia **Apache** y **MySQL**.
2. En `C:\xampp\php\php.ini` verifica que estén activas `extension=pdo_mysql` y `extension=zip`; reinicia Apache.
3. Crea la base `norcentro_web` en phpMyAdmin (`utf8mb4_unicode_ci`).
4. Copia `configuracion/database.ini.example` como `configuracion/database.ini` y completa `HOST`, `PORT`,
   `NAME`, `USER` y `PASS` de tu MySQL.
5. Ejecuta las migraciones: `C:\xampp\php\php.exe scripts\migrar.php`
   (o importa en phpMyAdmin los archivos de `migraciones/` en orden, del 001 al 006).
6. Si la conexión falla, ejecuta `C:\xampp\php\php.exe scripts\diagnosticar-bd.php`: revisa la extensión,
   el puerto, el usuario y la existencia de la base paso a paso.
7. Abre `http://localhost:8080/nor_centro/` (cambia el puerto si tu Apache usa otro).

## 3. Despliegue en un hosting

1. **Subir el código.** Con SSH: `git clone https://github.com/6012915242-lab/Web-NORCENTRO.git` en la
   carpeta del sitio. Sin SSH: sube un ZIP del repositorio con el administrador de archivos y descomprímelo.
2. **Directorio público.** Lo ideal es que el dominio apunte a la carpeta `public/`. Si el hosting solo permite
   `public_html`, coloca ahí el proyecto completo: el `.htaccess` de la raíz redirige a `public/` y bloquea las
   carpetas internas (`configuracion/`, `storage/`, `scripts/`, `vistas/`, `.git/`, etc.).
3. **Base de datos.** Crea la base y un usuario propio desde el panel (no uses `root`). Importa las migraciones
   001 → 006 con phpMyAdmin o ejecuta `php scripts/migrar.php` por SSH.
4. **Conexión.** Crea `configuracion/database.ini` con los datos que entrega el panel del hosting.
   Ese archivo no se sube a GitHub.
5. **Permisos de escritura** (755 en carpetas): `storage/sessions/`, `storage/rate-limit/` y
   `public/img/motos/uploads/`. Sin `storage/rate-limit/` las APIs responden 503.
6. **HTTPS.** Activa el SSL gratuito del panel y fuerza la redirección a HTTPS. La cookie de sesión se marca
   como `Secure` automáticamente cuando la conexión es HTTPS.
7. **Servicios externos (opcionales).** Mercado Pago lee `MP_ACCESS_TOKEN`, `MP_WEBHOOK_SECRET` y
   `NORCENTRO_PUBLIC_URL` (URL pública con `https://`) desde variables de entorno o desde un archivo INI
   fuera de la carpeta pública indicado en `NORCENTRO_MERCADOPAGO_CONFIG`. Gemini usa `GEMINI_API_KEY` o
   `configuracion/gemini.ini`; la consulta de DNI usa `configuracion/factiliza.ini`. En hostings compartidos
   las variables se pueden definir con `SetEnv` en el `.htaccess` de la raíz.
8. **Usuario administrador.** Por SSH, desde la raíz del proyecto:
   ```bash
   NORCENTRO_NEW_USERNAME=admin NORCENTRO_NEW_PASSWORD='UnaClaveSegura' \
   NORCENTRO_NEW_NAME='Administrador' NORCENTRO_NEW_ROLE='Administrador' php scripts/crear-usuario.php
   ```

## 4. Verificación después de instalar

| Prueba | Resultado esperado |
|---|---|
| Abrir el dominio | Carga la página de inicio por HTTPS |
| Buscar en el catálogo | Las tarjetas cambian sin recargar la página |
| Abrir `https://TU-DOMINIO/api/catalogo.php?buscar=yamaha` en el navegador | 403 (la API solo responde al sitio) |
| Abrir `https://TU-DOMINIO/configuracion/database.ini` | 403 o 404 (no debe mostrarse) |
| Iniciar sesión como administrador | Acceso al panel según el rol |
| Ventas → Exportar ventas a Excel | Se descarga un `.xlsx` |
| `php scripts/probar_seguridad_publica.php https://TU-DOMINIO` (por SSH) | Todas las líneas en `OK` |
| Colección `docs/postman/norcentro-api.postman_collection.json` con `baseUrl` del dominio | Todas las pruebas en verde |

## 5. Errores frecuentes

| Síntoma | Causa probable | Solución |
|---|---|---|
| "El servicio no está disponible en este momento" | Datos de `database.ini` incorrectos o MySQL apagado | Revisar el archivo o ejecutar `scripts/diagnosticar-bd.php` |
| Las búsquedas muestran "No se pudo realizar la búsqueda" | JavaScript antiguo en caché o falta `storage/rate-limit/` | Recargar con Ctrl + F5 y revisar permisos de `storage/` |
| La API responde 403 en Postman | Falta la cabecera `X-Requested-With: XMLHttpRequest` | Agregarla a la petición |
| El reporte se descarga como CSV | La extensión `zip` de PHP no está activa | Activar `extension=zip` |
| No se suben fotos de motos | Sin permiso de escritura en `public/img/motos/uploads/` | Ajustar permisos de la carpeta |
| Se cierra la sesión o falla el inicio de sesión | `storage/sessions/` sin permiso de escritura | Dar permiso de escritura a la carpeta |

### HTTPS detrás de un proxy

Por defecto, el sistema solo reconoce HTTPS informado por el servidor web. Si se usa un proxy inverso, configura `NORCENTRO_TRUSTED_PROXIES` con las direcciones IP exactas de los proxies confiables, separadas por comas. Solo esas direcciones pueden aportar `X-Forwarded-Proto: https`. No incluyas direcciones públicas de clientes. Comprueba la configuración de red antes de activarla.
