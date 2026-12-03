# Car Wash Hernández — Sistema Integrado Contable y Financiero

**Universidad de El Salvador · Facultad Multidisciplinaria Oriental**
**Proyecto Final — TPI + Sistemas Contables + Ingeniería Económica · Ciclo II-2026**

Aplicación web de apoyo a la decisión de inversión con base contable, desarrollada en **Laravel 12 + PHP 8.3 + PostgreSQL 16**, desplegada con Docker Compose. Implementa el ciclo completo: registro contable real del periodo, sistema de costos por servicio, evaluación financiera de alternativas de inversión (VPN, TIR, CAUE, B/C, TIRV, TIR incremental, sensibilidad, reemplazo) y exportación de reportes PDF y Excel.

También puedes abrir la [guía de instalación como archivo independiente](INSTALACION.md).

## Instalación de Car Wash Hernández desde cero

Al terminar podrás abrir el sistema en el navegador de tu computadora, iniciar sesión con tu propia contraseña y ver el panel con datos de ejemplo. Necesitas conexión a internet para la primera instalación y una cuenta de tu equipo con permiso para instalar programas. Si un administrador ya te dio una dirección y una cuenta, puedes abrir esa dirección en el navegador e iniciar sesión.

### 1. Instala Docker en tu computadora

Docker ejecuta las piezas del proyecto en entornos llamados *contenedores*. Se encarga de preparar PHP, Apache, Composer y PostgreSQL. Para seguir esta guía basta con instalar Docker con Compose y tener un navegador. El proyecto se puede descargar como ZIP, sin instalar Git.

Sigue **solo el apartado de tu sistema operativo**. Una terminal es la ventana donde escribirás los comandos. Copia una línea a la vez, pulsa **Enter** y espera a que vuelva a aparecer el espacio para escribir. Si ves un error, resuélvelo antes de continuar.

#### Windows con PowerShell

