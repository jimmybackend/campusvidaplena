# Actualizar Campus Vida Plena en la EC2

El despliegue usa Amazon Linux 2023 y el Nginx que ya atiende campusvidaplena.com.mx con Certbot. Ejecuta los comandos de Git y Composer como el usuario que clonó el repositorio.

## 1. Preparar la base EDU

Usa una base MySQL 8 con las tablas del dump `adbbmis1_edu.sql`. Si la base ya existe, haz un respaldo y aplica únicamente la migración del Campus. Para una instalación nueva, copia el dump a la EC2 por un canal privado e impórtalo en una base vacía. Ajusta la ruta al lugar donde guardaste tu archivo.

```bash
mysql -u root -p -e 'CREATE DATABASE adbbmis1_edu CHARACTER SET utf8mb4;'
mysql -u root -p adbbmis1_edu < ~/adbbmis1_edu.sql
```

En MySQL, identifica la escuela activa en el catálogo. El dump del proyecto contiene la estructura. Si el Campus todavía no tiene fila en la base que vas a usar, registra su ficha antes del despliegue.

```sql
SELECT id, name, website, school_status FROM Schools ORDER BY id;
```

Solo si falta la fila del Campus, puedes darla de alta con los datos mínimos.

```sql
INSERT INTO Schools (name, website, school_status)
VALUES ('Campus Móvil Vida Plena', 'https://campusvidaplena.com.mx/', 'Activo');
SELECT LAST_INSERT_ID() AS school_id;
```

La aplicación usa `Users` y `UserSchools` para las cuentas y el vínculo con la escuela. Como `Users.email` carece de índice único en el dump, el portal serializa sus altas por correo y rechaza el acceso ambiguo. Si hay otro sistema que escribe simultáneamente en `Users`, concilia duplicados y acuerda una restricción de unicidad con el administrador de EDU antes de habilitar el alta pública en ambos sistemas.

## 2. Actualizar el repositorio y preparar PHP

En la EC2, revisa primero si ya hay PHP-FPM para otros dominios.

```bash
cd /var/www/campusvidaplena
git switch main
git fetch origin main

php -v
rpm -qa 'php*-fpm'
```

Si esta EC2 aún carece de PHP, instala los paquetes. Si ya usa PHP 8.3 o posterior, usa esa misma versión y confirma que dispone de `pdo_mysql`, `mbstring` y `openssl`.

```bash
sudo dnf install -y php8.3-cli php8.3-fpm php8.3-mysqlnd php8.3-mbstring
php -m | grep -E '^(pdo_mysql|mbstring|openssl)$'
```

Antes de actualizar la copia pública, instala el bloque PHP de Nginx desde la rama descargada.

```bash
sudo install -d -m 0755 /etc/nginx/snippets
git show origin/main:deploy/campus-nginx.inc |
  sudo tee /etc/nginx/snippets/campusvidaplena-php.conf >/dev/null
sudo cp -an /etc/nginx/conf.d/campusvidaplena.conf /etc/nginx/conf.d/campusvidaplena.conf.pre-portal
sudoedit /etc/nginx/conf.d/campusvidaplena.conf
```

Dentro del bloque `server` que escucha en 443 para `campusvidaplena.com.mx` y tiene `root /var/www/campusvidaplena/public;`, añade esta línea junto a `location /`. Conserva las directivas de Certbot y la redirección HTTP.

```nginx
include /etc/nginx/snippets/campusvidaplena-php.conf;
```

```bash
sudo nginx -t &&
  sudo systemctl reload nginx &&
  git pull --ff-only origin main
```

