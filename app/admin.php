<?php
declare(strict_types=1);

const CAMPUS_ADMIN_MODULES = [
    'Estructura escolar' => [
        'escuelas' => 'Escuelas', 'carreras' => 'Carreras', 'ciclos' => 'Ciclos', 'salones' => 'Salones',
    ],
    'Contenido educativo' => [
        'programas' => 'Programas de estudio', 'academias' => 'Academias',
        'materias' => 'Cursos o materias', 'contenido' => 'Contenido', 'biblioteca' => 'Biblioteca virtual',
    ],
    'Control escolar' => [
        'alumnos' => 'Alumnos', 'docentes' => 'Docentes', 'personal' => 'Administrativos',
        'informes' => 'Informes y estadísticas',
    ],
    'Finanzas' => [
        'inscripciones' => 'Cobros de inscripciones', 'colegiaturas' => 'Cobros de colegiaturas',
        'cobros-materias' => 'Cobros de cursos o materias', 'cobros-materiales' => 'Cobros de materiales',
        'salarios' => 'Pagos de salarios',
    ],
    'Marketing' => ['campanas' => 'Campañas'],
    'Aplicaciones' => [
        'calendario' => 'Calendario', 'correo' => 'Correo', 'archivos' => 'Dropzone',
    ],
    'Soporte y asistencia' => ['tickets' => 'Tickets', 'usuarios' => 'Administración de usuarios'],
    'Extras' => [
        'becas' => 'Becas', 'servicio-social' => 'Servicio social',
        'proyectos' => 'Proyectos', 'fundaciones' => 'Fundaciones',
    ],
];

function campusRequireAdmin(?array $user): array
{
    if ($user === null || $user['role'] !== 'Administración') {
        throw new CampusError('Esta sección está disponible para Administración.', 403);
    }
    return $user;
}

function campusAdminModule(string $section): string
{
    foreach (CAMPUS_ADMIN_MODULES as $modules) {
        if (isset($modules[$section])) {
            return $modules[$section];
        }
    }
    throw new CampusError('El módulo solicitado no existe.', 404);
}

function campusAdminLink(string $section, string $label, string $url, string $active): void
{
    ?>
    <a href="<?= campusEscape($url) ?>"<?= $section === $active ? ' aria-current="page"' : '' ?>><?= campusEscape($label) ?></a>
    <?php
}

function campusAdminLinks(string $active): void
{
    ?>
    <nav class="campus-admin-links" aria-label="Administración de Campus">
      <?php campusAdminLink('panel', 'Tablero principal', 'campus.php?vista=panel', $active); ?>
      <?php foreach (CAMPUS_ADMIN_MODULES as $heading => $items) {
          if (in_array($heading, ['Marketing', 'Extras'], true)) {
              continue;
          }
      ?>
      <section>
        <h2><?= campusEscape($heading) ?></h2>
        <?php foreach ($items as $id => $label) {
            campusAdminLink($id, $label, 'campus.php?vista=modulo&seccion=' . $id, $active);
        } ?>
        <?php if ($heading === 'Aplicaciones') {
            campusAdminLink('notificaciones', 'Notificaciones', 'campus.php?vista=notificaciones', $active);
        } ?>
        <?php if ($heading === 'Soporte y asistencia') {
            campusAdminLink('perfil', 'Perfil de usuario', 'campus.php?vista=perfil', $active);
            campusAdminLink('verificaciones', 'Verificación de cuentas', 'campus.php?vista=verificaciones', $active);
            campusAdminLink('actualizaciones', 'Administración del servidor · Actualizaciones', 'campus.php?vista=actualizaciones', $active);
        } ?>
      </section>
      <?php } ?>
      <section>
        <h2>Sitio del Campus</h2>
        <a href="./#inicio">Inicio del sitio</a>
        <a href="./#plan">Plan de estudios</a>
      </section>
    </nav>
    <?php
}

function campusAdminHeader(array $admin): void
{
    $count = campusPendingReviewCount();
    $name = trim($admin['firstname'] . ' ' . $admin['lastname']);
    $initials = mb_strtoupper(mb_substr($admin['firstname'], 0, 1) . mb_substr($admin['lastname'], 0, 1));
    ?>
    <button type="button" id="campus-menu-toggle" class="campus-header-button"
      aria-label="Menú administrativo" aria-controls="campus-admin-sidebar" aria-expanded="false">
      <span aria-hidden="true">☰</span>
    </button>
    <a class="portal-brand campus-admin-brand" href="campus.php?vista=panel">Campus <strong>Vida Plena</strong></a>
    <div class="campus-header-actions">
      <details class="campus-header-menu">
        <summary class="campus-header-button" aria-label="Notificaciones, <?= $count ?> pendientes">
          <span aria-hidden="true">🔔</span>
          <?php if ($count > 0) { ?><span class="campus-header-count"><?= $count ?></span><?php } ?>
        </summary>
        <div class="campus-header-dropdown">
          <strong>Notificaciones</strong>
          <p><?= $count === 0 ? 'Sin notificaciones pendientes.' : $count . ' ' . ($count === 1 ? 'cuenta por verificar' : 'cuentas por verificar') . '.' ?></p>
          <a href="campus.php?vista=notificaciones">Ver todas</a>
        </div>
      </details>
      <details class="campus-header-menu">
        <summary class="campus-header-button campus-account-button" aria-label="Cuenta de <?= campusEscape($name) ?>">
          <span class="campus-account-avatar" aria-hidden="true"><?= campusEscape($initials) ?></span>
          <span class="campus-account-name"><?= campusEscape($name) ?></span>
        </summary>
        <div class="campus-header-dropdown">
          <strong><?= campusEscape($name) ?></strong>
          <p><?= campusEscape($admin['email']) ?></p>
          <a href="campus.php?vista=perfil">Perfil de usuario</a>
          <form class="portal-secondary" method="post" action="campus.php?vista=salir">
            <?php campusCsrfField(); ?>
            <button type="submit">Cerrar sesión</button>
          </form>
        </div>
      </details>
    </div>
    <?php
}
