# SIHOS - Prueba técnica (Backend PHP)

API REST para gestión de pacientes (CRUD) con:
- PDO (MySQL)
- Autenticación JWT (Bearer)
- Validación de entradas
- Estructura por capas (controllers → services → repositories)

## Requisitos
- PHP 8.1+
- MySQL 8+
- (Opcional) Composer para autoload y PHPUnit

## Configuración
1) Copia el archivo `.env.example` a `.env` y ajusta credenciales:

```bash
cp .env.example .env
```

2) Crea el esquema y datos iniciales:
- Ejecuta `scripts/001_schema.sql`
- Ejecuta `scripts/002_seed.sql`

## Ejecutar en local

```bash
php -S 127.0.0.1:8080 -t public
```

Health:
- `GET /health`

Frontend:
- `GET /` (home)
- `GET /ui/index.html` (misma UI)

## 3.4 (Extra)
Incluye:
- Paginación (`page`, `pageSize`) con selector de tamaño de página en UI
- Búsqueda por nombre o correo (`q`)
- Validación del lado del cliente (requeridos + formato email + formato documento)

Auth:
- `POST /auth/login` (email + password) → retorna JWT

Credenciales seed:
- email: `admin@sijos.local`
- password: `1234567890`

Pacientes (requiere `Authorization: Bearer <token>`):
- `GET /patients`
- `GET /patients/{id}`
- `POST /patients`
- `PUT /patients/{id}`
- `DELETE /patients/{id}`

Catálogos (requiere auth):
- `GET /catalog/departamentos`
- `GET /catalog/departamentos/{id}/municipios`
- `GET /catalog/tipos-documento`
- `GET /catalog/generos`

## Tests (PHPUnit)
Si usas Composer:

```bash
composer install
./vendor/bin/phpunit
```

