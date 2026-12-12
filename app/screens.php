<?php
declare(strict_types=1);

require_once __DIR__ . '/admin.php';
require_once __DIR__ . '/catalog.php';

function campusScreen(string $title, callable $content, ?array $admin = null, string $section = 'panel'): void
{
    ?>
<!doctype html>
<html lang="es-MX">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= campusEscape($title) ?> | Campus Vida Plena</title>
  <link rel="stylesheet" href="assets/portal.css">
  <?php if ($admin !== null) { ?>
  <link rel="stylesheet" href="assets/portal-admin.css?v=7">
  <script src="assets/portal-admin.js?v=4" defer></script>
  <?php if (in_array($section, ['escuelas', 'carreras', 'ciclos', 'salones', 'programas', 'academias', 'materias', 'biblioteca', 'contenido'], true)) { ?>
  <script src="assets/portal-catalog.js" defer></script>
  <?php } ?>
  <?php } ?>
</head>
<body class="portal-page">
<?php if ($admin !== null) { ?>
<header class="portal-header campus-admin-header"><?php campusAdminHeader($admin); ?></header>
<div class="campus-admin-layout">
  <aside class="campus-admin-sidebar" id="campus-admin-sidebar"><?php campusAdminLinks($section); ?></aside>
  <button type="button" class="campus-admin-backdrop" aria-label="Cerrar menú administrativo" tabindex="-1"></button>
<?php } else { ?>
<header class="portal-header"><a class="portal-brand" href="./">Campus Móvil <strong>Vida Plena</strong></a></header>
<?php } ?>
<main class="portal-content">
  <h1><?= campusEscape($title) ?></h1>
  <?php $content(); ?>
</main>
<?php if ($admin !== null) { ?></div><?php } ?>
<footer class="portal-footer">
  <a href="mailto:inf@campusvidaplena.com.mx">inf@campusvidaplena.com.mx</a>
</footer>
</body>
</html>
    <?php
}

function campusStatusScreen(): void
{
    $connected = false;
    $tablesAccessible = false;
    try {
        $db = campusDb(3);
        $db->query('SELECT 1')->fetchColumn();
        $connected = true;
        $db->query('SELECT id, firstname, lastname, email, password, role, userstatus FROM Users LIMIT 0');
        $db->query('SELECT bucket, attempts, expires_at FROM CampusAuthRateLimits LIMIT 0');
        $db->query('SELECT user_id, expires_at, verified_at FROM CampusAccountReviews LIMIT 0');
        $tablesAccessible = true;
    } catch (Throwable) {
        // La página pública solo muestra el resultado de cada comprobación.
    }

    header('X-Robots-Tag: noindex, nofollow');
    if (!$tablesAccessible) {
        http_response_code(503);
    }
    campusScreen('Estado del acceso al Campus', static function () use ($connected, $tablesAccessible): void {
        ?>
  <ul>
    <li><strong>PHP</strong> · Disponible</li>
    <li><strong>Conexión a MySQL</strong> · <?= $connected ? 'Disponible' : 'Sin conexión' ?></li>
    <li><strong>Lectura de tablas de inicio de sesión</strong> · <?= $tablesAccessible
        ? 'Disponible'
        : ($connected ? 'No disponible' : 'Sin comprobar') ?></li>
  </ul>
  <?php if ($tablesAccessible) { ?>
    <p>La prueba confirma la conexión y la lectura de tablas. Las credenciales de cada cuenta se validan al iniciar sesión.</p>
  <?php } ?>
  <nav class="portal-panel-links" aria-label="Acceso al Campus">
    <a href="campus.php?vista=estado">Volver a comprobar</a>
    <a href="./#acceso">Iniciar sesión</a>
  </nav>
        <?php
    });
}

function campusCsrfField(): void
{
    ?><input type="hidden" name="csrf" value="<?= campusEscape($_SESSION['csrf']) ?>"><?php
}

