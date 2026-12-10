# Norcentro – Sistema web de venta de motocicletas

Proyecto del curso **Desarrollo de Aplicaciones Web II** (UNTRM). Aplicación web en
**PHP 8 vanilla** con arquitectura **MVC de n-capas**, **ORM artesanal** sobre PDO y una
capa de seguridad con **middlewares y RBAC**.

## Instalación en XAMPP

1. Copia el proyecto en `C:\xampp\htdocs\nor_centro` e inicia **Apache** y **MySQL**.
2. En phpMyAdmin crea la base `norcentro_web` con cotejamiento `utf8mb4_unicode_ci`.
3. Ejecuta las migraciones desde la carpeta del proyecto:

   ```bash
   C:\xampp\php\php.exe scripts\migrar.php
   ```

   (También puedes importar en phpMyAdmin los archivos de `migraciones/` en orden: del 001 al 006).
4. Abre `http://localhost:8080/nor_centro/`.

La conexión se configura con `configuracion/database.ini` o con las variables de entorno
`NORCENTRO_DB_HOST`, `NORCENTRO_DB_PORT`, `NORCENTRO_DB_NAME`, `NORCENTRO_DB_USER` y `NORCENTRO_DB_PASS`.

Para el hosting, configura el directorio público del sitio en `public/`, habilita HTTPS
y define en el servidor las credenciales de base de datos, Gemini y Mercado Pago.
Los archivos de configuración privada y `storage/` deben quedar fuera del acceso web.
No uses la raíz completa del repositorio como directorio público. Comprueba en el hosting
que `configuracion/`, `storage/`, `.env` y `.git/` no puedan abrirse desde el navegador.
Para Laravel, define el entorno de producción, desactiva la depuración y habilita
cookies seguras únicamente después de configurar HTTPS. Verifica las rutas y realiza
una compra de prueba antes de aceptar pagos reales.

Mercado Pago lee `MP_ACCESS_TOKEN`, `MP_WEBHOOK_SECRET` y `NORCENTRO_PUBLIC_URL`
desde las variables del servidor. También admite un archivo INI privado indicado por
`NORCENTRO_MERCADOPAGO_CONFIG`; en XAMPP se busca por defecto en
`C:\xampp83\norcentro_config\mercadopago.ini`. Ese archivo debe permanecer fuera
del directorio público y del repositorio.
Configura en Mercado Pago la URL HTTPS del webhook con la ruta `api/mercado-pago-webhook.php`
respecto a la raíz pública del sitio, y prueba primero con cuentas y tarjetas de prueba.
La protección por IP usa `REMOTE_ADDR` y archivos en `storage/rate-limit/`: necesita
escritura en esa carpeta y almacenamiento compartido si se usan varios servidores.
Si hay un proxy, configura la IP real únicamente en proxies confiables y prueba los límites.
Los archivos de ese directorio requieren una política de limpieza periódica en el servidor.

**Consulta de DNI (opcional):** crea `configuracion/factiliza.ini` con la línea
`FACTILIZA_TOKEN = "tu-token"`. Ese archivo no se sube a Git.

**Backend Laravel (opcional):** dentro de `backend-laravel/` ejecuta `composer install`, copia `.env.example` a `.env` con los datos de MySQL y usa `php artisan serve`.

**Crear un usuario:** revisa las instrucciones al inicio de `scripts/crear-usuario.php`.

## Arquitectura

```
Navegador ──► public/index.php (Front Controller)
                 │
                 ├─ middlewares/   Seguridad (sesión, CSRF, cabeceras) → Autenticación → RBAC → Auditoría
                 ├─ nucleo/        DespachadorAcciones (POST) · MotorVistas · ContenedorDatos · ORM base
                 ├─ controladores/ Controladores delgados: reciben la petición y delegan
                 ├─ servicios/     Lógica de negocio: validaciones, cálculos de crédito, reglas
                 ├─ acceso_datos/  DAO (extienden ModeloBaseORM): consultas preparadas con PDO
                 ├─ modelos/       Entidades (implementan EntidadORM)
                 └─ vistas/        Plantillas HTML sin acceso a la base de datos
```

| Carpeta | Contenido |
|---|---|
| `public/` | Única carpeta pública: `index.php`, APIs JSON (`api/`), CSS, JS e imágenes |
| `nucleo/` | `ModeloBaseORM` (mapeo tabla → objeto, relaciones, transacciones), `EntidadORM`, `MotorVistas`, `DespachadorAcciones`, `ContenedorDatos` |
| `middlewares/` | `SeguridadMiddleware`, `AutenticacionMiddleware`, `AutorizacionRbacMiddleware`, `AuditoriaMiddleware`, `ApiMiddleware` |
| `migraciones/` | Esquema de la base de datos versionado (`001`–`006`) |
| `scripts/` | Herramientas de consola: `migrar.php` y `crear-usuario.php` |
| `configuracion/` | Conexión PDO, funciones de apoyo y certificados SSL para XAMPP |
| `storage/sessions/` | Sesiones de PHP (no se suben a Git) |
| `backend-laravel/` | API REST con Laravel que reutiliza los DAO y servicios del núcleo vanilla (`autoload.php`) |

## Seguridad implementada

- **CSRF:** token por sesión en cada formulario y en las APIs, validado con `hash_equals`.
- **XSS:** toda salida pasa por `Herramientas::escaparHtml()` y la entrada se sanea en el Front Controller.
- **Inyección SQL:** solo consultas preparadas; los nombres de columnas del ORM se validan.
- **Sesiones:** cookies `HttpOnly` y `SameSite`, regeneración del id al iniciar sesión, cierre por inactividad y sesión persistida en BD.
- **RBAC:** permisos por rol guardados en la BD (`roles`, `permisos`, `rol_permisos`), aplicados a páginas, acciones y APIs.
- **Cabeceras HTTP y CSP:** `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` y una CSP con
  `default-src 'self'`; scripts y conexiones solo del sitio; estilos propios/Google Fonts; imágenes locales o
  `data:`; y marcos limitados a Google Maps. En HTTPS añade `upgrade-insecure-requests` y HSTS.
- **Auditoría:** cada acción y cada acceso denegado se registran en `auditoria_seguridad`.
- **APIs solo para el propio sitio:** `ApiMiddleware::exigirPeticionDelSitio()` rechaza con 403 abrir un
  endpoint directamente en el navegador, las peticiones de otros dominios (`Sec-Fetch-Site`, `Origin`) y
  las que no envían `X-Requested-With: XMLHttpRequest`. Para probar con Postman agrega esa cabecera.
- **Límite de solicitudes:** por sesión y por IP (`LimiteIp`, archivos en `storage/rate-limit/`); al
  superarlo la API responde 429 con `Retry-After`.
- **Catálogo:** `api/catalogo.php` exige un término de búsqueda (400 si llega vacío), para no entregar
  todo el catálogo en una sola respuesta.

## Reporte de ventas en Excel

En **Ventas → Exportar ventas a Excel** se descarga un `.xlsx` con todas las ventas (cliente, DNI, moto,
serie, modalidad, montos y vendedor). Usa el mismo permiso RBAC que la página (`ventas.registrar`) y queda
registrado en la auditoría. Requiere `extension=zip` activa en `php.ini`; si no está, se descarga un CSV
que Excel también abre. El comprobante de cada venta se imprime o guarda como PDF desde
**Ver comprobante → Imprimir comprobante**.
