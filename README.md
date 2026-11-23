# Gestor de APK

Aplicación Laravel para subir archivos APK a una carpeta dedicada y descargarlos cuando se necesiten.

## Requisitos

- PHP 8.2 o superior con las extensiones `zip`, `fileinfo` y `pdo_sqlite`
- Composer
- Node.js y npm

## Instalación

```bash
composer setup
php artisan apk:user tu@correo.com
```

`composer setup` instala dependencias, crea `.env`, genera la clave, migra la base de datos y compila los assets.
`apk:user` solicita la contraseña (mínimo 12 caracteres) y crea el usuario con acceso. Ejecutarlo de nuevo con el mismo
correo actualiza la contraseña.

## Uso

```bash
php artisan serve
```

Abrir la URL indicada e iniciar sesión con el correo y la contraseña configurados. Desde la página se sube un `.apk` y
se descarga cualquiera de los ya subidos.

## Almacenamiento

Los APK se guardan únicamente en `storage/app/private/apks`, fuera de `public/`, con el nombre
`<nombre>-<AAAAMMDD>-<HHMMSS>.apk`. La carpeta puede cambiarse con la variable `APK_STORAGE_PATH` (ruta absoluta).
Los archivos solo se descargan a través de la aplicación autenticada.

## Límites de subida

- `APK_MAX_SIZE_KB`: tamaño máximo por archivo (por defecto 200 MB).
- PHP aplica sus propios límites: `upload_max_filesize` y `post_max_size` deben ser iguales o mayores que el tamaño de
  los APK. En XAMPP vienen en 40M; se modifican en `php.ini` y requieren reiniciar el servidor. Para conexiones lentas,
  considerar también `max_input_time`.

## Seguridad

- Acceso con HTTP Basic sobre la tabla `users`, limitado a 30 peticiones por minuto. En producción debe usarse HTTPS.
- El servidor web debe apuntar únicamente al directorio `public/`.
- Cada archivo se valida: extensión `.apk`, contenedor ZIP con `AndroidManifest.xml` y tamaño máximo.
- Los nombres se normalizan al guardar y solo se sirven archivos con ese formato.
- En producción usar `APP_DEBUG=false`. La zona horaria de las fechas se define con `APP_TIMEZONE`.

## Variables de entorno

| Variable           | Por defecto                | Descripción                                           |
| ------------------ | -------------------------- | ----------------------------------------------------- |
| `APP_NAME`         | `Gestor de APK`            | Título de la página                                   |
| `APP_TIMEZONE`     | `UTC`                      | Zona horaria de las fechas mostradas y de los nombres |
| `APK_STORAGE_PATH` | `storage/app/private/apks` | Carpeta de los APK (ruta absoluta)                    |
| `APK_MAX_SIZE_KB`  | `204800` (200 MB)          | Tamaño máximo por archivo                             |

## Qué incluye el proyecto

### Funcionalidad

- **Subir**: formulario con un único campo de archivo. Al guardar se redirige al listado con un aviso de confirmación.
- **Listar**: lista de los APK de la carpeta, del más reciente al más antiguo, con nombre, tamaño y fecha.
- **Descargar**: cada APK se descarga como adjunto con el tipo `application/vnd.android.package-archive`.
- **Acceso**: todas las rutas exigen usuario y contraseña (HTTP Basic) y están limitadas a 30 peticiones por minuto.
- **Subidas demasiado grandes**: si la petición supera `post_max_size` se muestra una página 413 con el límite del
  servidor, en lugar del error genérico de PHP.

### Flujo de una subida

1. `ValidatePostSize` (global) rechaza con 413 las peticiones que superan `post_max_size`.
2. El grupo `web` aplica sesión, CSRF y `SecurityHeaders`.
3. `throttle:30,1` y `auth.basic` protegen la ruta.
4. `StoreApkRequest` valida el archivo: obligatorio, extensión `.apk`, tamaño máximo y `ValidApk` (contenedor ZIP con
   `AndroidManifest.xml` en la raíz).
5. `ApkStorage::store` normaliza el nombre y guarda el archivo en el disco `apks`.

### Reglas de nombres

El nombre original se convierte a minúsculas, números y guiones (máximo 80 caracteres; si queda vacío se usa `app`) y se
le añade la fecha y hora de la subida: `Mi App_v1.2.apk` pasa a `mi-app-v12-20261122-143005.apk`. El mismo patrón
(`ApkStorage::FILENAME_PATTERN`) filtra el listado, restringe la ruta de descarga y valida la existencia del archivo, de
modo que nunca se sirve un nombre fuera de ese formato.

### Interfaz

- Una sola página con CSS plano siguiendo BEM (`page`, `upload`, `apks`, `alert`, `button`), mobile-first y con modo
  claro/oscuro según `prefers-color-scheme`.
- Un único script (`upload-form.js`) deshabilita el botón mientras se envía el formulario para evitar subidas dobles.
- Etiquetas, `role="alert"`/`role="status"` y `aria-invalid` en los mensajes y campos.

## Decisiones técnicas

- **Sin base de datos para los APK**: la carpeta dedicada es la fuente de verdad. No hay migraciones ni modelos extra y
  no existe desincronización entre registros y archivos.