1. Comprueba tu versión de Windows pulsando **Windows + R**, escribiendo `winver` y pulsando **Enter**. Comprueba que tu versión sea compatible con Docker Desktop. Para usar WSL 2, Docker pide 8 GB de RAM y virtualización habilitada. Puedes ver el estado en **Administrador de tareas → Rendimiento → CPU → Virtualización**. [Requisitos y descarga de Docker Desktop para Windows](https://docs.docker.com/desktop/setup/install/windows-install/)
2. Instala WSL 2, el componente que Docker usa para ejecutar Linux dentro de Windows. En **Inicio**, busca **PowerShell**, haz clic derecho y selecciona **Ejecutar como administrador**. Escribe `wsl --install`, espera a que termine y reinicia Windows. Si ya tienes WSL, pasa a la actualización del siguiente paso. [Instrucciones de Microsoft para WSL](https://learn.microsoft.com/es-es/windows/wsl/install)
3. Si al reiniciar se abre Ubuntu, completa la creación de su usuario y contraseña y cierra esa ventana. Vuelve a PowerShell y ejecuta `wsl --update`. Desde aquí trabajarás en **PowerShell**.
4. Descarga y abre el instalador de Docker Desktop del enlace del paso 1. Para elegir la descarga, en **Configuración → Sistema → Acerca de** revisa *Tipo de sistema*. Elige **x86_64/AMD64** para equipos Intel o AMD de 64 bits, o **Arm64** si Windows indica ARM. Si el instalador pregunta qué motor usar, selecciona **WSL 2**. Completa la instalación y reinicia si te lo pide.
5. Abre **Docker Desktop** desde Inicio. Cuando indique que el motor está en ejecución, abre una **nueva** ventana normal de PowerShell y continúa con la comprobación del paso 2 de la guía.

#### macOS

1. En el menú ** → Acerca de esta Mac**, comprueba si aparece un chip de Apple o un procesador Intel. Descarga la edición correspondiente de Docker Desktop y revisa los requisitos de tu versión de macOS. [Descarga de Docker Desktop para Mac](https://docs.docker.com/desktop/setup/install/mac-install/)
2. Abre el archivo `.dmg`, arrastra **Docker** a **Aplicaciones** y ábrelo desde allí. Completa la configuración inicial y espera a que indique que está en ejecución.
3. Pulsa **⌘ + Espacio**, escribe **Terminal** y pulsa **Enter**. Continúa con el paso 2 de la guía.

#### Ubuntu 24.04 LTS

En una instalación nueva de Ubuntu, abre **Terminal** con **Ctrl + Alt + T**. Ejecuta estas líneas para instalar Docker y los complementos que construyen e inician el proyecto. Si `sudo` pide una contraseña, escribe la de tu cuenta de Ubuntu y pulsa **Enter**. Los caracteres quedan ocultos. [Paquetes de Docker en Ubuntu 24.04](https://packages.ubuntu.com/search?keywords=docker&suite=noble)

```bash
sudo apt update
sudo apt install docker.io docker-buildx docker-compose-v2
sudo systemctl enable --now docker
```

En Ubuntu, antepone `sudo` a cada comando que empiece con `docker` en los siguientes pasos. Por ejemplo, escribe `sudo docker compose version`. Para otra distribución de Linux, elige las instrucciones de tu distribución e instala Docker Engine con el complemento Compose. [Instalación oficial por distribución](https://docs.docker.com/engine/install/)

### 2. Comprueba que Docker funciona

```text
docker compose version
docker info
```

El primer comando debe mostrar la versión de Compose. En el segundo busca el apartado **Server** con la versión del motor. Si aparece un error de conexión, abre Docker Desktop y espera a que termine de arrancar. En Ubuntu, comprueba que usaste `sudo` y que ejecutaste el último comando del paso 1.

### 3. Descarga el proyecto y abre su carpeta

1. Abre el [repositorio Carwash_Proyecto_final](https://github.com/X-Jeff-12/Carwash_Proyecto_final). Pulsa el botón verde **Code** y luego **Download ZIP**.
2. Extrae el ZIP en una carpeta que quieras conservar. En Windows haz clic derecho en el ZIP y elige **Extraer todo**. En macOS haz doble clic. En Ubuntu usa **Extraer aquí**. Abre la carpeta extraída y entra en las subcarpetas que sea necesario hasta ver **compose.yaml**, **artisan** y **README.md** juntos.
3. **Windows:** en esa carpeta, haz clic en la barra de direcciones del Explorador, escribe `powershell` y pulsa **Enter**. **macOS o Ubuntu:** en la terminal escribe `cd` seguido de un espacio, arrastra la carpeta que contiene `compose.yaml` a la ventana y pulsa **Enter**.
4. Escribe `ls` y pulsa **Enter**. Si en la lista aparecen `compose.yaml` y `artisan`, ya estás en el lugar correcto. Ejecuta ahí los comandos restantes.

### 4. Prepara la configuración y arranca el sistema

Crea el archivo de configuración local a partir del ejemplo. **Hazlo solo la primera vez**. Si ya tienes un archivo `.env` de esta instalación, consérvalo. En **Windows PowerShell**, ejecuta esta línea.

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

En **macOS o Linux**, usa esta otra.

```bash
test -e .env || cp .env.example .env
```

Ahora ejecuta el siguiente comando en la misma terminal. La primera vez, Docker descarga los componentes y construye la aplicación. Puede tardar varios minutos.

```text
docker compose up -d --build
```

Cuando termine, revisa el estado de los servicios.

```text
docker compose ps
```

Debes ver `app` (la aplicación), `postgres` (la base de datos), `mailpit` (correo de prueba) y `pgadmin` (administración de la base). Comprueba que estén en ejecución y que `postgres` indique `healthy`. Si aún dice `starting`, espera unos segundos y repite la consulta.

### 5. Prepara los datos y crea tu cuenta

En la **primera instalación**, genera la clave interna de Laravel. La aplicación la guarda en `.env`. Conserva ese archivo junto al proyecto.

```text
docker compose exec app php artisan key:generate
```

Cuando veas `Application key set successfully`, crea las tablas y carga los datos iniciales del proyecto.

```text
docker compose exec app php artisan migrate --seed
```

Al terminar deberías ver **Datos originales importados**. Ahora crea la cuenta que usarás para ingresar.

```text
docker compose exec app php artisan sic:usuario admin@carwash.local Administrador
```

1. Cuando aparezca **Rol del usuario**, escribe `admin` y pulsa **Enter**. Este rol permite registrar operaciones y gestionar usuarios. Para una cuenta de consulta, la otra opción es `viewer`.
2. Cuando pida la contraseña, escribe una propia de **al menos 8 caracteres** y pulsa **Enter**. Es normal que la terminal oculte lo que escribes.
3. Comprueba que aparezca **Usuario creado/actualizado: admin@carwash.local (rol: admin)**. Guarda tu contraseña. Si repites este comando con el mismo correo, actualizarás el rol y la contraseña de esa cuenta.

### 6. Entra y comprueba la instalación

1. En la misma computadora, abre tu navegador y entra a [Car Wash Hernández en localhost](http://localhost:8090). `localhost` significa «esta computadora».
2. Escribe **admin@carwash.local** en **Correo electrónico** y la contraseña que elegiste en el paso 5. Pulsa **Iniciar sesión**.
3. Si aparece **Panel de control** con los indicadores del período, la instalación está lista. Abre **Ayuda** en el menú para consultar cómo usar el sistema.

### 7. Cierra el sistema y vuelve a usarlo otro día

Para apagar los servicios y conservar la base de datos, abre la terminal en la misma carpeta del paso 3 y ejecuta:

```text
docker compose stop
```

Para volver a entrar, inicia Docker, abre la terminal en esa misma carpeta y ejecuta:

```text
docker compose up -d
```

Vuelve a [abrir el sistema](http://localhost:8090) con tu cuenta. La clave, los datos y el usuario se preparan una sola vez. Conserva la carpeta del proyecto y los volúmenes de Docker. **La opción `down -v` elimina los volúmenes, incluida la base de datos.**

### Si algo falla

| Lo que ves | Qué hacer |
| --- | --- |
| La terminal no reconoce `docker` | Termina la instalación del paso 1 y abre una terminal nueva. Repite el paso 2. |
| `no configuration file provided` o no aparece `.env.example` | Vuelve a la carpeta extraída en el paso 3. En Windows usa `dir -Force` y en macOS/Linux `ls -a` para ver también los archivos que empiezan con punto. |
| `port is already allocated` o `address already in use` | El número del error indica un puerto ocupado. En `compose.yaml`, cambia solo el número a la izquierda para ese servicio. Por ejemplo, sustituye `"8090:80"` por `"8091:80"`, cambia en `.env` la línea a `APP_URL=http://localhost:8091`, guarda ambos archivos y repite `docker compose up -d`. En este ejemplo la nueva dirección es `http://localhost:8091`. |
| El navegador no abre la página | Revisa que usas `http://localhost:8090` o el puerto que elegiste. Ejecuta `docker compose ps -a`. Si un servicio aparece detenido, ejecuta `docker compose up -d`. Para ver el motivo de un fallo, usa `docker compose logs --tail=50 app postgres`. |
| Falta la clave de la aplicación o una tabla | En una instalación nueva, verifica que exista `.env` y completa los dos primeros comandos del paso 5 en orden. Si retomaste una instalación anterior, comprueba primero que estás en su carpeta y que conserva su `.env` original. |
| Aparece «Correo o contraseña incorrectos» | Usa el correo del paso 5. Si olvidaste la contraseña de tu instalación local, repite el comando `sic:usuario` completo de ese paso con el mismo correo, selecciona el rol y escribe una nueva contraseña. |

## Arquitectura del proyecto

```text
app/
├── Http/
│   ├── Controllers/          9 controllers (Auth, Dashboard, Empresa, Fuente,
│   │                         Catalogo, Contabilidad, Inversion, Operacion, Reporte)
│   ├── Middleware/
│   │   └── CheckRole.php     Middleware de roles (admin/viewer)
│   └── Requests/             5 Form Requests con validación
│       ├── AsientoRequest.php
│       ├── EmpresaRequest.php
│       ├── FuenteRequest.php
│       ├── LoginRequest.php
│       └── VerificacionRequest.php
├── Models/                   17 modelos Eloquent con $fillable y relaciones
│   ├── User.php              HasFactory, roles (isAdmin/isEditor/isViewer)
│   ├── Asiento.php           → hasMany Movimiento, belongsTo Fuente
│   ├── Movimiento.php        → belongsTo Asiento, belongsTo Cuenta
│   ├── Alternativa.php       → belongsTo Servicio, hasMany VerificacionManual
│   ├── Servicio.php          → hasMany Alternativa, hasMany Venta
│   ├── Activo.php            → hasMany Mantenimiento
│   ├── Fuente.php            → hasMany Traza, hasMany Asiento
│   └── ...                   (Bitacora, Configuracion, Cuenta, Mantenimiento,
│                              PagoPersonal, Pendiente, Producto, Traza, Venta,
│                              VerificacionManual)
├── Services/
│   ├── ContabilidadService.php   Partida doble, hoja de trabajo, estados financieros,
│   │                             costeo ponderado y ajuste de depreciación
│   └── FinanzasService.php       VPN, TIR, CAUE, B/C, TIRV (MIRR), depreciación (3 métodos),
│                                 vida económica, sensibilidad, reemplazo, TIR incremental
├── Providers/
│   └── AppServiceProvider.php
bootstrap/
│   └── app.php               Registro del middleware 'role' => CheckRole
config/
│   └── sic.php               Campos y validaciones de los CRUD dinámicos
routes/
│   └── web.php               Rutas separadas: lectura (todos) / escritura (role:editor)
resources/views/
│   ├── layouts/              app.blade.php + navigation.blade.php
│   ├── auth/                 login.blade.php
│   ├── contabilidad/         diario, mayor, balanza, hoja, estados, caja
│   ├── inversion/            evaluacion, comparar (con gráficas), verificacion,
│   │                         sensibilidad, reemplazo, activos, valor-tiempo
│   ├── catalogo/             index.blade.php (CRUD genérico para 8 módulos)
│   ├── reportes/             pdf.blade.php (plantilla DomPDF)
│   └── ...                   dashboard, empresa, fuentes, costos,
│                             reportes, historial
database/
│   ├── migrations/           4 migraciones (users, sic_tables, reemplazo, FK+roles)
│   ├── seeders/              Importación no destructiva desde JSON
│   │   └── data/             origen_sqlite.json + referencia SQLite original
│   └── factories/            UserFactory con campo role
tests/
│   ├── Unit/                 FinanzasServiceTest (19 tests)
│   ├── Feature/              RubricaFeatureTest (15 tests)
│   └── manual/               comprobar_calculos.php (sin Laravel)
```

## Sistema de roles y autorización (T8)

Al crear una cuenta puedes elegir uno de estos dos roles.

| Rol | Permisos |
|-----|----------|
| **admin** | Acceso total: lectura y escritura de todos los módulos |
| **viewer** | Solo lectura: puede ver todas las pantallas pero no modificar datos |

- Las rutas de escritura con `role:editor` comprueban que la cuenta sea administradora mediante `isEditor()`.
- El middleware está registrado como alias `role` en `bootstrap/app.php`.
- El modelo `User` tiene métodos `isAdmin()`, `isEditor()`, `isViewer()`.

## Base de datos y relaciones (T2)

### Conexión

| Parámetro | Valor |
|-----------|-------|
| Base de datos | `carwash` |
| Usuario | `carwash` |
| Contraseña | `carwash_dev_local` (solo desarrollo local) |
| Host desde Laravel/Docker | `postgres` |
| Host desde Windows/pgAdmin | `localhost:5436` |

### Foreign Keys

La migración `2026_11_28_000001_add_foreign_keys_and_roles.php` crea 9 claves foráneas:

| FK | Tabla origen → Tabla destino | On Delete |
|----|------------------------------|-----------|
| `fk_trazas_fuente` | trazas.fuente_id → fuentes.id | CASCADE |
| `fk_asientos_fuente` | asientos.fuente_id → fuentes.id | SET NULL |
| `fk_movimientos_asiento` | movimientos.asiento_id → asientos.id | CASCADE |
| `fk_alternativas_servicio` | alternativas.servicio_id → servicios.id | SET NULL |
| `fk_verificacion_alternativa` | verificacion_manual.alt_id → alternativas.id | CASCADE |
| `fk_ventas_servicio` | ventas.servicio_id → servicios.id | RESTRICT |
| `fk_pagos_asiento` | pagos_personal.asiento_id → asientos.id | SET NULL |
| `fk_mantenimientos_activo` | mantenimientos.activo_id → activos.id | CASCADE |
| `fk_mantenimientos_asiento` | mantenimientos.asiento_id → asientos.id | SET NULL |

### Seeders

El `DatabaseSeeder` importa datos reales desde `origen_sqlite.json`. Es **no destructivo**: si una tabla ya tiene datos, la salta. Ajusta secuencias de PostgreSQL automáticamente.

## Validación con Form Requests (T3)

| Form Request | Uso | Reglas destacadas |
|---|---|---|
| `AsientoRequest` | Libro diario | Fecha, descripción, tipo (normal/ajuste/cierre), cuentas existentes, arrays debe/haber |
| `EmpresaRequest` | Parámetros empresa | TMAR numérica, periodo con fecha inicio ≤ fin, método depreciación (lr/sda/ddb) |
| `FuenteRequest` | Evidencias | Tipo de evidencia, archivo PDF/JPG/PNG/WebP ≤ 5 MB |
| `LoginRequest` | Autenticación | Email y password requeridos |
| `VerificacionRequest` | Control manual | alt_id existente, indicadores numéricos opcionales |

Además, `CatalogoController` valida dinámicamente los 8 módulos CRUD según la configuración de `config/sic.php`.

## Motor financiero (T4, T5, E6)

Toda la lógica de negocio está en `app/Services/FinanzasService.php`:

### Factores de equivalencia
`P/F`, `F/P`, `P/A`, `A/P`, `F/A`, `A/F` — usados en valor del dinero en el tiempo y en los cálculos de CAUE/reemplazo.

### Indicadores por alternativa
- **VPN** (Valor Presente Neto)
- **TIR** (Tasa Interna de Retorno) — bisección con 300 iteraciones
- **CAUE** (Costo Anual Uniforme Equivalente) — como beneficio anual neto equivalente
- **B/C** (Relación Beneficio/Costo) — VP(beneficios) / VP(costos)
- **TIRV / MIRR** (TIR Verdadera) — positivos reinvertidos a TIO, negativos financiados a tasa k

### Depreciación (3 métodos)
- **Línea recta** (`lr`)
- **Suma de dígitos de los años** (`sda`)
- **Saldo decreciente doble** (`ddb`)

Cada activo/alternativa genera cuadros de depreciación con año, depreciación del periodo, acumulada y valor en libros.

### Datos de las alternativas
Cuando defines un precio proyectado queda guardado en la alternativa. Si se sustituye un servicio, se resta su precio anterior. Con un costo variable por servicio y un costo fijo anual, la evaluación calcula el costo total a partir de la cantidad guardada. En las pantallas de cálculo, **Ver proceso matemático** muestra las fórmulas y los valores utilizados.

### Evaluación del flujo neto
`evaluar()` calcula el flujo de efectivo con la inversión inicial, los ingresos, los costos operativos y el valor de salvamento. La depreciación se presenta en sus propios cuadros.

### Comparación de alternativas
`comparar()` calcula VPN a horizonte común (MCM de vidas útiles con reposición) y ordena por VPN y CAUE.

### TIR Incremental (E6)
`tirIncremental()` implementa el análisis iterativo:
1. Ordena alternativas por inversión (menor a mayor)
2. Calcula flujo incremental (retador − defensor) igualando horizontes al MCM
3. Si TIR incremental > TMAR → elige la mayor inversión
4. Repite iterativamente para N alternativas

### Análisis de sensibilidad
`sensibilidad()` varía cada parámetro (±10%, ±20%) y recalcula VPN, TIR, CAUE, TIRV. Calcula el coeficiente S% e identifica la variable más sensible.

### Reemplazo (defensor vs retador)
`analizarReemplazo()` compara CAUE del defensor (valor de mercado, no valor en libros) contra retadores. Incluye `vidaEconomica()` para determinar el año óptimo de reemplazo.

## Gráficas comparativas (T7)

La vista `/inversion/comparar` incluye:
- **Gráfica de barras VPN** por alternativa
- **Gráfica TIR vs TMAR** con línea TMAR punteada de referencia
- **Gráfica CAUE** (beneficio anual equivalente) por alternativa

Las gráficas usan CSS puro (sin dependencias JavaScript externas).

## Trazabilidad de evidencias (T6)

- Cada dato clave puede vincularse a una o más **fuentes** (cotización, factura, estado financiero, entrevista, foto, observación).
- Las fuentes aceptan archivos adjuntos (PDF, JPG, PNG, WebP) almacenados en `storage/app/private/evidencias`.
- La tabla `trazas` relaciona `(entidad, ref_id, campo)` con `fuente_id`.

## Reportes exportables (T12)

- **Informe y exportaciones** (`/reportes`): permite elegir el período y la propuesta y consultar las evidencias vinculadas y su estado.
- **PDF** (`/reportes/pdf`): presenta estados financieros, caja, costos, evaluación de alternativas, TIR incremental y referencias a evidencias.
- **Excel** (`/reportes/excel`): incluye los mismos datos del PDF, flujos anuales y la verificación cruzada. Las celdas de montos y tasas se pueden usar en fórmulas.
- La carta de autorización se consulta en Fuentes y evidencias y en el informe. En una instalación existente, copia su archivo privado junto con la actualización y ejecuta `docker compose exec app php artisan db:seed --class=EvidenciasEntrega`. La carga inicial también ejecuta este registro.


## Seguridad (T10)

- **CSRF**: Protección automática de Laravel en todos los formularios.
- **Mass assignment**: Todos los 17 modelos tienen `$fillable` explícito.
- **Archivo .env**: Excluido del repositorio en `.gitignore`.
- **Sin credenciales expuestas**: `.env.example` no contiene passwords reales.
- **Rate limiting**: Login limitado a 5 intentos por minuto por IP.
- **Regeneración de sesión**: Después de login exitoso para prevenir session fixation.
- **Contraseñas**: Hash bcrypt mediante el cast `hashed` de Laravel.

## Pruebas automatizadas (T9)

```bash
docker compose exec app php artisan test
```

**34 tests, 73 assertions** (19 Unit + 15 Feature):

### Tests unitarios (`tests/Unit/FinanzasServiceTest.php`)
- VPN, TIR, CAUE, B/C con valores manuales
- TIRV / MIRR
- Depreciación línea recta, suma de dígitos y saldo decreciente doble
- Vida económica
- Análisis de sensibilidad y coeficiente S%
- Reemplazo (defensor vs retador)
- TIR incremental iterativa
- Horizonte común (MCM de vidas útiles)

### Tests funcionales (`tests/Feature/RubricaFeatureTest.php`)
- VPN, TIR, CAUE, B/C, TIRV contrastados con cálculo manual paso a paso
- Depreciación SDA verificada manualmente
- CAUE de reemplazo vs cálculo manual
- TIR incremental: lógica de selección
- Dashboard requiere autenticación (redirección a login)
- Login exitoso con credenciales correctas
- Viewer no puede guardar (HTTP 403)
- Acceso según los permisos de la cuenta
- CSRF rechaza tokens inválidos
- Los archivos PDF y XLSX se descargan para el período y la propuesta seleccionados

### Verificación manual (sin Docker)

```bash
php tests/manual/comprobar_calculos.php
```

### Configuración de tests

`phpunit.xml` usa SQLite `:memory:` para las pruebas, por lo que **no afectan la base de datos real** de PostgreSQL. Cada test usa `RefreshDatabase` para partir de un estado limpio.

## Funcionalidades completas

| Módulo | Funcionalidad | Ruta |
|--------|--------------|------|
| **Dashboard** | Resumen de estados financieros, niveles de evidencia | `/` |
| **Empresa** | Configuración: nombre, TMAR, método depreciación, periodo | `/empresa` |
| **Fuentes** | CRUD de evidencias con archivos adjuntos | `/fuentes` |
| **Catálogos** | CRUD genérico: servicios, activos, alternativas, ventas, pagos, pendientes, mantenimientos, productos | `/catalogos/{modulo}` |
| **Libro diario** | Asientos de partida doble con validación de cuadre | `/contabilidad/diario` |
| **Libro mayor** | Cuentas T por cuenta contable | `/contabilidad/mayor` |
| **Balanza** | Balanza de comprobación | `/contabilidad/balanza` |
| **Hoja de trabajo** | 10 columnas: BC, ajustes, BA, ER, BG | `/contabilidad/hoja` |
| **Estados financieros** | Estado de Resultados y Balance General | `/contabilidad/estados` |
| **Caja** | Libro auxiliar de caja con saldo acumulado | `/contabilidad/caja` |
| **Costos** | Costeo ponderado: MD, MOD, CIF por servicio | `/costos` |
| **Depreciación** | Cuadros por activo (3 métodos) | `/activos/depreciacion` |
| **Evaluación** | VPN, TIR, CAUE, B/C, TIRV por alternativa | `/inversion/evaluacion` |
| **Comparación** | Indicadores y gráficas a horizonte común | `/inversion/comparar` |
| **Verificación** | Cálculo manual vs aplicación | `/inversion/verificacion` |
| **Sensibilidad** | Análisis ±10%/±20% con coeficiente S% | `/inversion/sensibilidad` |
| **Reemplazo** | Defensor vs retadores, vida económica | `/inversion/reemplazo` |
| **Valor del dinero** | Factores P/F, F/P, P/A, A/P, F/A, A/F | `/inversion/valor-tiempo` |
| **Reportes** | Resumen en pantalla | `/reportes` |
| **PDF** | Reporte exportable DomPDF | `/reportes/pdf` |
| **Historial** | Bitácora de acciones | `/historial` |
| **Excel** | Datos del informe, flujos y verificación cruzada | `/reportes/excel` |
| **Ventas** | Contabilización por lote con confirmación | POST `/ventas/contabilizar` |

## Correspondencia con la rúbrica TPI

| Criterio | Implementación |
|----------|----------------|
| **T1** MVC Laravel | 9 controllers, 17 modelos, vistas Blade, 2 services |
| **T2** BD, migraciones, Eloquent, seeders | 4 migraciones, 9 FK, relaciones Eloquent, seeder no destructivo |
| **T3** CRUD + Form Requests | 5 Form Requests + validación dinámica en CatalogoController |
| **T4** Depreciación ≥2 métodos | 3 métodos (LR, SDA, DDB) con cuadros completos |
| **T5** VPN/TIR/CAUE/B/C en servicios | Todo en FinanzasService, no en las vistas |
| **T6** Trazabilidad con evidencias | Tabla trazas + fuentes con archivos, diagnóstico automático |
| **T7** Gráficas comparativas | Gráficas comparativas y tabla a horizonte común |
| **T8** Auth y roles | Login con rate limiting, 2 roles, middleware CheckRole |
| **T9** Tests vs cálculo manual | 34 tests (73 assertions) contrastando fórmulas paso a paso |
| **T10** Seguridad | CSRF, $fillable, .env excluido, rate limiting, session regeneration |
| **T11** Interfaz usable | Layout Blade, mensajes de éxito/error en español, navegación organizada |
| **T12** Reportes PDF/Excel | PDF con DomPDF y Excel con los datos del informe |
| **T13** Git, README, instalable | Docker Compose, README completo, seeder automático |


## Advertencias sobre los datos

1. Los asientos de octubre son reconstrucciones de entrevista, **no** evidencia de depósitos o facturas reales. Debe conciliarse el ingreso por 74 lavados desglosados vs la cifra de $1,200.
2. Las propuestas precargadas comparan dos hidrolavadoras para ampliar el lavado de sedanes y dos pulidoras para ofrecer pasteado a máquina. Los precios publicados tienen un enlace en la evidencia de cada alternativa. La demanda, los accesorios y el mantenimiento son estimaciones.
3. La TMAR predeterminada es del 12 %. La evaluación de inversiones del Car Wash Hernández usa sus flujos de efectivo sin ISR.
4. La cuenta patrimonial 3103 es un cuadre explícito, no prueba de capital aportado.
5. Los costos unitarios usan ponderaciones iniciales, no tiempos medidos de lavado.

## Backup y restauración

```bash
# Backup completo PostgreSQL (NO subir a GitHub)
docker compose exec -T postgres pg_dump -U carwash -Fc carwash > carwash_respaldo.dump

# Restaurar (en base vacía)
docker compose exec -T postgres pg_restore -U carwash -d carwash < carwash_respaldo.dump
```

> Para el respaldo completo, conserva los archivos adjuntos de `storage/app/private/evidencias` junto con el archivo `.dump` de PostgreSQL.

## Colaboración con Git

```bash
git add .
git commit -m "feat: descripción del cambio"
git push origin main
```

**Nunca subas:** `.env`, copias de producción, contraseñas, documentación sensible ni archivos de evidencia privados. Todo esto está excluido en `.gitignore`.

Para preparar otra computadora, sigue la [guía de instalación desde cero](INSTALACION.md).