function campusConfirmScreen(string $notice = '', bool $error = false): void
{
    campusScreen('Confirma tu correo', static function () use ($notice, $error): void {
        if ($notice !== '') {
            ?><p class="portal-notice" role="<?= $error ? 'alert' : 'status' ?>"><?= campusEscape($notice) ?></p><?php
        }
        $pending = $_SESSION['pending'] ?? null;
        if ($pending === null) {
            ?><p>Regresa a la portada para iniciar tu registro.</p><a href="./">Volver a la portada</a><?php
            return;
        }
        ?>
  <p>Escribe el código de seis dígitos que enviamos a <strong><?= campusEscape($pending['email']) ?></strong>.</p>
  <form class="portal-form" method="post" action="campus.php?vista=confirmar">
    <?php campusCsrfField(); ?>
    <label for="campus-code">Código de verificación</label>
    <input id="campus-code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required autofocus>
    <button type="submit">Validar correo</button>
  </form>
  <form class="portal-secondary" method="post" action="campus.php?vista=reenviar">
    <?php campusCsrfField(); ?>
    <button type="submit">Reenviar código</button>
  </form>
  <a href="./">Volver a la portada</a>
        <?php
    });
}

function campusPanelData(array $user): array
{
    $id = (int) $user['id'];
    if ($user['role'] === 'Administración' && campusSchool() === 0) {
        return ['Cuentas activas del Campus', [], 'Configura el ID de la escuela para consultar sus cuentas.'];
    }

    return match ($user['role']) {
        'Alumno' => [
            'Inscripciones activas',
            campusQuery(
                "SELECT DISTINCT p.name AS Programa, c.grade AS Grado, c.group_abc AS Grupo
                 FROM AssignStudentsToClassroom a JOIN Programs p ON p.id = a.program_id
                 JOIN Classrooms c ON c.id = a.classroom_id
                 JOIN UserSchools us ON us.UserId = a.student_id AND us.SchoolId = p.school_id
                 JOIN Schools s ON s.id = us.SchoolId
                 WHERE a.student_id = ? AND s.id = ? AND s.id > 0
                   AND s.school_status = 'Activo' AND a.estado = 'Activo'
                 ORDER BY p.name, c.grade, c.group_abc LIMIT 100",
                [$id, campusSchool()]
            )->fetchAll(PDO::FETCH_ASSOC),
            'Todavía no tienes inscripciones activas en el Campus.',
        ],
        'Docente' => [
            'Materias asignadas',
            campusQuery(
                "SELECT DISTINCT p.name AS Programa, m.name AS Materia, a.assigned_hours AS Horas
                 FROM AssignSubjectToTeachers a JOIN Programs p ON p.id = a.program_id
                 JOIN CourseSubjects m ON m.id = a.course_id AND m.program_id = p.id
                 JOIN UserSchools us ON us.UserId = a.user_teacher_id AND us.SchoolId = p.school_id
                 JOIN Schools s ON s.id = us.SchoolId
                 WHERE a.user_teacher_id = ? AND s.id = ? AND s.id > 0 AND s.school_status = 'Activo'
                 ORDER BY p.name, m.name LIMIT 100",
                [$id, campusSchool()]
            )->fetchAll(PDO::FETCH_ASSOC),
            'Todavía no tienes materias asignadas en el Campus.',
        ],
        'Administración' => [
            'Cuentas activas del Campus',
            campusQuery(
                "SELECT u.role AS Perfil, COUNT(*) AS Cuentas
                 FROM UserSchools us JOIN Users u ON u.id = us.UserId
                 JOIN Schools s ON s.id = us.SchoolId
                 WHERE us.SchoolId = ? AND s.school_status = 'Activo' AND u.userstatus = 'Activo'
                   AND u.role IN ('Alumno', 'Docente', 'Administración')
                 GROUP BY u.role ORDER BY u.role",
                [campusSchool()]
            )->fetchAll(PDO::FETCH_ASSOC),
            'Todavía no hay cuentas activas.',
        ],
    };
}

