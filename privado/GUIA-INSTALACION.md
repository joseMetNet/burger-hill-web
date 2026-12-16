# Burger Hill — Instalación en BanaHosting (página + panel administrativo)

Tiempo estimado: 30 a 45 minutos. Todo se hace desde **cPanel**.

El zip trae:

- `public_html/`: la página web, el panel (`/admin`) y los registros de reservas y opiniones (`/api`).
- `bh-config.php`: el archivo de configuración con las claves. **No va dentro de public_html.**
- Esta guía.

## Qué hace el panel

- Cada vez que alguien toca **Reservar por WhatsApp** en la página, además de abrir WhatsApp como siempre, la reserva queda guardada en la base de datos. **Enviar mi opinión** ya no abre WhatsApp: la opinión se guarda en la base y el cliente ve un mensaje de confirmación en la página. En ambos casos llega un correo de aviso (sección `correo` de `bh-config.php`). La reserva lleva un **código web** (ej. `#R7K2Q9`) que también aparece en el mensaje de WhatsApp, para ubicarla fácil.
- **https://burger-hill.com/admin/** pide usuario y contraseña. Hay dos roles:
  - **Super administrador**: ve Reseñas (histórico y dashboard), Reservas (histórico y dashboard), Google Analytics y Usuarios.
  - **Operario de tienda**: solo ve las reservas (hoy, próximas y pasadas) y les cambia el estado. Se le puede limitar a una sede.

## 1. Versión de PHP

cPanel → **MultiPHP Manager** (o «Select PHP Version») → elija **PHP 8.1 o superior** (ideal 8.2 / 8.3) para el dominio.
Verifique que estén activas las extensiones **pdo_mysql**, **curl**, **openssl** y **mbstring** (normalmente vienen activas).

## 2. Base de datos

cPanel → **Bases de datos MySQL**:

1. Cree una base de datos llamada `burgerhill` (cPanel le pone un prefijo, por ejemplo `usuario_burgerhill`).
2. Cree un usuario, por ejemplo `burgerhill`, con una contraseña larga (use el generador). Queda como `usuario_burgerhill`.
3. En «Agregar usuario a la base de datos», una el usuario con la base y marque **TODOS LOS PRIVILEGIOS**.

No hay que importar nada: el panel crea las tablas solo la primera vez.

## 3. Archivo de configuración

1. Abra `bh-config.php` con el Bloc de notas y complete `db`: nombre de la base, usuario y contraseña del paso 2 (con el prefijo).
2. `clave_instalacion` ya trae una frase segura. Guárdela; la necesita en el paso 5.
3. cPanel → **Administrador de archivos** → suba `bh-config.php` a la **carpeta de inicio** (la que contiene `public_html`, ej. `/home/usuario/`). **No** lo suba dentro de `public_html`.

## 4. Subir la página

1. Administrador de archivos → `public_html`. Si hay un sitio anterior, comprímalo, descargue la copia y bórrelo (no toque `cgi-bin` ni `.well-known`).
2. Suba el zip, extráigalo y mueva **todo el contenido** de la carpeta `public_html` del zip a su `public_html` (incluido `.htaccess`; active «Mostrar archivos ocultos» en Configuración).
3. Abra https://burger-hill.com. Si no aparece el candado: cPanel → **SSL/TLS Status** → «Run AutoSSL». El panel solo debe usarse con el candado (https).

## 5. Crear el super administrador

1. Abra **https://burger-hill.com/admin/**. La primera vez lo lleva a «Crear el super administrador».
2. Escriba la `clave_instalacion`, su nombre, un usuario y una contraseña de al menos 10 caracteres con letras y números.
3. Listo. En **Usuarios** cree los operarios de cada sede (rol «Operario de tienda» y la sede que les corresponde).

## 6. Prueba completa

1. En la página, haga una reserva y toque **Reservar por WhatsApp**. En el panel → Reservas debe aparecer con el mismo código del mensaje.
2. En el Buzón del parche califique y toque **Enviar mi opinión**. Debe aparecer en Reseñas.
3. Marque la reserva de prueba como **Cancelada** para que no cuente en el dashboard.

## 7. Seguridad que ya trae

- Contraseñas guardadas cifradas (bcrypt). Mínimo 10 caracteres con letras y números.
- Bloqueo de 15 minutos tras 5 intentos fallidos desde el mismo equipo, y tras 8 con el mismo usuario.
- La sesión se cierra sola tras 1 hora sin uso y siempre a las 12 horas. Cambiar la contraseña, el rol o desactivar a alguien cierra sus sesiones abiertas.
- Protección contra formularios falsos (CSRF), cookies seguras, el panel no aparece en Google y la carpeta `privado` no se puede abrir desde la web.
- En **Usuarios** se ve el registro de los últimos ingresos, exitosos y fallidos.

## 8. Google Analytics (opcional, gratis)

**a) Que la página mida.** En Google Analytics cree una propiedad para la página y un flujo web. Ya está hecho: `public_html/js/analytics.js` carga la etiqueta de Google `GTM-NZQ8WBKR` (línea `var TAG_ID`). Si algún día cambia, se reemplaza ahí (sirve un GTM-… o un G-…). La página ya envía estos eventos: pedir_domicilio, reserva_enviada, opinion_enviada, contact, click_instagram, patrocinador y video_play.

**b) Que el panel muestre las cifras.**

1. Entre a https://console.cloud.google.com con la misma cuenta de Google de Analytics. Cree un proyecto (ej. «Burger Hill Panel»).
2. Menú → **APIs y servicios** → **Biblioteca** → busque **Google Analytics Data API** → **Habilitar**.
3. **APIs y servicios** → **Credenciales** → **Crear credenciales** → **Cuenta de servicio** (nombre: `panel-burgerhill`) → Listo.
4. Abra la cuenta de servicio → pestaña **Claves** → **Agregar clave** → **JSON**. Se descarga un archivo.
5. Renómbrelo `bh-ga4.json` y súbalo a la **carpeta de inicio** de cPanel (junto a `bh-config.php`, fuera de `public_html`).
6. Copie el correo de la cuenta de servicio (termina en `iam.gserviceaccount.com`).
7. En Google Analytics → **Administrar** → **Gestión del acceso a la propiedad** → **+** → pegue ese correo con el rol **Lector**.
8. En Analytics → Administrar → **Detalles de la propiedad**, copie el **ID DE LA PROPIEDAD** (solo números, ej. `512345678`; no es el G-…).
9. En `bh-config.php`, sección `ga4`: ponga ese número en `property_id` y en `credenciales` la ruta completa del JSON (ej. `/home/usuario/bh-ga4.json`).
10. Entre al panel → **Google Analytics**. Las cifras se actualizan cada hora; los primeros datos aparecen 24 a 48 horas después de activar la medición.

## Problemas frecuentes

- **«Falta el archivo de configuración bh-config.php»**: el archivo no está en la carpeta de inicio o tiene otro nombre.
- **Error de conexión a la base**: revise nombre, usuario y contraseña con el prefijo de cPanel, y que el usuario tenga todos los privilegios.
- **Olvidé la contraseña del único super administrador**: en phpMyAdmin vacíe la tabla `usuarios` (no borra reservas ni reseñas) y repita el paso 5.