Con [Composer instalado](https://getcomposer.org/download/), descarga las dependencias desde la raíz del repositorio.

```bash
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
```

Ejecuta la migración con el cliente MySQL y un usuario con permisos de DDL. Para una base remota, añade `-h` y los parámetros TLS de tu proveedor. Cambia el nombre de base o usuario si tu instalación usa otros.

```bash
mysql -u root -p adbbmis1_edu < database/campus-auth.sql
mysql -u root -p adbbmis1_edu < database/campus-review.sql
```

Crea un usuario de base exclusivo para el portal y limita sus permisos. Ejemplo para una base en la misma EC2 y una conexión desde localhost. Sustituye la contraseña y el origen de la cuenta por los de tu instalación.

```sql
CREATE USER 'campus_app'@'localhost' IDENTIFIED BY 'REEMPLAZA_POR_UN_SECRETO';
GRANT SELECT, INSERT ON adbbmis1_edu.Users TO 'campus_app'@'localhost';
GRANT SELECT, INSERT ON adbbmis1_edu.UserSchools TO 'campus_app'@'localhost';
GRANT SELECT ON adbbmis1_edu.Schools TO 'campus_app'@'localhost';
GRANT SELECT ON adbbmis1_edu.Programs TO 'campus_app'@'localhost';
GRANT SELECT ON adbbmis1_edu.Classrooms TO 'campus_app'@'localhost';
GRANT SELECT ON adbbmis1_edu.CourseSubjects TO 'campus_app'@'localhost';
GRANT SELECT ON adbbmis1_edu.AssignStudentsToClassroom TO 'campus_app'@'localhost';
GRANT SELECT ON adbbmis1_edu.AssignSubjectToTeachers TO 'campus_app'@'localhost';
GRANT SELECT, INSERT, UPDATE ON adbbmis1_edu.CampusAuthInvitations TO 'campus_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON adbbmis1_edu.CampusAuthRateLimits TO 'campus_app'@'localhost';
GRANT SELECT, INSERT, UPDATE (verified_at, verified_by) ON adbbmis1_edu.CampusAccountReviews TO 'campus_app'@'localhost';
```

## 3. Configurar la escuela y SMTP

Crea la identidad del proceso PHP y una carpeta privada para sus sesiones. El pool empaquetado supone que Nginx usa el usuario `nginx`. Si tu instalación usa otro usuario de Nginx, ajusta el propietario y grupo del socket en el archivo del pool.

```bash
id campusphp >/dev/null 2>&1 ||
  sudo useradd --system --user-group --no-create-home --shell /sbin/nologin campusphp

sudo install -d -m 0750 -o root -g campusphp /etc/campusvidaplena
sudo install -d -m 0700 -o campusphp -g campusphp /var/lib/campusvidaplena/sessions

if ! sudo test -e /etc/campusvidaplena/dbcvp.php; then
  origen=deploy/dbcvp.php.example
  if sudo test -f /etc/campusvidaplena/config.php; then
    origen=/etc/campusvidaplena/config.php
  fi
  sudo install -m 0640 -o root -g campusphp "$origen" /etc/campusvidaplena/dbcvp.php
fi

sudoedit /etc/campusvidaplena/dbcvp.php
```

Completa el DSN, usuario y contraseña para probar el inicio de sesión con una cuenta activa de Alumno, Docente o Administración. El inicio de sesión consulta `Users` sin depender de `school_id`. Configura el ID real para mostrar datos de la escuela y habilitar el registro. Los códigos de confirmación del flujo anterior requieren SMTP. Usa el remitente autorizado por tu proveedor y un puerto con TLS, por ejemplo 587 con STARTTLS. Para una base remota configura TLS con la CA del servidor MySQL y restringe las conexiones al origen autorizado. El archivo real vive en `/etc/campusvidaplena/dbcvp.php`, fuera de `/var/www/campusvidaplena/public` y del repositorio. El grupo `campusphp` tiene permiso de lectura y solo root puede editarlo. Las instalaciones anteriores pueden seguir leyendo `/etc/campusvidaplena/config.php` hasta copiar su configuración al nuevo nombre.

El servicio SMTP debe permitir enviar al correo de destino. Si usas Amazon SES en entorno aislado, verifica el remitente y el destinatario de pruebas o solicita acceso a producción si necesitas finalizar confirmaciones anteriores.

## 4. Activar PHP-FPM y probar el acceso

```bash
sudo install -m 0644 deploy/campus-php-fpm.conf /etc/php-fpm.d/campusvidaplena.conf
sudo php-fpm -t &&
  sudo systemctl enable --now php-fpm &&
  sudo systemctl reload php-fpm

curl -fsS https://campusvidaplena.com.mx/campus.php?vista=token
```

La respuesta JSON con una clave `csrf` confirma que Nginx está ejecutando PHP. Desde el navegador registra un alumno y confirma que abre su panel provisional. Luego inicia sesión como administrador y verifica la cuenta desde la lista de revisiones.

## Comprobar el estado del acceso

Abre [Estado del acceso](https://campusvidaplena.com.mx/campus.php?vista=estado) para comprobar PHP, la conexión PDO y la lectura de las tablas del inicio de sesión.

| Resultado | Qué revisar |
| --- | --- |
| Nginx devuelve 502 | El servicio PHP-FPM y el socket del pool de Campus. |
| MySQL indica «Sin conexión» | El DSN, las credenciales de MySQL, la CA y la autorización de la IP de la EC2 en el proveedor. |
| MySQL conecta y la lectura indica «No disponible» | Que la base EDU tenga la tabla de usuarios y la migración `database/campus-auth.sql`, y que se haya aplicado `database/campus-review.sql` y que la cuenta de MySQL pueda leer las tablas de acceso. |
| Las tres comprobaciones están disponibles | La conexión y la lectura funcionan. Si persiste un error al iniciar sesión, revisa los permisos de escritura de la tabla de límites y la cuenta de EDU. |

## Base local nueva en la EC2

La EC2 ya cuenta con MariaDB 10.11. Usa el servidor existente por socket.

Con el usuario de sistema `campusphp` del pool creado, ejecuta el instalador desde la raíz de un checkout revisado. Incluye la base local, autenticación, revisión, ajustes de catálogo, Tutor 001–003 y permisos locales. Usa el cliente mariadb y sudo para el acceso administrativo por socket. Para una base existente, verifica primero el destino, la compatibilidad de tablas y el respaldo restaurable. No ejecutar desde PHP-FPM.

```bash
bash deploy/campus-install --apply
```

Para revisar el SQL sin conectarse usa `bash deploy/campus-install --sql`. La ejecución es explícita y repetible. Git clone, Composer y el panel web no ejecutan DDL. Si el actualizador muestra mantenimiento por SQL, verificar el nuevo checkout y usar el instalador en una ventana autorizada antes de habilitar las funciones. No se sustituye el archivo privado ni se activa IA. Ver [operación y reversión de F2](../docs/TutorIA_Fase_2.md).

La base inicial se obtiene del esquema EDU y lleva la ficha de Campus con el ID 1000. Las cuentas y datos académicos de HostGator requieren una importación aparte si los quieres conservar en la EC2.

En `/etc/campusvidaplena/dbcvp.php` usa estas claves para la opción MariaDB por socket. Sustituye la ruta de ejemplo por la que devolvió `SELECT @@socket` y verifica que la fila 1000 corresponde al Campus activo. Conserva los ajustes SMTP existentes.

```php
'db_dsn' => 'mysql:unix_socket=/var/lib/mysql/mysql.sock;dbname=vidaplena;charset=utf8mb4',
'db_user' => 'campusphp',
'db_password' => '',
'db_ca' => null,
'school_id' => 1000,
```

Crea el primer administrador con la identidad del pool, desde una sesión SSH interactiva.

```bash
sudo -u campusphp php scripts/crear-admin-local.php
```

El comando pide correo, nombre, apellidos, género y contraseña. La CURP queda pendiente. Guarda el hash de contraseña y el vínculo a la escuela en una transacción. La cuenta inicial permite iniciar sesión sin SMTP. El registro público también funciona sin SMTP. Las confirmaciones pendientes del flujo anterior siguen utilizando su código y SMTP.

## Actualizaciones desde el panel administrativo

Instala el actualizador una vez desde la EC2. El clon debe pertenecer a `ec2-user` y usar `main` y el remoto de Campus en GitHub. PHP-FPM puede invocar dos operaciones fijas como ese usuario. La contraseña del Campus se comprueba en PHP y queda fuera del comando.

```bash
cd /var/www/campusvidaplena &&
git pull --ff-only origin main &&
sudo install -d -m 0755 /usr/local/libexec &&
sudo install -o root -g root -m 0755 deploy/campus-update /usr/local/libexec/campus-update &&
sudo visudo -cf deploy/campus-update.sudoers &&
sudo install -o root -g root -m 0440 deploy/campus-update.sudoers /etc/sudoers.d/campus-update &&
sudo -u campusphp /usr/bin/sudo -n -u ec2-user -- /usr/local/libexec/campus-update check
```

En el panel, abre **Actualizaciones**, pulsa **Buscar actualizaciones** y compara la revisión instalada con `main`. Si aparece una actualización disponible, confirma con tu contraseña del Campus. Se aplica un avance rápido. El panel informa cuando hay cambios locales, historiales divergentes o cambios en SQL, Composer o la configuración instalada que requieren intervención en la EC2. El archivo de conexión sigue en `/etc/campusvidaplena`.

## Completar el esquema EDU en vidaplena

El archivo `database/campus-edu-schema.sql` contiene las 71 tablas del dump EDU sin registros. Para MariaDB se usa `utf8mb4_unicode_ci` en las definiciones que usaban `utf8mb4_0900_ai_ci`. La importación crea las tablas que faltan y conserva las existentes. El usuario web mantiene los permisos ya definidos.

```bash
cd /var/www/campusvidaplena &&
git pull --ff-only origin main &&
sudo mysql --protocol=socket vidaplena < database/campus-edu-schema.sql &&
sudo mysql --protocol=socket -N vidaplena -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE';"
```

El esquema EDU completo y los módulos de autenticación y verificación suman 74 tablas antes de incluir las diez tablas Tutor u otros módulos.

Antes de aplicar una versión desde el panel, el actualizador comprueba la sintaxis de los PHP modificados. Después consulta la página de estado por HTTPS a través del Nginx local. Si falla esa comprobación, intenta restaurar la revisión anterior con `git reset --keep`, que protege cambios locales incompatibles. El aviso del panel indica el resultado. Si cambia `deploy/campus-update`, instala de nuevo el ejecutable con el comando de arriba tras actualizar desde la terminal.