- **Disco `apks` de Laravel**: toda la E/S pasa por el sistema de archivos de Laravel con `throw => true`, de modo que un
  fallo de escritura es una excepción y no un `false` silencioso. Cambiar a otro almacenamiento solo requiere ajustar el
  disco.
- **Autenticación del framework**: se usa `auth.basic` sobre la tabla `users` en lugar de código propio, y las
  contraseñas se guardan con el hash de Laravel. El comando `apk:user` evita escribir la contraseña en el historial.
- **Validación por contenido**: la extensión del cliente no es suficiente; `ValidApk` comprueba que el archivo sea un ZIP
  con `AndroidManifest.xml`. No descomprime nada.
- **Tamaño legible sin `intl`**: `StoredApk::humanSize()` formatea a mano porque `Number::fileSize` requiere la extensión
  `intl`, que no viene activada en XAMPP.
- **Responsabilidades separadas**: el controlador solo orquesta; el almacenamiento vive en `ApkStorage`, la validación en
  `StoreApkRequest` y `ValidApk`, y la presentación en las vistas.
- **Sin usuario de ejemplo**: `DatabaseSeeder` no crea cuentas, para que nunca exista un acceso con una contraseña
  conocida.

## Cambios respecto a la plantilla de Laravel

**Agregado**

- Lógica: `ApkController`, `StoreApkRequest`, `ValidApk`, `ApkStorage`, `StoredApk`, `SecurityHeaders` y el comando
  `apk:user`.
- Configuración: `config/apk.php` y el disco `apks` en `config/filesystems.php`.
- Interfaz: layout `x-layouts.app`, vista `apks/index`, vista `errors/413`, `upload-form.js` y los estilos BEM.
- Pruebas: ver la sección siguiente.

**Modificado**

- `bootstrap/app.php`: registra `SecurityHeaders` en el grupo `web` y renderiza la página 413.
- `routes/web.php`: rutas del gestor protegidas con `throttle` y `auth.basic`.
- `config/app.php`: la zona horaria se lee de `APP_TIMEZONE`.
- `composer.json` y `composer.lock`: se declara `ext-zip`.
- `package.json` y `vite.config.js`: se retiran Tailwind y axios, que ya no se usan.
- `resources/css/app.css` y `resources/js/app.js`: reemplazados por los estilos y el script del gestor.
- `database/seeders/DatabaseSeeder.php`: sin usuario de ejemplo.
- `.env.example`: `APP_NAME`, `APP_TIMEZONE` y las variables `APK_*`.
- `README.md`: documentación del proyecto en lugar del texto genérico de Laravel.

**Eliminado**

- `resources/views/welcome.blade.php`, `resources/js/bootstrap.js` y `tests/Feature/ExampleTest.php`, reemplazados por
  los archivos del gestor.

## Pruebas

```bash
composer test
```

| Archivo                                  | Cubre                                                                                     |
| ---------------------------------------- | ----------------------------------------------------------------------------------------- |
| `tests/Feature/ApkAccessTest.php`        | 401 sin credenciales o con credenciales erróneas, acceso válido y cabeceras de seguridad   |
| `tests/Feature/ApkUploadTest.php`        | Guardado y nombre normalizado, extensión, ZIP, manifiesto, tamaño máximo y respuesta 413   |
| `tests/Feature/ApkListingTest.php`       | Estado vacío, orden, tamaño, fecha, enlace de descarga e ignorar archivos ajenos           |
| `tests/Feature/ApkDownloadTest.php`      | Descarga como adjunto, 404 y rechazo de nombres fuera del formato (incluido `../`)         |
| `tests/Feature/CreateAccessUserTest.php` | Alta y actualización de usuario, correo inválido y contraseña corta                       |
| `tests/Unit/StoredApkTest.php`           | Formato del tamaño en B, KB, MB y GB                                                      |

Los helpers compartidos están en `tests/Concerns/InteractsWithApks.php` (disco simulado, Vite desactivado y generación
de APK de prueba).

## Estructura final del proyecto

```text
.
├── app/
│   ├── Console/Commands/
│   │   └── CreateAccessUser.php        # php artisan apk:user
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── ApkController.php       # index, store y download
│   │   │   └── Controller.php
│   │   ├── Middleware/
│   │   │   └── SecurityHeaders.php
│   │   └── Requests/
│   │       └── StoreApkRequest.php
│   ├── Models/
│   │   └── User.php
│   ├── Providers/
│   │   └── AppServiceProvider.php
│   ├── Rules/
│   │   └── ValidApk.php
│   └── Services/
│       ├── ApkStorage.php              # guardar, listar y descargar
│       └── StoredApk.php               # datos de un APK guardado
├── bootstrap/
│   └── app.php                         # middleware y página 413
├── config/
│   ├── apk.php                         # tamaño máximo
│   ├── app.php
│   ├── filesystems.php                 # disco apks
│   └── ...
├── database/
│   ├── factories/UserFactory.php
│   ├── migrations/
│   └── seeders/DatabaseSeeder.php
├── public/
├── resources/
│   ├── css/app.css                     # estilos BEM
│   ├── js/
│   │   ├── app.js
│   │   └── upload-form.js
│   └── views/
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
    │   ├── ApkUploadTest.php
    │   └── CreateAccessUserTest.php
    └── Unit/
        ├── ExampleTest.php
        └── StoredApkTest.php
```
