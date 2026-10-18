# Reservas de alojamiento: prueba técnica

API REST en PHP nativo para gestionar reservas de alojamiento, con vistas Twig e interfaz en JavaScript.

**Deploy:** https://reservas-prueba-tecnica.alwaysdata.net/

## Inicio rápido

```bash
git clone https://github.com/ShereCL/prueba-tecnica-reservas-php.git
cd prueba-tecnica-reservas-php
composer install
cp .env.example .env        # en Windows (cmd): copy .env.example .env
```

Después importa `database/reservas.sql` en MySQL, rellena `.env` con tus credenciales y arranca con `php -S localhost:8000 -t public`. Los pasos completos, con el usuario de BD, están en [Instalación en local](#instalación-en-local). Los tests se ejecutan con `composer test`.

## Requisitos

- PHP 8.1 o superior con las extensiones `pdo_mysql` y `mbstring`
- MySQL 8 o MariaDB 10.2+ (hacen falta las restricciones `CHECK`)
- Composer
- Desarrollado y probado con WampServer en Windows

## Instalación en local

1. Clona el repositorio. Si usas Apache de WAMP, hazlo dentro de la carpeta que sirve (`C:\wamp64\www`):

   ```bash
   git clone https://github.com/ShereCL/prueba-tecnica-reservas-php.git
   cd prueba-tecnica-reservas-php
   composer install
   ```

2. Importa la base de datos. En phpMyAdmin, pestaña **Importar**, **sin seleccionar ninguna base de datos**, y elige `database/reservas.sql`. O por consola:

   ```bash
   mysql -u root -p < database/reservas.sql
   ```

   El script crea la base `reservas`, las tablas y 10 reservas de ejemplo. Lleva `DROP TABLE IF EXISTS`, así que **reimportarlo borra los datos existentes** y los deja como al principio.

3. Crea un usuario de BD con permisos mínimos (cambia la contraseña):

   ```sql
   CREATE USER 'reservas_app'@'localhost' IDENTIFIED BY 'pon_aqui_una_contraseña_larga';
   GRANT SELECT, INSERT, UPDATE ON reservas.* TO 'reservas_app'@'localhost';
   ```

   Para una prueba rápida puedes usar `root` en el paso siguiente, pero no es lo recomendado (ver Seguridad).

4. Configura la conexión copiando la plantilla y editando los valores:

   ```bash
   copy .env.example .env      # Windows (cmd)
   cp .env.example .env        # Linux / macOS
   ```

   En WampServer, MySQL usa el puerto 3306 y MariaDB el 3307. Pon en `DB_PORT` el del servidor donde importaste el script.

5. Arranca la aplicación. La raíz web tiene que ser `public/`.

   **Opción A: servidor integrado de PHP** (lo más rápido):

   ```bash
   php -S localhost:8000 -t public
   ```

   **Opción B: host virtual en WampServer.** Añade a `httpd-vhosts.conf`:

   ```apache
   <VirtualHost *:80>
       ServerName reservas.local
       DocumentRoot "C:/wamp64/www/prueba-tecnica-reservas-php/public"
       <Directory "C:/wamp64/www/prueba-tecnica-reservas-php/public">
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

   Añade `127.0.0.1 reservas.local` al fichero `hosts` y reinicia Apache. Con Apache, `public/.htaccess` redirige a `index.php` todo lo que no sea un fichero existente.

6. Comprueba que funciona:

   ```bash
   curl http://localhost:8000/api/reservas
   ```

   Debe devolver `{"data": [...]}`. Los errores internos se registran en `var/log/app.log` (se crea solo; PHP debe poder escribir en `var/`).

## Despliegue

La aplicación está desplegada en **alwaysdata**:
https://reservas-prueba-tecnica.alwaysdata.net/

Montaje, por si hay que repetirlo:

1. En **Web > Sites**, un sitio de tipo **PHP** cuyo _Root directory_ apunta a la carpeta `public/` del proyecto. El código, `.env` y `vendor/` quedan fuera de la raíz web.
2. En **Databases > MySQL**, una base de datos (alwaysdata usa MariaDB, compatible con MySQL y con las restricciones `CHECK`). alwaysdata antepone el nombre de la cuenta (`<cuenta>_reservas`), así que el `CREATE DATABASE` y el `USE reservas` del script no sirven: en phpMyAdmin se selecciona esa base y se importa `database/reservas.sql` **sin esas dos sentencias**.
3. Subir el código con el zip de `git archive` (ver "Actualizar el despliegue"), descomprimirlo por SSH, ejecutar `composer install --no-dev --optimize-autoloader` y crear el `.env` en la raíz del proyecto (`DB_HOST=mysql-<cuenta>.alwaysdata.net`, `DB_PORT=3306`, y el nombre, usuario y contraseña de la base).
4. Activar la redirección de HTTP a HTTPS en la configuración del sitio.

Actualizar el despliegue tras un cambio (con todo confirmado en Git). El zip generado con `git archive` contiene solo lo versionado, así que no sube el `.env`, `vendor/` ni los logs, y el `.env` del servidor no se toca:

```bash
# En local
git archive --format=zip -o deploy.zip HEAD
scp deploy.zip <cuenta>@ssh-<cuenta>.alwaysdata.net:~/

# En el servidor (ssh <cuenta>@ssh-<cuenta>.alwaysdata.net)
unzip -o ~/deploy.zip -d <carpeta-del-proyecto>
cd <carpeta-del-proyecto>
composer install --no-dev --optimize-autoloader
rm ~/deploy.zip
```

Si en un cambio se elimina un fichero del repositorio, hay que borrarlo a mano en el servidor: descomprimir solo añade y sobrescribe.

Si el cambio toca `database/reservas.sql`, hay que volver a importarlo (borra los datos existentes, ver Instalación). Los errores internos de producción están en `var/log/app.log`.

**Limitación conocida:** según su documentación, alwaysdata solo permite dar a un usuario de base de datos todos los privilegios, solo lectura o ninguno, así que en producción no se puede aplicar el mínimo `SELECT, INSERT, UPDATE` que sí se usa en local. Se mitiga usando un usuario dedicado con permisos únicamente sobre la base de esta aplicación.

## Arquitectura

Cada capa solo habla con la inmediatamente inferior, con una excepción consciente: el servicio recibe también el `PDO` para controlar las transacciones (ver "Decisiones de diseño").

| Clase               | Responsabilidad                                                                   | Ubicación         |
| ------------------- | --------------------------------------------------------------------------------- | ----------------- |
| `Env`               | Lee el archivo `.env`                                                             | `src/Config/`     |
| `Database`          | Crea la conexión PDO (perezosa)                                                   | `src/Database/`   |
| `ReservaRepository` | Solo SQL de `reserva`                                                             | `src/Repository/` |
| `EventoRepository`  | Solo SQL de `reserva_evento`                                                      | `src/Repository/` |
| `ReservaValidator`  | Valida la forma de los datos de entrada                                           | `src/Validation/` |
| `ReservaService`    | Reglas de negocio y transacciones                                                 | `src/Service/`    |
| Excepciones         | `ValidationException`, `NotFoundException`, `ConflictException`, `HttpException`  | `src/Exception/`  |
| `Request`           | Encapsula la petición: método, ruta, query y cuerpo JSON (con sus comprobaciones) | `src/Http/`       |
| `Response`          | Construye y envía la respuesta (JSON o HTML) con sus cabeceras                    | `src/Http/`       |
| `Router`            | Asocia método + ruta con un manejador; distingue 404 de 405                       | `src/Http/`       |
| `ErrorHandler`      | Traduce cada excepción a JSON (API) o a página de error (HTML) y registra los 500 | `src/Http/`       |
| `ReservaController` | Traduce cada petición HTTP en una llamada al servicio; valida el `id` de la ruta  | `src/Controller/` |
| `PaginaController`  | Gestiona las páginas HTML: listado, detalle y nueva reserva                       | `src/Controller/` |
| `TemplateRenderer`  | Configura Twig y renderiza las plantillas HTML                                    | `src/View/`       |

Solo `public/` está pensado para ser accesible desde el navegador. El código, la configuración y `vendor/` quedan fuera.

## Base de datos

- **MySQL**, por ser el motor que se usa en el core según el enunciado y el predeterminado de mi entorno.
- **`importe` como `DECIMAL(10,2)`**, no `FLOAT`: los decimales de coma flotante no son exactos y con dinero acumulan errores.
- **`estado` como `ENUM`** y **`CHECK (fecha_salida > fecha_entrada)`**: la base de datos rechaza por sí sola datos incoherentes. Es una segunda barrera, además de la validación del servidor.
- **Clave foránea con `ON DELETE CASCADE`**: un evento no puede existir sin su reserva.
- **Índices** en `estado`, fechas y nombre del huésped, que son los tres filtros del listado.
- **`utf8mb4`** para soportar tildes, eñes y cualquier carácter Unicode.

## Capa HTTP

Flujo de una petición: `public/index.php` crea la `Request` → el `Router` busca el manejador → el controlador devuelve una `Response` → se envía. Cualquier excepción en ese recorrido, incluida la del propio envío, la captura el `ErrorHandler`, que es el único sitio donde se decide qué código HTTP corresponde a cada error. Las rutas bajo `/api` responden los errores en JSON y el resto de rutas los muestra como una página HTML (`templates/error.html.twig`) con el mismo código.

| Código | Cuándo                                                                  |
| ------ | ----------------------------------------------------------------------- |
| 200    | Consulta o cambio de estado correcto                                    |
| 201    | Reserva creada                                                          |
| 400    | Validación fallida, JSON inválido, cuerpo vacío o que no es un objeto   |
| 404    | Ruta o reserva inexistente (incluye ids que no son enteros positivos)   |
| 405    | La ruta existe pero no admite ese método (incluye cabecera `Allow`)     |
| 409    | Transición de estado no permitida                                       |
| 413    | Cuerpo de más de 1 MB                                                   |
| 415    | `Content-Type` distinto de `application/json`                           |
| 500    | Error inesperado: mensaje genérico + `referencia` para buscar en el log |

Formato de los errores:

```json
{"error": "Datos no válidos.", "errores": {"email_huesped": "El email no tiene un formato válido."}}
{"error": "Error interno del servidor.", "referencia": "a1b2c3d4"}
```

## API

Todas las respuestas son JSON. Las correctas envuelven el resultado en `data`; los errores usan `error` (ver "Capa HTTP").

| Método y ruta                     | Acción                                                   | Respuestas              |
| --------------------------------- | -------------------------------------------------------- | ----------------------- |
| `GET /api/reservas`               | Listar con filtros `estado`, `desde`, `hasta`, `huesped` | 200, 400                |
| `GET /api/reservas/{id}`          | Detalle con historial de eventos                         | 200, 404                |
| `POST /api/reservas`              | Crear una reserva                                        | 201, 400, 413, 415      |
| `PATCH /api/reservas/{id}/estado` | Cuerpo `{"estado": "confirmada"}`                        | 200, 400, 404, 409, 415 |

El `id` debe ser un entero positivo; cualquier otro valor da 404.

### Listar

```
GET /api/reservas?estado=pendiente&desde=2026-11-01&hasta=2026-11-30&huesped=garcia
```

Los filtros son opcionales y combinables. Respuesta `200`: `{"data": [ {reserva}, ... ]}`, ordenada de la más reciente a la más antigua por fecha de creación. **El listado devuelve como máximo 50 reservas**; la API no expone todavía paginación (ver "Escalabilidad").

Reglas de los filtros:

- `estado`: `pendiente`, `confirmada` o `cancelada`.
- `desde` y `hasta`: formato `AAAA-MM-DD`; se aplican sobre la **fecha de entrada**, ambas inclusive. `desde` no puede ser posterior a `hasta`.
- `huesped`: búsqueda parcial en el nombre, máximo 100 caracteres.
- Un filtro repetido como array (`?estado[]=x`) o con un valor no válido da `400`.

```
GET /api/reservas?estado=foo
400 {"error": "Datos no válidos.",
     "errores": {"estado": "Estado no válido. Valores permitidos: pendiente, confirmada, cancelada."}}
```

### Detalle

```
GET /api/reservas/3
```

Respuesta `200`: la reserva con un campo `eventos` que contiene su historial. `404` si no existe.

### Crear una reserva

```
POST /api/reservas
Content-Type: application/json

{
  "nombre_huesped": "Ana García",
  "email_huesped": "ana@example.com",
  "nombre_alojamiento": "Hotel Mirador",
  "fecha_entrada": "2026-11-10",
  "fecha_salida": "2026-11-14",
  "importe": 420.50,
  "notas": "Llegada tarde"
}
```

Respuesta `201 Created`, con cabecera `Location: /api/reservas/{id}` y la reserva creada (con su historial) en `data`.

Reglas de validación:

| Campo                                  | Regla                                                         |
| -------------------------------------- | ------------------------------------------------------------- |
| `nombre_huesped`, `nombre_alojamiento` | Obligatorio, texto, máx. 150 caracteres                       |
| `email_huesped`                        | Obligatorio, formato de email válido, máx. 255                |
| `fecha_entrada`, `fecha_salida`        | Obligatorias, `AAAA-MM-DD` y fecha real; salida > entrada     |
| `importe`                              | Obligatorio, número no negativo, hasta 2 decimales, con punto |
| `notas`                                | Opcional, texto, máx. 1000 caracteres                         |

Solo se leen estos campos: cualquier otro del cuerpo se ignora, así que el cliente no puede fijar `id`, `estado` ni `fecha_creacion`. El estado inicial lo asigna la base de datos (`pendiente`).

### Cambiar el estado

```
PATCH /api/reservas/3/estado
Content-Type: application/json

{"estado": "cancelada"}
```

Respuesta `200` con la reserva actualizada y su historial. `400` si `estado` no es el texto `confirmada` o `cancelada`; `404` si la reserva no existe; `409` si la transición no está permitida (ver "Reglas de negocio").

## Reglas de negocio

- Cada creación o cambio de estado inserta una fila en `reserva_evento` (tipo `creada`, `confirmada` o `cancelada`), **en la misma transacción** que el cambio: o se guardan las dos o ninguna.
- Al cambiar de estado se lee la reserva con `SELECT ... FOR UPDATE`, para que dos peticiones simultáneas sobre la misma reserva no registren el mismo cambio dos veces.
- Transiciones permitidas:

  | Estado actual | A `confirmada`     | A `cancelada`      |
  | ------------- | ------------------ | ------------------ |
  | `pendiente`   | permitido          | permitido          |
  | `confirmada`  | 409 (ya lo está)   | permitido          |
  | `cancelada`   | 409 (estado final) | 409 (estado final) |

- `cancelada` es un estado final porque reactivar una reserva plantea problemas de disponibilidad que esta app no modela. Repetir una acción da conflicto en lugar de éxito silencioso, para no llenar el historial de eventos duplicados.
- **Rango de fechas del filtro:** devuelve las reservas cuya **fecha de entrada** está entre `desde` y `hasta` (ambas inclusive).
- Se permiten reservas con fecha de entrada en el pasado: el enunciado solo pide fechas coherentes.

## Seguridad

**Datos de entrada**

- **Validación en servidor y de tipos, no solo de valores**: el cuerpo JSON y la query pueden traer arrays, booleanos u objetos donde se espera un texto, y cada campo comprueba su tipo antes de usarlo.
- **Validar no es escapar**: el validador no "limpia" texto. Cada dato se protege donde se usa: sentencias preparadas en SQL y, en las vistas, el autoescapado de Twig, que está activado mediante `autoescape`.
- **El `id` de la ruta** se valida como entero positivo; cualquier otro valor da 404.
- **Comprobación de `Content-Type`**: los endpoints que leen cuerpo exigen `application/json` y responden `415` en caso contrario.
- **Límite de tamaño del cuerpo (1 MB)**: se leen como máximo `límite + 1` bytes de la entrada, así que una petición enorme nunca se carga entera en memoria. Si se supera, `413`.
- **JSON estricto**: profundidad máxima de 16 niveles, y el cuerpo debe ser un objeto (no una lista ni un escalar). Un JSON mal formado da `400`.

**Base de datos**

- **Sentencias preparadas reales** (`ATTR_EMULATE_PREPARES => false`). Los valores del usuario nunca se concatenan en el SQL: solo se concatenan fragmentos fijos escritos en el código.
- **Escape de comodines en `LIKE`**: buscar `%` o `_` se trata como texto literal.
- **Mínimo privilegio**: el usuario de la aplicación solo tiene `SELECT`, `INSERT` y `UPDATE`. No tiene `DELETE` (cancelar es un cambio de estado) ni permisos de estructura.
- **Credenciales fuera del repositorio**: `.env` está en `.gitignore`, y `.env.example` solo contiene marcadores.

**Errores y respuestas**

- **Los errores 500 no filtran detalles** (ni en la API ni en las páginas HTML): el cliente solo recibe un mensaje genérico y una referencia aleatoria. El detalle (excepción, fichero, línea y traza) va a un log del servidor, enlazado por esa misma referencia. Esto incluye errores de la base de datos, así que nunca se expone SQL ni nombres de tablas. `display_errors` está desactivado.
- **Los avisos y notices de PHP se convierten en excepciones** (salvo los de tipo `deprecated`, que se ignoran) y acaban en el mismo manejador, de modo que ninguno llega al cliente.
- **Log más difícil de falsificar**: se eliminan los saltos de línea del mensaje antes de registrarlo, para dificultar que un valor controlado por el usuario simule entradas del log.
- **`X-Content-Type-Options: nosniff`** en todas las respuestas (JSON y HTML), para que el navegador no reinterprete el contenido.
- **`405` con cabecera `Allow`** cuando la ruta existe pero el método no, en lugar de un 404 engañoso.

**Interfaz**

- **Sin `innerHTML`**: el JavaScript construye el DOM con `createElement` y `textContent`, así que un dato del usuario nunca se interpreta como HTML. Es una segunda barrera además del autoescapado de Twig.
- **Sin código ni estilos en línea**: ninguna plantilla usa `<script>` en línea, `style=` ni manejadores como `onclick=`. Todo el JS está en `public/js/` y encaja con la `Content-Security-Policy`.
- **La validación en cliente es solo una ayuda**: el servidor repite todas las comprobaciones y sus errores se muestran por campo.

**Fuera de alcance (a propósito):** no hay autenticación, limitación de peticiones (rate limiting) ni CORS, porque el enunciado no los pide y la interfaz se sirve desde el mismo origen que la API. En producción serían lo primero a añadir (ver "Con más tiempo"). Las cabeceras específicas de las páginas HTML (como `Content-Security-Policy`) se describen en "Vistas Twig".

## Vistas Twig

Las páginas se renderizan en servidor con Twig. Todas heredan de una plantilla base:

- `templates/base.html.twig`: estructura HTML común, cabecera y bloques `title`, `content` y `scripts`.
- `templates/reservas/listado.html.twig`: tabla de reservas con sus filtros.
- `templates/reservas/detalle.html.twig`: datos de la reserva e historial de eventos.
- `templates/reservas/nueva.html.twig`: formulario de creación.
- `templates/error.html.twig`: página de error para las rutas que no son de la API.

Todas usan `{% extends %}` y `{% block %}`, así que el `<html>` y el `<head>` no se repiten.

Las fechas y los importes se formatean en la propia plantilla (`date`, `number_format`).

**Seguridad en las vistas:** el autoescapado de Twig está activado (`autoescape => 'html'`) y ninguna plantilla usa `|raw`, así que cualquier dato del usuario se escapa al pintarse. Además, `strict_variables` hace fallar el renderizado si una plantilla usa una variable que no existe. Las páginas HTML se sirven con `Content-Security-Policy` (`default-src 'self'`, sin scripts ni estilos en línea, y `frame-ancestors 'none'` para que no se puedan incrustar en un iframe), `Referrer-Policy` y `X-Content-Type-Options`.

## Interfaz JavaScript

JavaScript nativo, sin librerías, en módulos ES pequeños dentro de `public/js/`. Cada plantilla carga el suyo con `<script type="module">` en el bloque `scripts`.

| Módulo         | Responsabilidad                                                                                    |
| -------------- | -------------------------------------------------------------------------------------------------- |
| `api.js`       | `apiFetch()`: único punto que llama a `fetch`. Convierte fallos de red, 4xx y 5xx en un `ApiError` |
| `avisos.js`    | Mensajes de éxito y error en la página; un aviso de éxito puede sobrevivir a una redirección       |
| `confirmar.js` | Diálogo de confirmación con `<dialog>` (usa `confirm()` si el navegador no lo soporta)             |
| `cancelar.js`  | Pide confirmación y envía `PATCH /api/reservas/{id}/estado`; lo comparten el listado y el detalle  |
| `listado.js`   | Filtra llamando a la API y repinta la tabla sin recargar; cancelar desde la tabla                  |
| `detalle.js`   | Cancelar desde el detalle y refrescar el estado y el historial                                     |
| `nueva.js`     | Validación en cliente y errores del servidor por campo; tras crear, redirige al detalle            |

- **Filtros:** se aplican al enviar el formulario y al cambiar el estado o las fechas; la búsqueda por nombre espera 300 ms desde la última tecla. Una petición nueva cancela la anterior (`AbortController`) y la URL se actualiza con `history.replaceState`, así que un filtro se puede recargar o compartir.
- **Carga:** la tabla se marca con `aria-busy` y el botón pasa a "Cargando…". Al crear, el botón pasa a "Guardando…" y se bloquea para evitar envíos dobles.
- **Errores:** sin conexión (mensaje claro), `400` (mensaje por campo en el formulario), `409` o `404` al cancelar (la reserva ya había cambiado, así que se recarga la tabla) y `500` (mensaje genérico con la referencia del log).
- **Sin JavaScript:** el listado y el detalle siguen funcionando, porque el servidor también filtra por query string. Crear y cancelar sí necesitan JavaScript (el formulario avisa con un `<noscript>`).

## Tests

PHPUnit (`composer test` o `vendor/bin/phpunit`). Pocos tests y con sentido, sobre la lógica que más importa:

- `tests/Validation/ReservaValidatorTest.php`: campos obligatorios, tipos inesperados, email, fechas inexistentes o incoherentes, importes no válidos, filtros y estado destino. **No necesita base de datos.**
- `tests/Service/ReservaServiceTest.php`: crear una reserva y su evento, confirmar y cancelar con su evento, las transiciones prohibidas (409) y la reserva inexistente (404). **Usa una base de datos aparte.**

Para ejecutar los tests del servicio:

1. Crea una base de datos vacía cuyo nombre acabe en `_test` (por ejemplo `reservas_test`) y un usuario con permisos sobre ella: los tests crean y borran las tablas.
2. Rellena `DB_TEST_NAME`, `DB_TEST_USER` y `DB_TEST_PASS` en `.env`.
3. Ejecuta `composer test`.

Si `DB_TEST_NAME` no está definido, esos tests se omiten. Si no acaba en `_test`, fallan a propósito para no tocar por error la base real.

## Decisiones de diseño

- **Sin librería para el `.env`**: son unas pocas líneas `CLAVE=valor`, y una dependencia menos que mantener.
- **Los repositorios devuelven arrays**, no objetos de dominio: a esta escala una clase `Reserva` añadiría código sin aportar claridad.
- **El servicio recibe el `PDO`** para controlar la transacción. Es un compromiso consciente (ver "Con más tiempo").
- **La conexión es perezosa** y se recibe por constructor, lo que permite usar otra base de datos en los tests.
- **Un único `ErrorHandler`** decide el código HTTP de cada error; los controladores no tienen `try/catch`.
- **Mejora progresiva en el listado**: el servidor renderiza la tabla ya filtrada por query string y el JavaScript solo la repinta, así que sin JS sigue funcionando.
- **JavaScript sin librerías y en módulos pequeños**: un único cliente `fetch` unifica los errores de red y de la API, y la lógica compartida (avisos, confirmación, cancelar) no se duplica entre páginas.
- **El router no usa librerías**: compila cada patrón a una expresión regular con las partes fijas escapadas, lo justo para cuatro rutas.

## Con más tiempo

- Un `TransactionManager` en lugar de pasar el `PDO` al servicio.
- Objetos de dominio en lugar de arrays.
- Modelar la disponibilidad de los alojamientos (hoy se pueden crear reservas solapadas).
- Migraciones versionadas en lugar de un único `.sql`.
- Autenticación y limitación de peticiones (ver "Seguridad").
- Exponer la paginación en la API y en la interfaz.
- Tests de la capa HTTP y del JavaScript (hoy solo se prueban la validación y el servicio).
- Despliegue automatizado con integración continua que ejecute los tests (hoy es manual: zip y `scp` por SSH). Con un repositorio accesible desde el servidor bastaría un `git pull`.
- Activar la caché de plantillas de Twig en producción: hoy `TemplateRenderer` usa `cache => false`, así que se recompilan en cada petición. Bastaría una carpeta `var/cache/` escribible (como ya lo es `var/log/`) y pasar su ruta a Twig.

## Escalabilidad

- **Carga:** 1000 reservas/hora son menos de una por segundo; una instancia de MySQL con los índices actuales la absorbe sin problema. Los cuellos de botella estarían en las lecturas, no en las escrituras.
- **Listado:** hoy devuelve como máximo 50 resultados ordenados por fecha de creación. El repositorio ya admite `LIMIT`/`OFFSET`, pero la API no lo expone. Con muchos datos se pasaría a paginación por cursor, porque `OFFSET` recorre y descarta filas, y habría que comprobar que el orden por fecha de creación tiene un índice que lo cubra.
- **Búsqueda por huésped:** `LIKE '%texto%'` no puede usar el índice del nombre y recorre la tabla. Con muchos datos se cambiaría por un índice `FULLTEXT`.
- **Concurrencia:** el bloqueo `FOR UPDATE` evita cambios de estado duplicados sobre la misma reserva. Lo que no evita es el solapamiento de reservas en un mismo alojamiento, que requeriría modelar la disponibilidad.
- **Operación:** rotación del log, caché de las lecturas del listado, límite de peticiones por cliente y una clave de idempotencia en `POST` para que un reintento del cliente no cree reservas duplicadas.
