# Sistema de Gestión y Georreferenciación de Encuestas — Santiago de Cali

[![CI - Integración Continua](https://github.com/Devkuroi/proyecto_finalDS2/actions/workflows/ci.yml/badge.svg)](https://github.com/Devkuroi/proyecto_finalDS2/actions/workflows/ci.yml)
[![PHP Version](https://img.shields.io/badge/PHP-8.2%20%7C%208.3-blue)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-11%20%2F%2012-red)](https://laravel.com/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-orange)](https://www.mysql.com/)
[![Leaflet](https://img.shields.io/badge/Leaflet-1.9.4-brightgreen)](https://leafletjs.com/)
[![Tests](https://img.shields.io/badge/Tests-17%20passed%20%28102%20assertions%29-success)](https://phpunit.de/)

Sistema web institucional tipo RIA (*Rich Internet Application*) para la gestión, radicación georreferenciada y control de bitácora diaria de solicitudes de encuestas domiciliarias en el Distrito de Santiago de Cali, cubriendo sus **22 Comunas urbanas** y sus **15 Corregimientos rurales**.

---

## 📌 Alcance de la Entrega 1
* **Requerimiento 1:** Autenticación institucional con control de acceso para 5 perfiles (`ADMINISTRADOR`, `VENTANILLA`, `ENCUESTADOR`, `CALIDAD`, `ENRUTADOR`).
* **Requerimiento 2:** Catálogo territorial normalizado de Cali (22 comunas, 15 corregimientos y sus barrios/veredas asociados).
* **Requerimiento 3:** Radicación de solicitudes en ventanilla con georreferenciación interactiva (Leaflet.js + OpenStreetMap), validación de nomenclatura y cálculo automático de fecha límite (+15 días calendario).
* **Requerimiento 4:** Bitácora diaria consolidada para el perfil `ENRUTADOR`, con filtros territoriales, métricas y mapa consolidado.
* **Requerimiento 5 (Precarga):** 8 Puntos de Atención oficiales (Sede Principal Comuna 17 + 7 CALIs en comunas 1, 6, 7, 13, 14, 20 y 21).

> **Nota de alcance:** Los requerimientos 6 (rutas de 20 encuestas), 7 (entrega física de rutas), 8 (reportes PDF) y 9 (dashboard analítico) pertenecen al **Sprint 2**.

---

## 🚀 Guía de Instalación para Miembros del Equipo

Si clonas este repositorio, dispones de dos alternativas para ponerlo en funcionamiento:

### Opción 1: Con Docker (Recomendada — Cero configuración manual)

Requisitos: Tener instalado [Docker Desktop](https://www.docker.com/products/docker-desktop/) en ejecución.

1. **Clonar el repositorio:**
   ```bash
   git clone <URL_DEL_REPOSITORIO>
   cd proyecto_finalDS2
   ```

2. **Construir y levantar los contenedores:**
   ```bash
   docker compose up --build
   ```

3. **Abrir en el navegador:**
   [http://localhost:8000](http://localhost:8000)

> **¿Qué hace automáticamente Docker?**
> * Levanta el contenedor `db` con **MySQL 8.0** en el puerto `3306` e importa automáticamente los scripts [`database/sql/schema.sql`](database/sql/schema.sql) y [`database/sql/data.sql`](database/sql/data.sql).
> * Levanta el contenedor `app` con **PHP 8.2 + Apache**, instala dependencias vía Composer, genera `APP_KEY`, ejecuta migraciones y optimiza cachés.

Para detener los contenedores: `docker compose down`.

---

### Opción 2: Instalación Local Manual (Sin Docker)

Requisitos: Tener instalado [PHP 8.2+](https://php.net/), [Composer](https://getcomposer.org/) y [MySQL 8.0](https://dev.mysql.com/downloads/) (o XAMPP / Laragon).

1. **Clonar el repositorio:**
   ```bash
   git clone <URL_DEL_REPOSITORIO>
   cd proyecto_finalDS2
   ```

2. **Instalar dependencias de PHP:**
   ```bash
   composer install
   ```

3. **Configurar el archivo de entorno:**
   * En Windows (PowerShell):
     ```powershell
     Copy-Item .env.example .env
     ```
   * En Linux / macOS / Git Bash:
     ```bash
     cp .env.example .env
     ```

4. **Generar la clave de la aplicación:**
   ```bash
   php artisan key:generate
   ```

5. **Configurar la Base de Datos:**
   * Asegúrate de que tu servicio MySQL esté corriendo.
   * Crea una base de datos llamada `gestion_encuestas_cali` (en phpMyAdmin o en consola: `CREATE DATABASE gestion_encuestas_cali;`).
   * Verifica en tu archivo `.env` que las credenciales coincidan:
     ```env
     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=gestion_encuestas_cali
     DB_USERNAME=root
     DB_PASSWORD=tu_password
     SESSION_DRIVER=database
     ```

6. **Ejecutar migraciones y precarga de datos oficiales:**
   ```bash
   php artisan migrate:fresh --seed
   ```
   *(Esto creará las 14 tablas relacionales y precargará los 5 roles, usuarios de prueba, 8 sedes oficiales, 37 comunas/corregimientos y 99 barrios de Cali).*

7. **Iniciar el servidor de desarrollo:**
   ```bash
   php artisan serve --port=8000
   ```

8. **Acceder a la aplicación:**
   Abre [http://127.0.0.1:8000](http://127.0.0.1:8000) en tu navegador.

---

## 👥 Credenciales de Prueba (Modo Demostración)

La pantalla de login (`/login`) cuenta con un botón **"Ver perfiles de prueba (Modo Demostración)"** para ingresar con 1 solo clic. También puedes usar las credenciales manuales:

| Perfil / Rol | Correo Electrónico | Contraseña | Sede Asignada |
| :--- | :--- | :--- | :--- |
| **VENTANILLA** (Principal) | `ventanilla17@cali.gov.co` | `Password123!` | Sede Principal - Oficina Central (CALI 17) |
| **VENTANILLA** (Zonal) | `ventanilla1@cali.gov.co` | `Password123!` | Punto de Atención CALI 1 - Terrón Colorado |
| **ENRUTADOR** | `enrutador@cali.gov.co` | `Password123!` | Oficina Central de Enrutamiento |
| **ADMINISTRADOR** | `admin@cali.gov.co` | `Password123!` | Sede Principal |
| **ENCUESTADOR** | `encuestador1@cali.gov.co` | `Password123!` | Operación de Campo |
| **CALIDAD** | `calidad@cali.gov.co` | `Password123!` | Auditoría Central |

---

## 🧪 Ejecución de Pruebas Automatizadas

El proyecto cuenta con una suite completa de pruebas unitarias y de integración que verifican cada requerimiento de la Entrega 1:

```bash
php artisan test
```

**Resultado actual:**
```text
Tests:    17 passed (102 assertions)
Duration: 0.74s
```

---

## 🌿 Estructura Git Flow y Ramas

El repositorio utiliza el modelo estándar de desarrollo **Git Flow**:

* `main`: Código probado y estable en producción (etiquetado con `v1.0.0-entrega1`).
* `develop`: Rama de integración continua.
* `release/v1.0.0-entrega1`: Rama de preparación de versión.
* `feature/*`: Ramas específicas por requerimiento (`feature/req1-auth`, `feature/req2-catalogo`, `feature/req3-ventanilla`, `feature/req4-enrutador`, `feature/ui-gis`, `feature/db-schema`, `feature/devops`, `feature/qa`).

---

## 🛠️ Pipeline de Integración Continua (CI)

En `.github/workflows/ci.yml` se ejecuta automáticamente en cada `push` o `pull_request` a `main` y `develop`:
1. Matriz de pruebas en **PHP 8.2** y **PHP 8.3** con MySQL 8.0 efímero.
2. Validación de dependencias con `composer validate`.
3. Ejecución de las 17 pruebas con PHPUnit.
4. Construcción de prueba de la imagen Docker.