function campusReviewsScreen(array $accounts, string $notice, array $admin): void
{
    campusScreen('Verificación de cuentas', static function () use ($accounts, $notice): void {
        ?>
  <?php if ($notice !== '') { ?><p role="status"><?= campusEscape($notice) ?></p><?php } ?>
  <?php if ($accounts === []) { ?>
    <p>Las cuentas del Campus están al día.</p>
  <?php } else { ?>
    <p>Confirma la identidad de cada alumno antes de marcar su cuenta como verificada.</p>
    <div class="portal-table">
      <table>
        <thead><tr><th scope="col">Alumno</th><th scope="col">Vencimiento</th><th scope="col">Acción</th></tr></thead>
        <tbody>
          <?php foreach ($accounts as $account) { ?>
          <tr>
            <td><?= campusEscape($account['firstname'] . ' ' . $account['lastname']) ?><br><?= campusEscape($account['email']) ?></td>
            <td><?= campusEscape(campusReviewDeadline((int) $account['expires_at'])) ?></td>
            <td>
              <form class="portal-secondary" method="post" action="campus.php?vista=aprobar-verificacion">
                <?php campusCsrfField(); ?>
                <input type="hidden" name="user_id" value="<?= (int) $account['id'] ?>">
                <button type="submit">Marcar como verificada</button>
              </form>
            </td>
          </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
  <?php } ?>
  <a href="campus.php?vista=panel">Volver al panel</a>
        <?php
    }, $admin, 'verificaciones');
}

function campusUpdatesScreen(?array $result, string $notice, array $admin, bool $feedback): void
{
    $state = $result['state'] ?? null;
    $messages = [
        'current' => 'El Campus está actualizado.',
        'available' => 'Hay una actualización disponible.',
        'updated' => 'El Campus se actualizó correctamente.',
        'diverged' => 'La rama instalada y GitHub tienen historiales distintos. Revisa la copia de la EC2.',
        'dirty' => 'La copia de la EC2 tiene cambios locales. Revísalos antes de actualizar.',
        'maintenance' => 'Esta versión requiere revisar migraciones, dependencias o archivos de despliegue en la EC2.',
        'busy' => 'Hay otra actualización o consulta en curso.',
        'checkout' => 'No se pudo leer la copia del Campus en la EC2.',
        'branch' => 'La copia de la EC2 debe estar en la rama main.',
        'remote' => 'El repositorio remoto configurado no coincide con el del Campus.',
        'fetch' => 'La EC2 no pudo consultar la rama main en GitHub.',
        'lint' => 'Se canceló la actualización porque falló la revisión de sintaxis PHP.',
        'restored' => 'La versión nueva falló la prueba de acceso. Se restauró la versión anterior.',
        'health' => 'Se instaló la versión, pero la prueba de acceso al Campus falló. Revisa el servicio en la EC2.',
        'merge' => 'No se pudo aplicar la actualización. Revisa la copia de la EC2.',
        'disabled' => 'El actualizador todavía no está habilitado en la EC2.',
    ];
    $message = $notice !== '' ? $notice : ($messages[$state] ?? '');
    $tone = match (true) {
        $notice !== '' => 'error',
        in_array($state, ['updated', 'current'], true) => 'success',
        $state === 'available' => 'info',
        default => 'error',
    };
    $announce = ($feedback || $notice !== '') && $tone !== 'info';

    campusScreen('Actualizaciones', static function () use ($result, $state, $message, $tone, $announce): void {
        ?>
  <?php if ($message !== '') { ?>
    <p class="portal-notice campus-update-notice--<?= $tone ?>" role="<?= $tone === 'error' ? 'alert' : 'status' ?>"<?= $announce ? ' data-campus-update-alert' : '' ?>><?= campusEscape($message) ?></p>
  <?php } ?>
  <?php if (isset($result['installed'], $result['available'])) { ?>
  <dl class="campus-update-versions">
    <dt>Instalada</dt><dd><code><?= campusEscape(substr($result['installed'], 0, 12)) ?></code></dd>
    <dt>En GitHub</dt><dd><code><?= campusEscape(substr($result['available'], 0, 12)) ?></code></dd>
  </dl>
  <?php } ?>
  <form class="portal-secondary" method="post" action="campus.php?vista=comprobar-actualizacion">
    <?php campusCsrfField(); ?>
    <button type="submit">Buscar actualizaciones</button>
  </form>
  <?php if ($state === 'available') { ?>
  <form class="portal-form campus-update-confirm" method="post" action="campus.php?vista=aplicar-actualizacion">
    <?php campusCsrfField(); ?>
    <label for="campus-update-password">Contraseña de tu cuenta del Campus</label>
    <input id="campus-update-password" name="password" type="password" autocomplete="current-password" required>
    <button type="submit">Actualizar Campus</button>
  </form>
  <?php } ?>
        <?php
    }, $admin, 'actualizaciones');
}

function campusAdminProfileScreen(array $admin): void
{
    campusScreen('Perfil de usuario', static function () use ($admin): void {
        ?>
  <dl class="campus-update-versions">
    <dt>Nombre</dt><dd><?= campusEscape($admin['firstname'] . ' ' . $admin['lastname']) ?></dd>
    <dt>Correo</dt><dd><?= campusEscape($admin['email']) ?></dd>
    <dt>Rol</dt><dd><?= campusEscape($admin['role']) ?></dd>
  </dl>
        <?php
    }, $admin, 'perfil');
}

function campusAdminNotificationsScreen(array $admin): void
{
    $count = campusPendingReviewCount();
    campusScreen('Notificaciones', static function () use ($count): void {
        ?>
  <?php if ($count === 0) { ?>
  <p>Sin notificaciones pendientes.</p>
  <?php } else { ?>
  <p><?= $count ?> <?= $count === 1 ? 'cuenta pendiente de verificación' : 'cuentas pendientes de verificación' ?>.</p>
  <a href="campus.php?vista=verificaciones">Revisar cuentas</a>
  <?php } ?>
        <?php
    }, $admin, 'notificaciones');
}

function campusAdminModuleScreen(array $admin, string $section): void
{
    campusScreen(campusAdminModule($section), static function (): void {
        ?>
  <p class="portal-notice">Este módulo está pendiente de programación.</p>
        <?php
    }, $admin, $section);
}

function campusPanelScreen(array $user): void
{
    $deadline = $user['role'] === 'Administración' ? null : campusPendingReview((int) $user['id']);
    $expired = $deadline !== null && $deadline <= time();
    [$section, $rows, $empty] = $expired ? ['', [], ''] : campusPanelData($user);
    campusScreen(CAMPUS_ROLES[$user['role']], static function () use ($user, $deadline, $expired, $section, $rows, $empty): void {
        ?>
  <p>Hola, <strong><?= campusEscape($user['firstname'] . ' ' . $user['lastname']) ?></strong>.</p>
  <p><?= campusEscape($user['email']) ?></p>
  <?php if ($expired) { ?>
    <p class="portal-notice" role="status">Tu acceso provisional venció. Comunícate con el Campus para verificar tu cuenta y recuperar el acceso.</p>
  <?php } else { ?>
  <?php if ($deadline !== null) { ?>
    <p class="portal-notice" role="status">Acceso provisional hasta el <?= campusEscape(campusReviewDeadline($deadline)) ?> (hora de Ciudad de México). Tu cuenta está pendiente de revisión.</p>
  <?php } ?>
  <?php if ($user['role']==='Alumno' && (campusConfig()['tutor_calendar_enabled'] ?? false)===true) { ?>
    <nav class="portal-panel-links"><a href="campus.php?vista=calendario-alumno">Mis materias y calendario</a></nav>
  <?php } ?>
  <h2><?= campusEscape($section) ?></h2>
  <?php if ($rows === []) { ?>
    <p><?= campusEscape($empty) ?></p>
  <?php } else { ?>
    <div class="portal-table">
      <table>
        <thead><tr><?php foreach (array_keys($rows[0]) as $heading) { ?><th scope="col"><?= campusEscape($heading) ?></th><?php } ?></tr></thead>
        <tbody><?php foreach ($rows as $row) { ?><tr><?php foreach ($row as $value) { ?><td><?= campusEscape((string) $value) ?></td><?php } ?></tr><?php } ?></tbody>
      </table>
    </div>
  <?php } ?>
  <?php } ?>
  <?php if ($user['role'] !== 'Administración') { ?>
  <form class="portal-secondary" method="post" action="campus.php?vista=salir">
    <?php campusCsrfField(); ?>
    <button type="submit">Cerrar sesión</button>
  </form>
  <a href="./#inicio">Inicio</a>
  <?php } ?>
        <?php
    }, $user['role'] === 'Administración' ? $user : null);
}
