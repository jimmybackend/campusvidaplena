<?php
declare(strict_types=1);

function campusScreen(string $title, callable $content): void
{
    ?>
<!doctype html>
<html lang="es-MX">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= campusEscape($title) ?> | Campus Vida Plena</title>
  <link rel="stylesheet" href="assets/portal.css">
</head>
<body class="portal-page">
<header class="portal-header"><a class="portal-brand" href="./">Campus Móvil <strong>Vida Plena</strong></a></header>
<main class="portal-content">
  <h1><?= campusEscape($title) ?></h1>
  <?php $content(); ?>
</main>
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

function campusPanelScreen(array $user): void
{
    [$section, $rows, $empty] = campusPanelData($user);
    campusScreen(CAMPUS_ROLES[$user['role']], static function () use ($user, $section, $rows, $empty): void {
        ?>
  <p>Hola, <strong><?= campusEscape($user['firstname'] . ' ' . $user['lastname']) ?></strong>.</p>
  <p><?= campusEscape($user['email']) ?></p>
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
  <form class="portal-secondary" method="post" action="campus.php?vista=salir">
    <?php campusCsrfField(); ?>
    <button type="submit">Cerrar sesión</button>
  </form>
  <nav class="portal-panel-links" aria-label="Sitio del Campus">
    <a href="./#inicio">Inicio</a>
    <?php if ($user['role'] === 'Administración') { ?>
    <a href="./#plan">Plan de estudios</a>
    <?php } ?>
  </nav>
        <?php
    });
}
