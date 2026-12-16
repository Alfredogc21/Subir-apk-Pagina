# Gestor de APK

Aplicación Laravel para subir archivos APK a una carpeta privada y descargarlos cuando se necesiten. El acceso se protege
con una única contraseña definida en `.env` y no usa base de datos.

## Requisitos

- PHP 8.2 o superior con las extensiones `zip` y `fileinfo`
- Composer
- Node.js y npm

## Instalación

```bash
composer setup
```

`composer setup` instala dependencias, crea `.env`, genera la clave de la aplicación y compila los assets. Después se
define la contraseña de acceso en `.env`:

```dotenv
APP_PASSWORD=una-contraseña-larga-y-dificil-de-adivinar
```

Si la contraseña contiene espacios, `#`, `$` o comillas, debe escribirse entre comillas simples.

## Uso

```bash
php artisan serve
```

Al abrir la URL indicada aparece una página que pide la contraseña. Una vez dentro se sube un `.apk`, se descarga
cualquiera de los ya subidos y se cierra la sesión con el botón **Salir**.

## Contraseña de acceso

- Es una sola, la de `APP_PASSWORD`. Para cambiarla basta con editar `.env`; las sesiones abiertas dejan de ser válidas
  porque la sesión guarda una huella derivada de la contraseña y de `APP_KEY`. Si se usó `php artisan config:cache`, hay
  que volver a ejecutarlo.
- Si `APP_PASSWORD` está vacía o no existe, nadie puede entrar y la página responde 503.
- La sesión termina al cerrar el navegador, tras 120 minutos (`SESSION_LIFETIME`) o con **Salir**.
- La contraseña debe ser larga (16 caracteres o más). Un PIN numérico corto puede adivinarse repartiendo intentos entre
  muchas direcciones IP, porque el bloqueo es por IP.

## Protección contra fuerza bruta

- Tras 3 intentos fallidos desde una misma IP se bloquea el acceso durante 10 minutos.
- Cada fallo informa cuántos intentos quedan y el bloqueo muestra el tiempo restante.
- Durante el bloqueo no se acepta ni la contraseña correcta.
- Los fallos se reinician al acertar o 10 minutos después del último fallo.
- La contraseña se compara en tiempo constante.
- Los intentos de una misma IP se procesan uno a uno con un candado de caché, de modo que enviar peticiones en paralelo
  no permite superar el límite.
- Detrás de un proxy inverso hay que configurar los proxies de confianza de Laravel; de lo contrario todos los
  visitantes comparten la IP del proxy.
- El estado del bloqueo vive en la caché de archivos: `php artisan cache:clear` lo elimina.

## Almacenamiento

Los APK se guardan únicamente en `storage/app/private/apks`, fuera de `public/`, con el nombre
`<nombre>-<AAAAMMDD>-<HHMMSS>.apk`. La carpeta puede cambiarse con la variable `APK_STORAGE_PATH` (ruta absoluta).
Los archivos solo se descargan a través de la aplicación, con la sesión iniciada.

## Límites de subida

- `APK_MAX_SIZE_KB`: tamaño máximo por archivo (por defecto 400 MB).
- PHP aplica sus propios límites: `upload_max_filesize` y `post_max_size` deben ser iguales o mayores que el tamaño de
  los APK. No se configuran en `.env`: ese archivo lo lee Laravel, y PHP aplica estos límites antes de que Laravel
  arranque.
- En XAMPP vienen en 40M; se modifican en `php.ini` y requieren reiniciar Apache. Para conexiones lentas, considerar
  también `max_input_time`.
- En hosting compartido con cPanel (PHP-FPM o CGI) los toma `public/.user.ini`, que viene en el proyecto con 400M y
  410M. Debe estar en la carpeta del `index.php` del servidor y los cambios tardan hasta 5 minutos en aplicarse. En
  HostGator el máximo es 512M para `upload_max_filesize` y 516M para `post_max_size`.

## Variables de entorno

