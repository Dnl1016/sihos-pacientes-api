# SIHOS - Sistema de Gestión de Pacientes

API REST para gestión de pacientes desarrollada en PHP 8.1+ como prueba técnica.

## Características

- **CRUD completo** de pacientes (Crear, Leer, Actualizar, Eliminar)
- **Autenticación JWT** (JSON Web Token) con algoritmo HS256
- **Validación de datos** en backend y frontend
- **Arquitectura por capas** (Controllers → Services → Repositories)
- **Frontend responsive** con Bootstrap 5
- **Tests unitarios** con PHPUnit
- **Paginación y búsqueda** de registros
- **Protección contra SQL Injection** con prepared statements

---

## Requisitos

| Requisito | Versión |
|-----------|---------|
| PHP | 8.1+ |
| MySQL / MariaDB | 5.7+ / 10.4+ |
| Composer | (opcional, para tests) |

### Extensiones PHP requeridas
- `pdo`
- `pdo_mysql`
- `json`

---

## Instalación

### 1. Clonar el repositorio

```bash
git clone https://github.com/Dnl1016/sijos-pacientes-api.git
cd sijos-pacientes-api
```

### 2. Configurar variables de entorno

```bash
cp .env.example .env
```

Editar `.env` con tus credenciales:

```env
APP_ENV=local

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=sihos_prueba
DB_USER=root
DB_PASSWORD=

JWT_SECRET=tu-clave-secreta-muy-larga-y-segura
JWT_TTL_SECONDS=3600

ALLOW_CORS_ORIGIN=*
```

### 3. Crear la base de datos

```bash
# Crear base de datos
mysql -u root -e "CREATE DATABASE sihos_prueba CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Ejecutar esquema
mysql -u root sihos_prueba < scripts/001_schema.sql

# Insertar datos de prueba
mysql -u root sihos_prueba < scripts/002_seed.sql
```

### 4. Ejecutar el servidor

```bash
php -S 127.0.0.1:8080 -t public
```

Abrir en el navegador: http://127.0.0.1:8080

---

## Credenciales de Prueba

| Campo | Valor |
|-------|-------|
| Email | `admin@sihos.local` |
| Password | `1234567890` |

---

## Endpoints de la API

### Autenticación

| Método | Endpoint | Descripción | Auth |
|--------|----------|-------------|------|
| `POST` | `/auth/login` | Iniciar sesión | No |

**Request:**
```json
{
  "email": "admin@sihos.local",
  "password": "1234567890"
}
```

**Response:**
```json
{
  "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
  "user": {
    "id": 1,
    "email": "admin@sihos.local",
    "nombre": "Administrador",
    "role": "admin"
  }
}
```

### Pacientes

Todos los endpoints requieren header: `Authorization: Bearer <token>`

| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `GET` | `/patients` | Listar pacientes |
| `GET` | `/patients/{id}` | Obtener paciente |
| `POST` | `/patients` | Crear paciente |
| `PUT` | `/patients/{id}` | Actualizar paciente |
| `DELETE` | `/patients/{id}` | Eliminar paciente |

**Parámetros de consulta (GET /patients):**

| Parámetro | Tipo | Descripción |
|-----------|------|-------------|
| `page` | int | Número de página (default: 1) |
| `pageSize` | int | Registros por página (default: 10, max: 100) |
| `q` | string | Buscar por nombre o correo |

**Ejemplo:** `GET /patients?page=1&pageSize=10&q=juan`

**Body para crear/actualizar:**
```json
{
  "tipo_documento_id": 1,
  "numero_documento": "123456789",
  "nombre1": "Juan",
  "nombre2": null,
  "apellido1": "Pérez",
  "apellido2": "García",
  "genero_id": 1,
  "departamento_id": 1,
  "municipio_id": 1,
  "correo": "juan.perez@example.com",
  "foto_url": null
}
```

### Catálogos

| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `GET` | `/catalog/departamentos` | Lista de departamentos |
| `GET` | `/catalog/departamentos/{id}/municipios` | Municipios por departamento |
| `GET` | `/catalog/tipos-documento` | Tipos de documento |
| `GET` | `/catalog/generos` | Géneros |

### Utilidades

| Método | Endpoint | Descripción | Auth |
|--------|----------|-------------|------|
| `GET` | `/health` | Estado de la API | No |

---

## Estructura del Proyecto

