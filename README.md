# Car Wash Hernández — Sistema Integrado Contable y Financiero

**Universidad de El Salvador · Facultad Multidisciplinaria Oriental**
**Proyecto Final — TPI + Sistemas Contables + Ingeniería Económica · Ciclo II-2026**

Aplicación web de apoyo a la decisión de inversión con base contable, desarrollada en **Laravel 12 + PHP 8.3 + PostgreSQL 16**, desplegada con Docker Compose. Implementa el ciclo completo: registro contable real del periodo, sistema de costos por servicio, evaluación financiera de alternativas de inversión (VPN, TIR, CAUE, B/C, TIRV, TIR incremental, sensibilidad, reemplazo) y exportación de reportes PDF.

## Requisitos mínimos

- Windows 10/11 con **Docker Desktop** + WSL 2 (integración Ubuntu habilitada); o Docker Engine + Compose en Linux.
- Conexión a Internet para la primera descarga de imágenes y dependencias de Composer.
- No necesitas instalar PostgreSQL ni PHP localmente si usas Docker.

## Arranque rápido

```bash
cd ~/carwash-laravel
cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan sic:usuario admin@carwash.local Administrador
docker compose exec app php artisan optimize:clear
```

> **Nota:** Al ejecutar `sic:usuario` escribe tu contraseña cuando te la pida (mínimo 8 caracteres). Las contraseñas se almacenan con hash bcrypt. Para crear más usuarios, repite el comando con otro correo.

Abre **http://localhost:8090** e inicia sesión.

**Puertos:** `8090` (web), `5436` (PostgreSQL desde Windows/pgAdmin). Dentro de Docker la base usa `postgres:5432`. Si necesitas cambiar puertos, modifica solo el lado izquierdo en `compose.yaml`.

## Asignar rol de administrador

Por defecto los usuarios nuevos tienen rol `editor`. Para asignar rol `admin`:

```bash
docker compose exec postgres psql -U carwash -d carwash -c "SELECT id, email, role FROM users;"
docker compose exec postgres psql -U carwash -d carwash -c "UPDATE users SET role='admin' WHERE id=1;"
```

## Arquitectura del proyecto