| Variable                  | Por defecto                | Descripción                                           |
| ------------------------- | -------------------------- | ----------------------------------------------------- |
| `APP_PASSWORD`            | (vacía)                    | Contraseña de acceso. Sin ella nadie puede entrar     |
| `APP_NAME`                | `Gestor de APK`            | Título de la página                                   |
| `APP_TIMEZONE`            | `America/Bogota`           | Zona horaria de las fechas y de los nombres           |
| `APK_STORAGE_PATH`        | `storage/app/private/apks` | Carpeta de los APK (ruta absoluta)                    |
| `APK_MAX_SIZE_KB`         | `409600` (400 MB)          | Tamaño máximo por archivo                             |
| `SESSION_DRIVER`          | `file`                     | Las sesiones se guardan en archivos                   |
| `SESSION_EXPIRE_ON_CLOSE` | `true`                     | La sesión termina al cerrar el navegador              |
| `CACHE_STORE`             | `file`                     | La caché (bloqueos incluidos) se guarda en archivos   |

Si `APP_TIMEZONE` no está definida se usa UTC. Los APK ya subidos conservan en su nombre la hora con la que se guardaron;
la fecha mostrada en el listado siempre se calcula con la zona horaria vigente.

## Seguridad

- En producción usar HTTPS y `SESSION_SECURE_COOKIE=true`; la cookie de sesión ya es `HttpOnly` y `SameSite=Lax`.
- El identificador de sesión se regenera al entrar y se invalida al salir.
- El servidor web debe apuntar únicamente al directorio `public/`.
- Cada archivo se valida: extensión `.apk`, contenedor ZIP con `AndroidManifest.xml` y tamaño máximo.
- Los nombres se normalizan al guardar y solo se sirven archivos con ese formato.
- Las respuestas del grupo `web` incluyen `X-Content-Type-Options`, `X-Frame-Options` y `Referrer-Policy`.
- En producción usar `APP_DEBUG=false`.

## Qué incluye el proyecto

### Funcionalidad

- **Acceso**: página de contraseña, bloqueo por intentos fallidos y botón para salir.
- **Subir**: formulario con un único campo de archivo. Al guardar se redirige al listado con un aviso de confirmación.
- **Listar**: los APK de la carpeta del más reciente al más antiguo, con nombre, tamaño y fecha. Por defecto se muestran
  los 5 últimos; un selector junto al título permite ver los 10 últimos o todos. Con 10 o todos la lista tiene su propia
  barra de desplazamiento, de modo que la página no crece sin límite.
- **Descargar**: cada APK se descarga como adjunto con el tipo `application/vnd.android.package-archive`.
- **Subidas demasiado grandes**: si la petición supera `post_max_size` se muestra una página 413 con el límite del
  servidor, en lugar del error genérico de PHP.

### Flujo de acceso

1. Toda ruta del gestor pasa por `RequirePassword`. Sin sesión válida se redirige a `/login` y se recuerda la página
   pedida.
2. `AccessController` valida el formulario y delega en `AccessGate`.
3. `AccessGate` serializa los intentos de la IP con `LoginThrottle`, rechaza si hay bloqueo, compara la contraseña y
   registra el fallo o el acierto.
4. Si acierta, se regenera la sesión y se guarda la huella de la contraseña; si falla, se informa de los intentos que
   quedan.

### Flujo de una subida

1. `ValidatePostSize` (global) rechaza con 413 las peticiones que superan `post_max_size`.
2. El grupo `web` aplica sesión, CSRF y `SecurityHeaders`.
3. `RequirePassword` comprueba la sesión.
4. `StoreApkRequest` valida el archivo: obligatorio, extensión `.apk`, tamaño máximo y `ValidApk` (contenedor ZIP con
   `AndroidManifest.xml` en la raíz).
5. `ApkStorage::store` normaliza el nombre y guarda el archivo en el disco `apks`.

### Reglas de nombres

El nombre original se convierte a minúsculas, números y guiones (máximo 80 caracteres; si queda vacío se usa `app`) y se
le añade la fecha y hora de la subida: `Mi App_v1.2.apk` pasa a `mi-app-v12-20261122-143005.apk`. El mismo patrón
(`ApkStorage::FILENAME_PATTERN`) filtra el listado, restringe la ruta de descarga y valida la existencia del archivo, de
modo que nunca se sirve un nombre fuera de ese formato.

### Interfaz

- CSS plano siguiendo BEM (`page`, `card`, `field`, `alert`, `button`, `apks`), mobile-first y con modo claro/oscuro
  según `prefers-color-scheme`.
