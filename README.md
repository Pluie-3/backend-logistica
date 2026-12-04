# LogiTrans Express - Backend

Arquitectura de 5 microservicios independientes en **PHP 8+**, **Slim 4** y **Eloquent ORM**, conectados a MySQL.

## Microservicios y Puertos
- `ms-auth` (`8001`): Login, validación de token y logout.
- `ms-conductores` (`8002`): CRUD y estados de conductores.
- `ms-vehiculos` (`8003`): CRUD y estados de vehículos.
- `ms-rutas` (`8004`): CRUD de rutas y programación de viajes.
- `ms-viajes` (`8005`): Estados de viaje y registro de seguimiento/novedades.

## Instalación y Ejecución
1. Importa las bases de datos MySQL de cada servicio.
2. En cada carpeta (`ms-auth`, `ms-conductores`, `ms-vehiculos`, `ms-rutas`, `ms-viajes`), ejecuta:
   `composer install`
3. Levanta cada servicio en una terminal distinta:
   - `php -S 127.0.0.1:8001 -t public` (en `ms-auth`)
   - `php -S 127.0.0.1:8002 -t public` (en `ms-conductores`)
   - `php -S 127.0.0.1:8003 -t public` (en `ms-vehiculos`)
   - `php -S 127.0.0.1:8004 -t public` (en `ms-rutas`)
   - `php -S 127.0.0.1:8005 -t public` (en `ms-viajes`)

## Endpoints Principales
- **Auth (`8001`):** `POST /login`, `GET /verify`, `POST /logout`
- **Conductores (`8002`):** `GET /conductores`, `POST /conductores`, `PUT /conductores/{id}`
- **Vehículos (`8003`):** `GET /vehiculos`, `POST /vehiculos`, `PUT /vehiculos/{id}`
- **Rutas (`8004`):** `GET /rutas`, `POST /rutas`, `POST /viajes/programar`
- **Viajes (`8005`):** `GET /viajes`, `PATCH /viajes/{id}/estado`, `POST /viajes/{id}/seguimiento`

## Reglas del Repositorio
- No se incluyen carpetas `vendor/` ni archivos `composer.lock`.
- Formato de commits: `Usuario: [descripción del cambio]`