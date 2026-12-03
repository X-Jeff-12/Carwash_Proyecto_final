# Instalación de Car Wash Hernández desde cero

Al terminar podrás abrir el sistema en el navegador de tu computadora, iniciar sesión con tu propia contraseña y ver el panel con datos de ejemplo. Necesitas conexión a internet para la primera instalación y una cuenta de tu equipo con permiso para instalar programas. Si un administrador ya te dio una dirección y una cuenta, puedes abrir esa dirección en el navegador e iniciar sesión.

## 1. Instala Docker en tu computadora

Docker ejecuta las piezas del proyecto en entornos llamados *contenedores*. Se encarga de preparar PHP, Apache, Composer y PostgreSQL. Para seguir esta guía basta con instalar Docker con Compose y tener un navegador. El proyecto se puede descargar como ZIP, sin instalar Git.

Sigue **solo el apartado de tu sistema operativo**. Una terminal es la ventana donde escribirás los comandos. Copia una línea a la vez, pulsa **Enter** y espera a que vuelva a aparecer el espacio para escribir. Si ves un error, resuélvelo antes de continuar.

### Windows con PowerShell

1. Comprueba tu versión de Windows pulsando **Windows + R**, escribiendo `winver` y pulsando **Enter**. Comprueba que tu versión sea compatible con Docker Desktop. Para usar WSL 2, Docker pide 8 GB de RAM y virtualización habilitada. Puedes ver el estado en **Administrador de tareas → Rendimiento → CPU → Virtualización**. [Requisitos y descarga de Docker Desktop para Windows](https://docs.docker.com/desktop/setup/install/windows-install/)
2. Instala WSL 2, el componente que Docker usa para ejecutar Linux dentro de Windows. En **Inicio**, busca **PowerShell**, haz clic derecho y selecciona **Ejecutar como administrador**. Escribe `wsl --install`, espera a que termine y reinicia Windows. Si ya tienes WSL, pasa a la actualización del siguiente paso. [Instrucciones de Microsoft para WSL](https://learn.microsoft.com/es-es/windows/wsl/install)
3. Si al reiniciar se abre Ubuntu, completa la creación de su usuario y contraseña y cierra esa ventana. Vuelve a PowerShell y ejecuta `wsl --update`. Desde aquí trabajarás en **PowerShell**.
4. Descarga y abre el instalador de Docker Desktop del enlace del paso 1. Para elegir la descarga, en **Configuración → Sistema → Acerca de** revisa *Tipo de sistema*. Elige **x86_64/AMD64** para equipos Intel o AMD de 64 bits, o **Arm64** si Windows indica ARM. Si el instalador pregunta qué motor usar, selecciona **WSL 2**. Completa la instalación y reinicia si te lo pide.
5. Abre **Docker Desktop** desde Inicio. Cuando indique que el motor está en ejecución, abre una **nueva** ventana normal de PowerShell y continúa con la comprobación del paso 2 de la guía.

### macOS

1. En el menú ** → Acerca de esta Mac**, comprueba si aparece un chip de Apple o un procesador Intel. Descarga la edición correspondiente de Docker Desktop y revisa los requisitos de tu versión de macOS. [Descarga de Docker Desktop para Mac](https://docs.docker.com/desktop/setup/install/mac-install/)
2. Abre el archivo `.dmg`, arrastra **Docker** a **Aplicaciones** y ábrelo desde allí. Completa la configuración inicial y espera a que indique que está en ejecución.
3. Pulsa **⌘ + Espacio**, escribe **Terminal** y pulsa **Enter**. Continúa con el paso 2 de la guía.

### Ubuntu 24.04 LTS

En una instalación nueva de Ubuntu, abre **Terminal** con **Ctrl + Alt + T**. Ejecuta estas líneas para instalar Docker y los complementos que construyen e inician el proyecto. Si `sudo` pide una contraseña, escribe la de tu cuenta de Ubuntu y pulsa **Enter**. Los caracteres quedan ocultos. [Paquetes de Docker en Ubuntu 24.04](https://packages.ubuntu.com/search?keywords=docker&suite=noble)

```bash
sudo apt update
sudo apt install docker.io docker-buildx docker-compose-v2
sudo systemctl enable --now docker
```

En Ubuntu, antepone `sudo` a cada comando que empiece con `docker` en los siguientes pasos. Por ejemplo, escribe `sudo docker compose version`. Para otra distribución de Linux, elige las instrucciones de tu distribución e instala Docker Engine con el complemento Compose. [Instalación oficial por distribución](https://docs.docker.com/engine/install/)

## 2. Comprueba que Docker funciona

```text
docker compose version
docker info
```

El primer comando debe mostrar la versión de Compose. En el segundo busca el apartado **Server** con la versión del motor. Si aparece un error de conexión, abre Docker Desktop y espera a que termine de arrancar. En Ubuntu, comprueba que usaste `sudo` y que ejecutaste el último comando del paso 1.

## 3. Descarga el proyecto y abre su carpeta

1. Abre el [repositorio Carwash_Proyecto_final](https://github.com/X-Jeff-12/Carwash_Proyecto_final). Pulsa el botón verde **Code** y luego **Download ZIP**.
2. Extrae el ZIP en una carpeta que quieras conservar. En Windows haz clic derecho en el ZIP y elige **Extraer todo**. En macOS haz doble clic. En Ubuntu usa **Extraer aquí**. Abre la carpeta extraída y entra en las subcarpetas que sea necesario hasta ver **compose.yaml**, **artisan** y **README.md** juntos.
3. **Windows:** en esa carpeta, haz clic en la barra de direcciones del Explorador, escribe `powershell` y pulsa **Enter**. **macOS o Ubuntu:** en la terminal escribe `cd` seguido de un espacio, arrastra la carpeta que contiene `compose.yaml` a la ventana y pulsa **Enter**.
4. Escribe `ls` y pulsa **Enter**. Si en la lista aparecen `compose.yaml` y `artisan`, ya estás en el lugar correcto. Ejecuta ahí los comandos restantes.

## 4. Prepara la configuración y arranca el sistema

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

## 5. Prepara los datos y crea tu cuenta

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

## 6. Entra y comprueba la instalación

1. En la misma computadora, abre tu navegador y entra a [Car Wash Hernández en localhost](http://localhost:8090). `localhost` significa «esta computadora».
2. Escribe **admin@carwash.local** en **Correo electrónico** y la contraseña que elegiste en el paso 5. Pulsa **Iniciar sesión**.
3. Si aparece **Panel de control** con los indicadores del período, la instalación está lista. Abre **Ayuda** en el menú para consultar cómo usar el sistema.

## 7. Cierra el sistema y vuelve a usarlo otro día

Para apagar los servicios y conservar la base de datos, abre la terminal en la misma carpeta del paso 3 y ejecuta:

```text
docker compose stop
```

Para volver a entrar, inicia Docker, abre la terminal en esa misma carpeta y ejecuta:

```text
docker compose up -d
```

Vuelve a [abrir el sistema](http://localhost:8090) con tu cuenta. La clave, los datos y el usuario se preparan una sola vez. Conserva la carpeta del proyecto y los volúmenes de Docker. **La opción `down -v` elimina los volúmenes, incluida la base de datos.**

## Si algo falla

| Lo que ves | Qué hacer |
| --- | --- |
| La terminal no reconoce `docker` | Termina la instalación del paso 1 y abre una terminal nueva. Repite el paso 2. |
| `no configuration file provided` o no aparece `.env.example` | Vuelve a la carpeta extraída en el paso 3. En Windows usa `dir -Force` y en macOS/Linux `ls -a` para ver también los archivos que empiezan con punto. |
| `port is already allocated` o `address already in use` | El número del error indica un puerto ocupado. En `compose.yaml`, cambia solo el número a la izquierda para ese servicio. Por ejemplo, sustituye `"8090:80"` por `"8091:80"`, cambia en `.env` la línea a `APP_URL=http://localhost:8091`, guarda ambos archivos y repite `docker compose up -d`. En este ejemplo la nueva dirección es `http://localhost:8091`. |
| El navegador no abre la página | Revisa que usas `http://localhost:8090` o el puerto que elegiste. Ejecuta `docker compose ps -a`. Si un servicio aparece detenido, ejecuta `docker compose up -d`. Para ver el motivo de un fallo, usa `docker compose logs --tail=50 app postgres`. |
| Falta la clave de la aplicación o una tabla | En una instalación nueva, verifica que exista `.env` y completa los dos primeros comandos del paso 5 en orden. Si retomaste una instalación anterior, comprueba primero que estás en su carpeta y que conserva su `.env` original. |
| Aparece «Correo o contraseña incorrectos» | Usa el correo del paso 5. Si olvidaste la contraseña de tu instalación local, repite el comando `sic:usuario` completo de ese paso con el mismo correo, selecciona el rol y escribe una nueva contraseña. |
