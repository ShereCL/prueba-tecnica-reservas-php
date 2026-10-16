# Reservas de alojamiento: prueba técnica

API REST en PHP nativo para gestionar reservas de alojamiento, con vistas Twig e interfaz en JavaScript.

**Deploy:** pendiente

## Estado del proyecto

- [x] Esquema de base de datos y datos de ejemplo
- [x] Conexión a BD y configuración por entorno
- [x] Repositorios (reservas y eventos)
- [x] Validación de entrada en servidor
- [x] Servicio de reservas (transacciones y reglas de estado)
- [ ] Capa HTTP: Request, Response, Router, controlador, errores
- [ ] Vistas Twig (listado y detalle con timeline)
- [ ] Interfaz JavaScript (filtros, crear, cancelar)
- [ ] Tests
- [ ] Deploy

# Requisitos

- PHP 8.1 o superior con las extensiones `pdo_mysql` y `mbstring`
- MySQL 8 o MariaDB 10.2+ (hacen falta las restricciones `CHECK`)
- Composer
- Desarrollado con WampServer en Windows;

## Instalación en local

1. Clona el repositorio dentro de la carpeta que sirve Apache (en WAMP, `C:\wamp64\www`):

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

5. Arranque: pendiente de completar al implementar la capa HTTP (host virtual apuntando a `public/`).

## Arquitectura

Cada capa solo habla con la inmediatamente inferior:

| Clase                                    | Responsabilidad                                                 | Ubicación                      |
| ---------------------------------------- | --------------------------------------------------------------- | ------------------------------ |
| `Env`                                    | Lee el archivo `.env`                                           | `src/Config/`                  |
| `Database`                               | Crea la conexión PDO (perezosa)                                 | `src/Database/`                |
| `ReservaRepository`                      | Solo SQL de `reserva`                                           | `src/Repository/`              |
| `EventoRepository`                       | Solo SQL de `reserva_evento`                                    | `src/Repository/`              |
| `ReservaValidator`                       | Valida la forma de los datos de entrada                         | `src/Validation/`              |
| `ReservaService`                         | Reglas de negocio y transacciones                               | `src/Service/`                 |
| Excepciones                              | `ValidationException`, `NotFoundException`, `ConflictException` | `src/Exception/`               |
| _Router, Request, Response, controlador_ | _pendiente_                                                     | `src/Http/`, `src/Controller/` |

Solo `public/` está pensado para ser accesible desde el navegador. El código, la configuración y `vendor/` quedan fuera.

## Base de datos

- **MySQL**, por ser el motor que usan en su core según el enunciado y el predeterminado de mi entorno.
- **`importe` como `DECIMAL(10,2)`**, no `FLOAT`: los decimales de coma flotante no son exactos y con dinero acumulan errores.
- **`estado` como `ENUM`** y **`CHECK (fecha_salida > fecha_entrada)`**: la base de datos rechaza por sí sola datos incoherentes. Es una segunda barrera, además de la validación del servidor.
- **Clave foránea con `ON DELETE CASCADE`**: un evento no puede existir sin su reserva.
- **Índices** en `estado`, fechas y nombre del huésped, que son los tres filtros del listado.
- **`utf8mb4`** para soportar tildes, eñes y cualquier carácter Unicode.

## Seguridad

- **Sentencias preparadas reales** (`ATTR_EMULATE_PREPARES => false`). Los valores del usuario nunca se concatenan en el SQL: solo se concatenan fragmentos fijos escritos en el código.
- **Escape de comodines en `LIKE`**: buscar `%` o `_` se trata como texto literal.
- **Validación de tipos, no solo de valores**: el cuerpo JSON puede traer arrays, booleanos u objetos donde se espera un texto, y cada campo comprueba su tipo antes de usarlo.
- **Mínimo privilegio en la BD**: el usuario de la aplicación solo tiene `SELECT`, `INSERT` y `UPDATE`. No tiene `DELETE` (cancelar es un cambio de estado) ni permisos de estructura.
- **Credenciales fuera del repositorio**: `.env` está en `.gitignore`, y `.env.example` solo contiene marcadores.
- **Validar no es escapar**: el validador no "limpia" texto. Cada dato se protege donde se usa: sentencias preparadas en SQL y autoescapado de Twig en HTML.
- _Cabeceras de seguridad, comprobación de `Content-Type` y límites de tamaño: pendientes con la capa HTTP._

## Reglas de negocio

- Cada creación o cambio de estado inserta una fila en `reserva_evento`, **en la misma transacción** que el cambio: o se guardan las dos o ninguna.
- Al cambiar de estado se lee la reserva con `SELECT ... FOR UPDATE`, para que dos peticiones simultáneas no registren el mismo cambio dos veces.
- Transiciones permitidas:

  | Estado actual | A `confirmada`     | A `cancelada`      |
  | ------------- | ------------------ | ------------------ |
  | `pendiente`   | permitido          | permitido          |
  | `confirmada`  | 409 (ya lo está)   | permitido          |
  | `cancelada`   | 409 (estado final) | 409 (estado final) |

- `cancelada` es un estado final porque reactivar una reserva plantea problemas de disponibilidad que esta app no modela. Repetir una acción da conflicto en lugar de éxito silencioso, para no llenar el historial de eventos duplicados.
- **Rango de fechas del filtro:** devuelve las reservas cuya **fecha de entrada** está entre `desde` y `hasta` (ambas inclusive).
- Se permiten reservas con fecha de entrada en el pasado: el enunciado solo pide fechas coherentes.

## API (diseño previsto)

| Método y ruta                     | Acción                                                   | Respuestas         |
| --------------------------------- | -------------------------------------------------------- | ------------------ |
| `GET /api/reservas`               | Listar con filtros `estado`, `desde`, `hasta`, `huesped` | 200, 400           |
| `GET /api/reservas/{id}`          | Detalle con historial de eventos                         | 200, 404           |
| `POST /api/reservas`              | Crear una reserva                                        | 201, 400           |
| `PATCH /api/reservas/{id}/estado` | Cuerpo `{"estado": "confirmada"}`                        | 200, 400, 404, 409 |

_Se completará con ejemplos de petición y respuesta cuando esté implementada._

## Decisiones de diseño

- **Sin librería para el `.env`**: son unas pocas líneas `CLAVE=valor`, y una dependencia menos que mantener.
- **Los repositorios devuelven arrays**, no objetos de dominio: a esta escala una clase `Reserva` añadiría código sin aportar claridad.
- **El servicio recibe el `PDO`** para controlar la transacción. Es un compromiso consciente (ver "Con más tiempo").
- **La conexión es perezosa** y se recibe por constructor, lo que permite usar otra base de datos en los tests.

## Con más tiempo

_Borrador, a completar al final:_

- Un `TransactionManager` en lugar de pasar el `PDO` al servicio.
- Objetos de dominio en lugar de arrays.
- Modelar la disponibilidad de los alojamientos (hoy se pueden crear reservas solapadas).
- Migraciones versionadas en lugar de un único `.sql`.

## Escalabilidad

_Borrador, a completar al final:_

- El listado ya está paginado con `LIMIT`/`OFFSET`.
- `LIKE '%texto%'` no puede usar el índice del nombre y recorre la tabla. Con muchos datos se cambiaría por un índice `FULLTEXT`.
- El bloqueo `FOR UPDATE` evita cambios de estado duplicados con concurrencia.