```
sijos-pacientes-api/
├── public/                     # Archivos públicos (punto de entrada)
│   ├── index.php               # Front controller
│   ├── index.html              # Frontend principal
│   └── ui/                     # Assets del frontend
│       ├── app.js              # Lógica JavaScript
│       └── styles.css          # Estilos CSS
│
├── src/                        # Código fuente PHP
│   ├── Application/            # Capa de aplicación
│   │   ├── Auth/               # Servicios de autenticación
│   │   │   ├── AuthService.php
│   │   │   └── JwtService.php
│   │   ├── Patients/           # Servicios de pacientes
│   │   │   ├── PatientService.php
│   │   │   └── PatientValidator.php
│   │   ├── Ports/              # Interfaces (puertos)
│   │   │   ├── CatalogStore.php
│   │   │   ├── PatientStore.php
│   │   │   └── UserStore.php
│   │   └── Validation/
│   │       └── ValidationException.php
│   │
│   ├── Config/                 # Configuración
│   │   ├── AppConfig.php
│   │   └── Env.php
│   │
│   ├── Http/                   # Capa HTTP
│   │   ├── Controllers/        # Controladores
│   │   │   ├── CatalogController.php
│   │   │   ├── PatientController.php
│   │   │   └── UserController.php
│   │   ├── Response/
│   │   │   └── JsonResponse.php
│   │   ├── Kernel.php          # Núcleo de la aplicación
│   │   ├── Request.php
│   │   └── Router.php
│   │
│   └── Infrastructure/         # Capa de infraestructura
│       ├── DB/
│       │   └── PdoFactory.php
│       └── Repositories/       # Repositorios (acceso a datos)
│           ├── CatalogRepository.php
│           ├── PatientRepository.php
│           └── UserRepository.php
│
├── scripts/                    # Scripts SQL
│   ├── 001_schema.sql          # Estructura de tablas
│   └── 002_seed.sql            # Datos iniciales
│
├── tests/                      # Tests unitarios
│   ├── AuthServiceTest.php
│   ├── JwtServiceTest.php
│   ├── PatientControllerTest.php
│   ├── PatientServiceTest.php
│   ├── PatientValidatorTest.php
│   ├── UserControllerTest.php
│   └── bootstrap.php
│
├── .env.example                # Ejemplo de configuración
├── .gitignore
├── composer.json               # Dependencias PHP
├── phpunit.xml                 # Configuración PHPUnit
└── README.md                   # Este archivo
```

---

## Arquitectura

El proyecto sigue una **arquitectura por capas** inspirada en Clean Architecture:

```
┌─────────────────────────────────────────────────────────────┐
│                      HTTP (Controllers)                      │
│   Recibe peticiones, valida auth, retorna respuestas JSON   │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                   Application (Services)                     │
│   Lógica de negocio, validación, orquestación               │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                Infrastructure (Repositories)                 │
│   Acceso a base de datos con PDO, queries SQL               │
└─────────────────────────────────────────────────────────────┘
```

---

## Seguridad

| Aspecto | Implementación |
|---------|----------------|
| **SQL Injection** | Prepared statements con PDO |
| **Autenticación** | JWT con HS256 + verificación de firma |
| **Timing Attacks** | `hash_equals()` en verificación de passwords |
| **XSS** | Escape de HTML en frontend (`escapeHtml()`) |
| **CORS** | Configurable via `.env` |
| **Validación** | Server-side + client-side |

---

## Tests

### Instalar dependencias

```bash
composer install
```

### Ejecutar tests

```bash
# Todos los tests
./vendor/bin/phpunit

# Con colores y verbose
./vendor/bin/phpunit --colors --testdox
```

### Cobertura de tests

| Archivo | Tests |
|---------|-------|
| JwtServiceTest | Generación y verificación de tokens |
| AuthServiceTest | Login y validación de credenciales |
| UserControllerTest | Endpoint de login |
| PatientValidatorTest | Validación de datos |
| PatientServiceTest | Lógica de negocio CRUD |
| PatientControllerTest | Endpoints de pacientes |

---

## Tecnologías Utilizadas

### Backend
- **PHP 8.1+** - Lenguaje de programación
- **PDO** - Acceso a base de datos
- **MySQL/MariaDB** - Base de datos relacional
- **JWT** - Autenticación stateless
- **PHPUnit** - Testing

### Frontend
- **HTML5** - Estructura
- **CSS3** - Estilos
- **JavaScript ES6+** - Lógica
- **Bootstrap 5.3** - Framework CSS
- **Fetch API** - Peticiones HTTP

---

## Autor

**Daniel David**

- GitHub: [@Dnl1016](https://github.com/Dnl1016)

---

## Licencia

Este proyecto es parte de una prueba técnica y es de uso privado.
