================================================================================
SISTEMA DE GESTION Y GEORREFERENCIACION DE ENCUESTAS - SANTIAGO DE CALI
ENTREGA 2 (SISTEMA COMPLETO: REQUERIMIENTOS 1 AL 9)
================================================================================

1. DESCRIPCION DEL PROYECTO
--------------------------------------------------------------------------------
Sistema web institucional tipo RIA (Rich Internet Application) desarrollado
para la gestion integral, radicacion georreferenciada, planeacion de rutas,
entrega operativa, analitica gerencial y reporteria PDF de encuestas
domiciliarias en el Distrito Especial de Santiago de Cali, cubriendo sus
22 Comunas urbanas, sus 15 Corregimientos rurales y sus 8 Sedes oficiales.

Alcance Completo del Sistema (Entregas 1 y 2 - Requerimientos 1 al 9):

[Entrega 1 - Nucleo de Radicacion, Territorio y Bitacora]
- Requerimiento 1: Autenticacion institucional segura de los 5 perfiles del
  sistema (ADMINISTRADOR, VENTANILLA, ENRUTADOR, ENCUESTADOR y CALIDAD) con
  modo demostracion 1-clic.
- Requerimiento 2: Catalogo territorial normalizado de Santiago de Cali
  (22 Comunas urbanas, 15 Corregimientos rurales y sus barrios/veredas) con
  validacion estricta de coherencia territorial.
- Requerimiento 3: Radicacion y georreferenciacion interactiva en Ventanilla
  con Leaflet.js, validacion geografica exclusiva dentro de Cali, nomenclatura
  urbana/rural y calculo automatico de fecha limite (+15 dias calendario).
- Requerimiento 4: Bitacora diaria consolidada del Enrutador con metricas por
  sede, zona (urbana/rural), mapa interactivo y alertas de vencimiento.

[Entrega 2 - Operacion Completa, Analitica y Reporteria PDF]
- Requerimiento 5: Visualizacion permanente de las 8 Sedes Estáticas oficiales
  de atencion (Comunas 1, 6, 7, 13, 14, 17 Sede Principal, 20 y 21) en todos
  los mapas del sistema mediante GET /api/puntos-atencion y el componente
  compartido mapa-sedes-helper.blade.php.
- Requerimiento 6: Planeacion y generacion de Hojas de Ruta por el Enrutador
  con restriccion estricta de exactamente 20 encuestas por ruta
  (POST /api/enrutador/hojas-ruta), asignacion de encuestador disponible,
  punto de atencion de entrega, fecha programada y pre-confirmacion de llamadas.
- Requerimiento 7: Confirmacion de entrega formal de Hojas de Ruta en Ventanilla
  con generacion de comprobante institucional (PUT /api/ventanilla/hojas-ruta/{id}/entregar)
  y Panel Operativo del Encuestador (GET /api/encuestador/mis-rutas y
  PATCH /api/encuestador/detalle/{detalleId}/confirmar-llamada) para visualizar
  sus 20 visitas en mapa, confirmar llamadas telefonicas y actualizar estados.
- Requerimiento 8: Generacion de Informes Institucionales en PDF reales con
  DomPDF (GET /api/admin/reportes/pdf), soportando reportes consolidados, de
  cumplimiento de 15 dias, hojas de ruta y rendimiento por sedes, filtrables
  por rango de fechas, sede y zona.
- Requerimiento 9: Dashboard Analitico Gerencial en tiempo real con Chart.js y
  mapa GIS para Administrador y Calidad (GET /api/dashboard/metricas), con
  distribucion por estados, cumplimiento de politica de 15 dias, volumen por
  sedes/comunas, cargas de encuestadores y tendencia diaria.


