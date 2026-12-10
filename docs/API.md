# API REST y comunicación asíncrona — Norcentro

Endpoints JSON de `public/api/`. Todos responden con `Content-Type: application/json`, `Cache-Control: no-store`
y las cabeceras de seguridad del sitio. Los errores usan el formato `{"ok": false, "mensaje": "..."}`.

## Protección común (`ApiMiddleware`)

| Control | Qué hace | Respuesta si falla |
|---|---|---|
| `exigirMetodo()` | Solo acepta los verbos HTTP definidos e informa la cabecera `Allow` | 405 |
| `exigirPeticionDelSitio()` | Rechaza navegación directa, peticiones de otros dominios y las que no envían `X-Requested-With: XMLHttpRequest`; es una defensa complementaria, no una autenticación | 403 |
| `validarCsrf()` | Compara el token de la sesión con `hash_equals` | 403 |
| `exigirOperacionAutenticada()` | Exige sesión válida y permiso RBAC del rol antes de una operación sensible | 401 / 403 |
| `limitarPeticiones()` | Límite por sesión y por IP (`LimiteIp`) | 429 + `Retry-After` |

La política CSP del sitio usa `default-src 'self'` y restringe scripts, conexiones y recursos a los orígenes
necesarios. Solo permite Google Fonts para estilos/fuentes y Google Maps para el iframe de contacto; no permite
plugins, marcos del sitio en terceros ni scripts inline.

El webhook de Mercado Pago no usa `exigirPeticionDelSitio()` porque lo llama el servidor de Mercado Pago;
en su lugar valida la firma HMAC (`x-signature`).

> **Importante:** `Origin`, `Sec-Fetch-*` y `X-Requested-With` pueden ser imitados por cualquier cliente HTTP.
> Por eso no conceden acceso a datos sensibles: `consulta-dni.php` exige primero una sesión persistida y el
> permiso `clientes.gestionar`, y después valida el token CSRF.

## Endpoints

| Endpoint | Método | Recurso | Parámetros | Códigos | Usado por |
|---|---|---|---|---|---|
| `api/catalogo.php` | GET | Motos del catálogo | `buscar` (1–100 caracteres) | 200, 400, 403, 405, 429, 503 | `busqueda-catalogo.js`, `asistente.js` |
| `api/pedidos.php` | GET | Estado de un pedido | `request_id` (UUID) | 200, 400, 403, 404, 429 | `order-status.js` |
| `api/pedidos.php` | POST | Crear pedido (contado o crédito) | JSON con productos, cliente y `csrf` | 201, 200, 403, 409, 413, 415, 422, 429, 502, 503 | `cart.js`, `credit-checkout.js` |
| `api/consulta-dni.php` | POST | Datos de una persona por DNI | `dni`, `_csrf` (formulario) | 200, 401, 403, 422, 429, 500, 503 | `consulta-dni.js` |
| `api/asistente.php` | POST | Respuesta del asistente virtual | JSON `mensaje`, cabecera `X-CSRF-TOKEN` | 200, 400, 403, 415, 429, 503 | `asistente.js` |
| `api/mercado-pago-webhook.php` | POST | Notificación de pago | `data.id`, cabeceras `x-request-id` y `x-signature` | 200, 401, 404, 500, 503 | Mercado Pago |

## Comunicación asíncrona (Fetch API)

| Funcionalidad | Evento | Endpoint | Método | Respuesta esperada | Actualización del DOM |
|---|---|---|---|---|---|
| Búsqueda en tiempo real del catálogo | `input` en `#busqueda-rapida` (debounce 350 ms, `AbortController`) | `api/catalogo.php?buscar=` | GET | `{"datos": [...]}` | `grid.replaceChildren(...)` y contador de modelos |
| Sugerencias del asistente | `input` en el campo del asistente | `api/catalogo.php?buscar=` | GET | `{"datos": [...]}` | Lista de sugerencias |
| Conversación del asistente | `submit` del formulario | `api/asistente.php` | POST | JSON con `respuesta` | Nuevo mensaje en el chat |
| Compra al contado / a crédito | `submit` del carrito o del formulario de crédito | `api/pedidos.php` | POST | `{"ok": true, "estado": ..., "checkout_url": ...}` | Redirección al pago o mensaje de confirmación |
| Estado del pago | Carga de la página de resultado y a los 4,5 s | `api/pedidos.php?request_id=` | GET | `{"ok": true, "estado": "..."}` | Insignia y mensaje del estado |
| Consulta de DNI | Clic en "Consultar DNI" | `api/consulta-dni.php` | POST | `{"ok": true, "datos": {...}}` | Autocompleta nombres y apellidos |

## Pruebas

- Colección de Postman: `docs/postman/norcentro-api.postman_collection.json` (14 peticiones con pruebas
  automáticas del código HTTP). Cambia la variable `baseUrl` y usa **Run collection**.
- Scripts de consola: `php scripts/probar_api_catalogo.php URL` y `php scripts/probar_seguridad_publica.php URL`.
- Navegador: F12 → Network → Fetch/XHR para ver cada petición, su código y la respuesta JSON.