- Un script (`upload-form.js`) sube el archivo con `XMLHttpRequest` y muestra junto al botón el avance real
  (`Subiendo 45% · 12,3 MB de 27,1 MB · 2,1 MB/s · 0:06`); cuando el archivo ya llegó, indica que el servidor lo está
  validando y guardando, y el contador de tiempo sigue corriendo para saber que no se ha trabado. `download-link.js`
  hace lo mismo al descargar (`Descargando …`) con `fetch` y entrega el archivo al terminar; si algo falla (sesión
  vencida, 404) vuelve a la descarga normal del enlace. `transfer.js` formatea y pinta el contador. Otro script
  (`auto-submit.js`) envía el selector de cantidad al cambiarlo; sin JavaScript aparece un botón **Ver**, la subida
  funciona como un formulario normal y la descarga como un enlace normal.
- Para la subida con XHR, `ApkController::store` y la página 413 responden en JSON cuando la petición lo pide
  (`Accept: application/json`); los errores de validación llegan como 422.
- La descarga con progreso mantiene el archivo en memoria del navegador hasta terminar, por lo que conviene para APK de
  tamaño normal.
- La cantidad se filtra en el servidor (`?limit=5|10|all`), por lo que solo se renderiza lo que se muestra. Cualquier
  valor distinto vuelve a 5.
- Etiquetas, `role="alert"`/`role="status"` y `aria-invalid` en los mensajes y campos.

## Decisiones técnicas

- **Sin base de datos**: la carpeta de APK es la fuente de verdad y las sesiones y la caché usan archivos. No hay
  usuarios ni migraciones en juego; el modelo `User` y las migraciones de la plantilla de Laravel quedan sin uso.
- **Contraseña única en `.env`**: sin registro, recuperación ni cuentas. La sesión no guarda la contraseña sino una
  huella HMAC, de modo que cambiarla en `.env` invalida las sesiones abiertas.
- **Bloqueo por IP con candado**: el contador y el bloqueo viven en caché y cada intento se ejecuta dentro de un candado,
  porque un contador sin candado se puede evadir con peticiones simultáneas. El bloqueo dura 10 minutos desde el tercer
  fallo, no desde el primero.
- **Disco `apks` de Laravel**: toda la E/S pasa por el sistema de archivos de Laravel con `throw => true`, de modo que un
  fallo de escritura es una excepción y no un `false` silencioso. Cambiar a otro almacenamiento solo requiere ajustar el
  disco.
- **Validación por contenido**: la extensión del cliente no es suficiente; `ValidApk` comprueba que el archivo sea un ZIP
  con `AndroidManifest.xml`. No descomprime nada.
- **Tamaño legible sin `intl`**: `StoredApk::humanSize()` formatea a mano porque `Number::fileSize` requiere la extensión
  `intl`, que no viene activada en XAMPP.
- **Responsabilidades separadas**: los controladores solo orquestan; el acceso vive en `AccessGate` y `LoginThrottle`, el
  almacenamiento en `ApkStorage`, la validación en `LoginRequest`, `StoreApkRequest` y `ValidApk`, y la presentación en
  las vistas.

## Cambios respecto a la plantilla de Laravel

**Agregado**

- Acceso: `AccessController`, `AccessGate`, `LoginThrottle`, `AccessAttempt`, `RequirePassword` y `LoginRequest`.
- APK: `ApkController`, `StoreApkRequest`, `ValidApk`, `ApkStorage`, `StoredApk` y `ApkListLimit`.
- HTTP: `SecurityHeaders` y la página 413.
- Configuración: `config/apk.php`, el disco `apks` en `config/filesystems.php` y `public/.user.ini` con los límites de
  subida de PHP para cPanel.
- Interfaz: layout `x-layouts.app`, vistas `access/login`, `apks/index` y `errors/413`, `upload-form.js`, `download-link.js`, `transfer.js`, `auto-submit.js`
  y los estilos BEM.
- Pruebas: ver la sección siguiente.

**Modificado**

- `bootstrap/app.php`: registra `SecurityHeaders` en el grupo `web` y renderiza la página 413.
- `routes/web.php`: rutas de acceso y rutas del gestor protegidas con `RequirePassword`.
- `config/app.php`: la zona horaria se lee de `APP_TIMEZONE`.
- `composer.json` y `composer.lock`: se declara `ext-zip` y el script `setup` ya no migra una base de datos.
- `package.json` y `vite.config.js`: se retiran Tailwind y axios, que ya no se usan.
- `resources/css/app.css` y `resources/js/app.js`: reemplazados por los estilos y el script del gestor.
- `.env.example`: `APP_NAME`, `APP_TIMEZONE`, `APP_PASSWORD`, sesión y caché en archivos, cierre de sesión al cerrar el
  navegador y las variables `APK_*`.