2. STACK TECNOLOGICO
--------------------------------------------------------------------------------
- Backend: PHP 8.3+ con Laravel 13 (Arquitectura MVC limpia con PDO seguro)
- Base de Datos: MySQL 8.0 (con soporte SQLite :memory: en testing automatizado)
- Frontend: Blade + Tailwind CSS + Alpine.js + Chart.js (Fetch API tipo RIA)
- GIS y Mapas: Leaflet.js 1.9.4 + OpenStreetMap (Centrado oficial: lat 3.4516, lng -76.5320)
- Reporteria PDF: barryvdh/laravel-dompdf + extension PHP GD (libfreetype + libjpeg)
- DevOps IC/EC/DC: Docker (PHP 8.3 Apache + GD + 256M RAM), Docker Compose,
  GitHub Actions (.github/workflows/ci-cd.yml y ci.yml) y Jenkins (Jenkinsfile)


3. GUIA DE EJECUCION RAPIDA CON DOCKER (RECOMENDADA)
--------------------------------------------------------------------------------
Requisitos: Docker Desktop y Docker Compose instalados y en ejecucion.

Paso 1: Abrir una terminal en la raiz del proyecto:
        cd C:\Users\...\proyecto_finalDS2

Paso 2: Construir y levantar los contenedores (imagen encuestas-cali:2.0-entrega2):
        docker compose up --build

Paso 3: Abrir su navegador web en:
        http://localhost:8000

El entorno levantara:
- Contenedor 'db' (encuestas_cali_db - MySQL 8.0 en puerto 3306) con precarga
  automatica de database/sql/schema.sql y database/sql/data.sql.
- Contenedor 'app' (encuestas_cali_app - PHP 8.3 + Apache + GD en puerto 8000)
  con APP_NAME="EncuestasCali", memory_limit=256M para DomPDF y ejecucion
  automatica de migraciones y seeders al iniciar.


4. GUIA DE EJECUCION MANUAL LOCAL (SIN DOCKER)
--------------------------------------------------------------------------------
Requisitos: PHP 8.3 o superior, Composer y extensiones pdo, pdo_mysql,
pdo_sqlite, mbstring, xml, zip, bcmath y gd (requerida por DomPDF).

Paso 1: Instalar dependencias de Composer:
        composer install

Paso 2: Generar clave institucional:
        php artisan key:generate

Paso 3: Ejecutar migraciones y precarga completa de seeders:
        php artisan migrate:fresh --seed

Paso 4: Iniciar el servidor web de desarrollo:
        php artisan serve --port=8000

Paso 5: Acceder en el navegador a:
        http://127.0.0.1:8000