```text
app/
├── Http/
│   ├── Controllers/          9 controllers (Auth, Dashboard, Empresa, Fuente,
│   │                         Catalogo, Contabilidad, Inversion, Operacion, Reporte)
│   ├── Middleware/
│   │   └── CheckRole.php     Middleware de roles (admin/editor/viewer)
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
│   │                             costeo ponderado, conciliación, ajuste de depreciación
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
│   └── ...                   dashboard, empresa, fuentes, costos, diagnostico,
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

Tres roles implementados mediante middleware `CheckRole`:

| Rol | Permisos |
|-----|----------|
| **admin** | Acceso total: lectura y escritura de todos los módulos |
| **editor** | Lectura de todo + crear, editar y eliminar registros |
| **viewer** | Solo lectura: puede ver todas las pantallas pero no modificar datos |

- Las rutas de escritura (POST/DELETE) están protegidas con `->middleware('role:editor')`.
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
- **Tabla TIR Incremental** con comparaciones pareadas, horizonte, TIR incremental, VPN incremental y decisión justificada

Las gráficas usan CSS puro (sin dependencias JavaScript externas).

## Trazabilidad de evidencias (T6)

- Cada dato clave puede vincularse a una o más **fuentes** (cotización, factura, estado financiero, entrevista, foto, observación).
- Las fuentes aceptan archivos adjuntos (PDF, JPG, PNG, WebP) almacenados en `storage/app/private/evidencias`.
- La tabla `trazas` relaciona `(entidad, ref_id, campo)` con `fuente_id`.
- El **Diagnóstico** (`/diagnostico`) verifica que cada campo clave tenga al menos 2 fuentes documentales y lista los faltantes.

## Reportes exportables (T12)

- **PDF** (`/reportes/pdf`): Genera reporte con DomPDF incluyendo Estado de Resultados, Balance General, Costos por servicio, Evaluación de alternativas y TIR Incremental.
- **JSON** (`/respaldo/exportar`): Exporta todas las tablas como respaldo descargable.
- **Pantalla** (`/reportes`): Resumen completo con estados financieros, costos, evaluación y diagnóstico.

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
- Editor y admin tienen acceso apropiado
- CSRF rechaza tokens inválidos
- Exportación de respaldo JSON funciona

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
| **Diagnóstico** | Verificación de fuentes por campo clave (≥2 fuentes) | `/diagnostico` |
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
| **Comparación** | Tabla + 3 gráficas + TIR incremental | `/inversion/comparar` |
| **Verificación** | Cálculo manual vs aplicación | `/inversion/verificacion` |
| **Sensibilidad** | Análisis ±10%/±20% con coeficiente S% | `/inversion/sensibilidad` |
| **Reemplazo** | Defensor vs retadores, vida económica | `/inversion/reemplazo` |
| **Valor del dinero** | Factores P/F, F/P, P/A, A/P, F/A, A/F | `/inversion/valor-tiempo` |
| **Reportes** | Resumen en pantalla | `/reportes` |
| **PDF** | Reporte exportable DomPDF | `/reportes/pdf` |
| **Historial** | Bitácora de acciones | `/historial` |
| **Respaldo** | Exportación JSON de todas las tablas | `/respaldo/exportar` |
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
| **T7** Gráficas comparativas | 3 gráficas CSS + tabla TIR incremental |
| **T8** Auth y roles | Login con rate limiting, 3 roles, middleware CheckRole |
| **T9** Tests vs cálculo manual | 34 tests (73 assertions) contrastando fórmulas paso a paso |
| **T10** Seguridad | CSRF, $fillable, .env excluido, rate limiting, session regeneration |
| **T11** Interfaz usable | Layout Blade, mensajes de éxito/error en español, navegación organizada |
| **T12** Reportes PDF/Excel | PDF con DomPDF + JSON backup |
| **T13** Git, README, instalable | Docker Compose, README completo, seeder automático |

## Advertencias sobre los datos

1. Los asientos de octubre son reconstrucciones de entrevista, **no** evidencia de depósitos o facturas reales. Debe conciliarse el ingreso por 74 lavados desglosados vs la cifra de $1,200.
2. Las propuestas precargadas comparan dos hidrolavadoras para ampliar el lavado de sedanes y dos pulidoras para ofrecer pasteado a máquina. Los precios publicados tienen un enlace en la evidencia de cada alternativa. La demanda, los accesorios y el mantenimiento son estimaciones.
3. La TMAR del 12% es un **supuesto académico**. La evaluación de inversiones del Car Wash Hernández usa sus flujos de efectivo sin ISR.
4. La cuenta patrimonial 3103 es un cuadre explícito, no prueba de capital aportado.
5. Los costos unitarios usan ponderaciones iniciales, no tiempos medidos de lavado.

## Backup y restauración

```bash
# Backup completo PostgreSQL (NO subir a GitHub)
docker compose exec -T postgres pg_dump -U carwash -Fc carwash > carwash_respaldo.dump

# Backup JSON desde la aplicación
# http://localhost:8090/respaldo/exportar

# Restaurar (en base vacía)
docker compose exec -T postgres pg_restore -U carwash -d carwash < carwash_respaldo.dump
```

> El JSON no incluye archivos adjuntos de `storage/app/private/evidencias`. Para respaldo completo, conserva también esa carpeta y el `.dump` de PostgreSQL.

## Colaboración con Git

```bash
git add .
git commit -m "feat: descripción del cambio"
git push origin main
```

**Nunca subas:** `.env`, copias de producción, contraseñas, documentación sensible ni archivos de evidencia privados. Todo esto está excluido en `.gitignore`.

El compañero que clone el proyecto solo necesita: `cp .env.example .env` → `docker compose up -d --build` → `docker compose exec app php artisan key:generate` → `docker compose exec app php artisan migrate --seed` → crear su usuario.