- `README.md`: documentación del proyecto en lugar del texto genérico de Laravel.

**Eliminado**

- `resources/views/welcome.blade.php`, `resources/js/bootstrap.js` y `tests/Feature/ExampleTest.php`, reemplazados por
  los archivos del gestor.

## Pruebas

```bash
composer test
```

| Archivo                                | Cubre                                                                                                                                                                                            |
| -------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `tests/Feature/ApkAccessTest.php`      | Redirección al login, contraseña correcta e incorrecta, intentos restantes, bloqueo de 10 minutos y su expiración, bloqueo por IP, cambio de contraseña, acceso sin configurar, salida y cabeceras |
| `tests/Feature/ApkUploadTest.php`      | Guardado y nombre normalizado, extensión, ZIP, manifiesto, tamaño máximo, respuesta 413 y respuestas JSON (éxito, validación y 413) de la subida con progreso                                    |
| `tests/Feature/ApkListingTest.php`     | Estado vacío, orden, tamaño, fecha en la zona horaria configurada, límite de 5, 10 y todos, valores inválidos, selector, enlace de descarga e ignorar archivos ajenos                            |
| `tests/Feature/ApkDownloadTest.php`    | Descarga como adjunto, 404 y rechazo de nombres fuera del formato (incluido `../`)                                                                                                               |
| `tests/Unit/StoredApkTest.php`         | Formato del tamaño en B, KB, MB y GB                                                                                                                                                             |

Los helpers compartidos están en `tests/Concerns/InteractsWithApks.php` (disco simulado, Vite desactivado, inicio de
sesión y generación de APK de prueba).

## Estructura final del proyecto

```text
.
├── app/
│   ├── Enums/
│   │   └── ApkListLimit.php            # 5, 10 o todos
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AccessController.php    # login y salida
│   │   │   ├── ApkController.php       # index, store y download
│   │   │   └── Controller.php
│   │   ├── Middleware/
│   │   │   ├── RequirePassword.php     # exige la sesión iniciada
│   │   │   └── SecurityHeaders.php
│   │   └── Requests/
│   │       ├── LoginRequest.php
│   │       └── StoreApkRequest.php
│   ├── Models/
│   │   └── User.php                    # plantilla, sin uso
│   ├── Providers/
│   │   └── AppServiceProvider.php
│   ├── Rules/
│   │   └── ValidApk.php
│   └── Services/
│       ├── AccessAttempt.php           # resultado de un intento de acceso
│       ├── AccessGate.php              # contraseña y sesión
│       ├── ApkStorage.php              # guardar, listar los más recientes y descargar
│       ├── LoginThrottle.php           # intentos, bloqueo y candado
│       └── StoredApk.php               # datos de un APK guardado
├── bootstrap/
│   └── app.php                         # middleware y página 413
├── config/
│   ├── apk.php                         # tamaño máximo y contraseña
│   ├── app.php
│   ├── filesystems.php                 # disco apks
│   └── ...
├── database/                           # plantilla, sin uso
├── public/
│   └── .user.ini                       # límites de subida de PHP en cPanel
├── resources/
│   ├── css/app.css                     # estilos BEM
│   ├── js/
│   │   ├── app.js
│   │   ├── auto-submit.js
│   │   ├── download-link.js            # descarga con progreso
│   │   ├── transfer.js                 # contador de bytes, velocidad y tiempo
│   │   └── upload-form.js              # subida con progreso
│   └── views/
│       ├── access/login.blade.php
│       ├── apks/index.blade.php
│       ├── components/layouts/app.blade.php
│       └── errors/413.blade.php
├── routes/
│   ├── console.php
│   └── web.php
├── storage/
│   └── app/private/apks/               # carpeta de los APK (se crea al primer uso)
└── tests/
    ├── Concerns/InteractsWithApks.php
    ├── Feature/
    │   ├── ApkAccessTest.php
    │   ├── ApkDownloadTest.php
    │   ├── ApkListingTest.php
    │   └── ApkUploadTest.php
    └── Unit/
        ├── ExampleTest.php
        └── StoredApkTest.php
```