5. TABLA DE USUARIOS DE PRUEBA Y CREDENCIALES (MODO DEMO 1-CLIC)
--------------------------------------------------------------------------------
En la pantalla de Login (http://localhost:8000/login) puede iniciar sesion con
el formulario estandar o activar "Ver perfiles de prueba (Modo Demostracion)"
para ingresar con 1 clic. Tambien puede autenticar cualquiera de los 4
encuestadores de campo ingresando su correo en el formulario normal:

+---------------+---------------------------+---------------+--------------------------+
| ROL           | CORREO ELECTRONICO        | CONTRASENA    | SEDE ASIGNADA            |
+---------------+---------------------------+---------------+--------------------------+
| VENTANILLA    | ventanilla17@cali.gov.co  | Password123!  | Sede Principal (CALI 17) |
| VENTANILLA    | ventanilla1@cali.gov.co   | Password123!  | Punto Atencion (CALI 1)  |
| ENRUTADOR     | enrutador@cali.gov.co     | Password123!  | Sede Principal / Central |
| ADMINISTRADOR | admin@cali.gov.co         | Password123!  | Sede Principal / Central |
| CALIDAD       | calidad@cali.gov.co       | Password123!  | Auditoria Central        |
| ENCUESTADOR 1 | encuestador1@cali.gov.co  | Password123!  | Sede Principal (CALI 17) |
| ENCUESTADOR 2 | encuestador2@cali.gov.co  | Password123!  | Punto Atencion (CALI 1)  |
| ENCUESTADOR 3 | encuestador3@cali.gov.co  | Password123!  | Punto Atencion (CALI 13) |
| ENCUESTADOR 4 | encuestador4@cali.gov.co  | Password123!  | Punto Atencion (CALI 6)  |
+---------------+---------------------------+---------------+--------------------------+

Contrasena universal para todos los usuarios: Password123!


6. FLUJO DE PRUEBA PASO A PASO (REQUERIMIENTOS 5 AL 9)
--------------------------------------------------------------------------------
Siga esta secuencia operativa para validar de extremo a extremo todas las
funcionalidades implementadas en la Entrega 2:

PASO 1: Verificacion de 8 Sedes Estaticas en todos los mapas (Req 5)
  1.1 Inicie sesion como Ventanilla (ventanilla17@cali.gov.co), Enrutador
      (enrutador@cali.gov.co), Administrador (admin@cali.gov.co) o Encuestador
      (encuestador1@cali.gov.co).
  1.2 Verifique que en cada mapa Leaflet del sistema aparezcan los 8 marcadores
      institucionales fijos correspondientes a las Comunas 1 (Terron Colorado),
      6 (Los Guaduales), 7 (Alfonso Lopez), 13 (El Poblado), 14 (Marroquin),
      17 (Sede Principal - Pasoancho), 20 (Siloe) y 21 (Desepaz).
  1.3 Haga clic sobre cualquiera de los marcadores de sede y confirme el popup
      informativo con codigo de sede, direccion, telefono y cobertura.
  1.4 Opcionalmente consulte GET http://localhost:8000/api/puntos-atencion
      y verifique que responde HTTP 200 con las 8 sedes activas.

PASO 2: Enrutador armando Hoja de Ruta de exactamente 20 encuestas (Req 6)
  2.1 Inicie sesion como ENRUTADOR (enrutador@cali.gov.co).
  2.2 En el modulo de Bitacora y Planeacion (/enrutador/bitacora), abra la
      pestana/seccion de generacion de Hojas de Ruta.
  2.3 Verifique la regla de integridad: el sistema impide generar una hoja de
      ruta si se seleccionan menos o mas de 20 solicitudes (error HTTP 422).
  2.4 Seleccione exactamente 20 solicitudes disponibles en estado RADICADA,
      elija un encuestador (ej. encuestador1@cali.gov.co - Pedro Antonio Ramos),
      seleccione el Punto de Atencion de entrega (ej. Sede Principal CALI 17),
      defina la fecha de entrega programada, marque opcionalmente llamadas
      pre-confirmadas y presione "Generar Hoja de Ruta".
  2.5 Confirme que la hoja de ruta queda creada con codigo HR-YYYYMMDD-XXXX en
      estado LISTA_EN_VENTANILLA y sus 20 solicitudes pasan a EN_RUTA.

PASO 3: Ventanilla confirmando entrega formal + comprobante y Encuestador
        visualizando sus 20 visitas + confirmacion de llamada (Req 7)
  3.1 Inicie sesion como VENTANILLA (ventanilla17@cali.gov.co).
  3.2 En el modulo de Ventanilla (/ventanilla), ingrese a la seccion de
      "Entrega de Hojas de Ruta Pendientes".
  3.3 Localice la hoja de ruta creada en el Paso 2, agregue observaciones de
      entrega si lo desea y presione "Confirmar Entrega".
  3.4 Verifique que el estado de la hoja cambia a ENTREGADA_ENCUESTADOR y que
      el sistema muestra el comprobante formal de entrega con codigo de ruta,
      fecha/hora real, operador que entrega, encuestador receptor y total (20).
  3.5 Cierre sesion e inicie sesion como ENCUESTADOR (encuestador1@cali.gov.co).
  3.6 En el "Panel Operativo de Ruta Asignada" (/dashboard), confirme que
      visualiza la hoja de ruta entregada, las 20 visitas georreferenciadas en
      el mapa interactivo junto con las 8 sedes, y el listado detallado.
  3.7 Seleccione una visita de la lista y ejecute "Confirmar Llamada" (y/o
      cambie su estado de visita a CONFIRMADA / VISITADA con observaciones).
      Verifique la actualizacion inmediata de estado y fecha de confirmacion.

PASO 4: Administrador consultando Dashboard Analitico con Chart.js y
        descargando Informe PDF real (Req 8 y 9)
  4.1 Inicie sesion como ADMINISTRADOR (admin@cali.gov.co) o CALIDAD
      (calidad@cali.gov.co).
  4.2 En el Dashboard Analitico (/dashboard), verifique la carga en tiempo real
      de las graficas Chart.js:
      - Distribucion por Estados (chartEstados)
      - Cumplimiento Politica 15 Dias (chartCumplimiento)
      - Solicitudes por Punto de Atencion / Sede (chartSedes)
      - Demanda por Comuna / Corregimiento (chartComunas)
      y el mapa analitico georreferenciado (mapaAdmin) con las 8 sedes y puntos.
  4.3 Aplique filtros dinamicos (rango de fechas, Punto de Atencion o Zona
      URBANA/RURAL) y confirme que los indicadores y graficas se actualizan.
  4.4 Seleccione el tipo de reporte deseado (consolidado, cumplimiento_15dias,
      hojas_ruta o rendimiento_sedes) y presione "Descargar PDF".
  4.5 Verifique que el navegador descarga un archivo PDF real generado por
      DomPDF (/api/admin/reportes/pdf) con cabecera institucional, resumen
      ejecutivo, tablas consolidadas y marcas de filtros aplicados.


7. EJECUCION DE LA SUITE DE PRUEBAS AUTOMATIZADAS (PHPUNIT)
--------------------------------------------------------------------------------
Para ejecutar la suite completa de pruebas funcionales (Entregas 1 y 2):

        php artisan test

Resultado: 29 tests aprobados (286 aserciones), cubriendo:
- Autenticacion institucional de los 5 perfiles y rechazo de credenciales invalidas.
- Catalogo territorial de 22 comunas y 15 corregimientos y filtro estricto de barrios.
- Precarga y exposicion de las 8 sedes estaticas (Comunas 1, 6, 7, 13, 14, 17, 20 y 21).
- Radicacion georreferenciada con politica de +15 dias y bloqueos 422 fuera de Cali.
- Bitacora diaria consolidada del enrutador por fecha, sede, comuna y zona.
- Creacion de Hojas de Ruta con validacion estricta de exactamente 20 encuestas.
- Entrega formal en ventanilla con comprobante y cambio de estado a ENTREGADA_ENCUESTADOR.
- Panel del encuestador (/api/encuestador/mis-rutas), confirmacion de llamadas y
  proteccion contra acceso cruzado entre encuestadores (HTTP 403).
- Dashboard analitico (/api/dashboard/metricas) y descarga real de PDF con DomPDF
  (/api/admin/reportes/pdf) para ADMINISTRADOR y CALIDAD.
- Renderizado completo de todas las vistas Blade de Entrega 1 y Entrega 2.


8. PIPELINES DEVOPS IC / EC / DC
--------------------------------------------------------------------------------
El proyecto incluye automatizacion completa de Integracion Continua (IC),
Entrega Continua (EC) y Despliegue Continuo (DC):
- .github/workflows/ci-cd.yml:
  * Etapa 1 (IC): Matriz PHP 8.2 y 8.3 (con extension gd), composer validate
    --strict, migraciones, seeders y 29 pruebas PHPUnit.
  * Etapa 2 (EC): Construccion de imagen Docker encuestas-cali:2.0-entrega2,
    empaquetado de artefacto .tar.gz + release-manifest.txt y subida de artefacto.
  * Etapa 3 (DC): En push a main/develop, descarga el artefacto, carga la imagen,
    despliega con docker compose up -d --no-build, valida healthchecks de MySQL
    y Apache, verifica HTTP 200 en /login y /api/puntos-atencion, comprueba
    extensiones GD/PDO/memory_limit=256M y limpia contenedores.
- .github/workflows/ci.yml: Workflow ligero de CI con extension gd para DomPDF.
- Jenkinsfile: Pipeline declarativo equivalente con etapas Checkout & Composer,
  Test Suite (IC), Build Docker Image & Artifact (EC) y Continuous Deployment
  Verification (DC).


9. ESTRUCTURA DE ARCHIVOS PRINCIPALES DEL PROYECTO
--------------------------------------------------------------------------------
proyecto_finalDS2/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php          (Req 1: Login, Logout, Me)
│   │   │   ├── VentanillaController.php    (Req 2, 3 & 7: Radicacion + Entrega)
│   │   │   ├── EnrutadorController.php     (Req 4 & 6: Bitacora + Hojas de Ruta)
│   │   │   ├── EncuestadorController.php   (Req 7: Mis Rutas + Confirmar Llamada)
│   │   │   ├── TerritorioController.php    (Req 2 & 5: Comunas/Barrios/8 Sedes)
│   │   │   └── DashboardController.php     (Req 8 & 9: Analitica + Reportes PDF)
│   │   └── Middleware/
│   │       └── CheckRole.php               (Autorizacion institucional por rol)
│   └── Models/
│       ├── User.php                        (Tabla 'usuarios')
│       ├── Rol.php                         (Tabla 'roles')
│       ├── PuntoAtencion.php               (Tabla 'puntos_atencion' - 8 sedes)
│       ├── ComunaCorregimiento.php         (Tabla 'comunas_corregimientos')
│       ├── BarrioVereda.php                (Tabla 'barrios_veredas')
│       ├── SolicitudEncuesta.php           (Tabla 'solicitudes_encuesta')
│       ├── HojaRuta.php                    (Tabla 'hojas_ruta')
│       └── HojaRutaDetalle.php             (Tabla 'hoja_ruta_detalle')
├── database/
│   ├── migrations/                         (Esquema Laravel Entregas 1 y 2)
│   ├── seeders/                            (Datos maestros, 4 encuestadores y rutas)
│   └── sql/
│       ├── schema.sql                      (Esquema DDL puro MySQL 8.0)
│       └── data.sql                        (Datos DML puros MySQL 8.0)
├── resources/views/
│   ├── layouts/app.blade.php               (Plantilla maestra institucional)
│   ├── components/mapa-sedes-helper.blade.php (Componente GIS 8 sedes estaticas)
│   ├── auth/login.blade.php                (Login con Demo Mode 1-clic)
│   ├── ventanilla/index.blade.php          (Radicacion GIS + Entrega de rutas)
│   ├── enrutador/bitacora.blade.php        (Bitacora diaria + Planeador 20 encuestas)
│   ├── dashboard/admin.blade.php           (Dashboard Analitico Chart.js + PDF)
│   ├── dashboard/encuestador.blade.php     (Panel Operativo Encuestador + Mapa)
│   ├── dashboard/placeholder.blade.php     (Respaldo institucional de perfiles)
│   └── reports/pdf_consolidado.blade.php   (Plantilla DomPDF institucional)
├── tests/
│   └── Feature/
│       ├── Entrega1BackendTest.php         (Pruebas backend Req 1 al 4)
│       ├── Entrega1ViewsTest.php           (Pruebas vistas Entrega 1)
│       ├── Entrega2BackendTest.php         (Pruebas backend Req 5 al 9)
│       └── Entrega2ViewsTest.php           (Pruebas vistas Entrega 2)
├── docker/
│   ├── entrypoint.sh                       (Script de arranque de contenedor)
│   └── vhost.conf                          (Configuracion de Apache DocumentRoot)
├── .github/workflows/
│   ├── ci.yml                              (CI con PHP 8.2/8.3 + extension GD)
│   └── ci-cd.yml                           (Pipeline completo IC / EC / DC)
├── Jenkinsfile                             (Pipeline declarativo Jenkins IC/EC/DC)
├── Dockerfile                              (Imagen PHP 8.3 Apache + GD + 256M)
├── docker-compose.yml                      (Orquestacion App + MySQL 8.0)
├── docs/entrega1/
│   └── INFORME_ENTREGA_1.md                (Informe Academico Entrega 1)
└── readme.txt                              (Manual de operacion Entregas 1 y 2)

================================================================================
Desarrollado con estandares de Ingenieria de Software y Scrum.
Santiago de Cali, 2026.
================================================================================
