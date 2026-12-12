<?php
declare(strict_types=1);

require_once __DIR__.'/tutor-academic.php';

function campusStudentCalendar(?array $user, string $view, array $query): array
{
    if ((campusConfig()['tutor_calendar_enabled'] ?? false)!==true) throw new CampusError('Calendario no disponible.',404);
    if (!$user || $user['role']!=='Alumno') throw new CampusError('Acceso restringido.',403);
    $id=(int)$user['id'];
    $deadline=campusPendingReview($id);
    if ($deadline!==null && $deadline<=time()) throw new CampusError('Acceso provisional vencido.',403);
    $academic=new Campus\Tutor\Academic(campusDb(),campusSchool());
    $now=new DateTimeImmutable();
    try {
        if ($view==='actividad-disponible') {
            $enrollment=$query['inscripcion'] ?? null;
            $key=$query['actividad'] ?? null;
            if (!is_string($enrollment) || !is_string($key)) throw new DomainException();
            return $academic->requireAvailable($id,$enrollment,$key,$now);
        }
        return ['courses'=>$academic->calendar($id,$now)];
    } catch (DomainException) {
        throw new CampusError('Actividad no disponible.',403);
    }
}

function campusCalendarScreen(array $courses): void
{
    $labels=['available'=>'Disponible','locked'=>'Bloqueada','started'=>'En curso','draft'=>'Borrador',
        'submitted'=>'Entregada','review'=>'En revisión','completed'=>'Completada',
        'expired'=>'Vencida','correction'=>'Requiere corrección'];
    campusScreen('Mis materias y calendario',static function () use ($courses,$labels):void {
        ?>
        <p><a href="campus.php?vista=panel">Volver al panel</a></p>
        <?php if (!$courses) { ?><p role="status">Aún no tienes materias inscritas con calendario autorizado.</p><?php } ?>
        <?php foreach ($courses as $course) { ?>
        <section>
          <h2><?= campusEscape($course['subject']) ?></h2>
          <p><?= campusEscape($course['cycle']) ?> · Horario de <?= campusEscape($course['timezone']) ?></p>
          <div class="portal-table" tabindex="0" role="region" aria-label="Fechas de <?= campusEscape($course['subject']) ?>">
            <table>
              <thead><tr><th scope="col">Actividad</th><th scope="col">Estado</th><th scope="col">Inicio</th><th scope="col">Límite</th></tr></thead>
              <tbody>
              <?php foreach ($course['steps'] as $step) { ?>
              <tr>
                <th scope="row">
                  <?php if ($step['unit']) { ?>Subcompetencia <?= (int)$step['unit'] ?><br><?php } ?>
                  <?= campusEscape($step['title']) ?>
                </th>
                <td><?= campusEscape($labels[$step['state']]) ?></td>
                <?php foreach (['opens','due'] as $field) { ?>
                <td><time datetime="<?= campusEscape($step[$field]) ?>"><?= (new DateTimeImmutable($step[$field]))->format('d/m/Y H:i:s') ?></time></td>
                <?php } ?>
              </tr>
              <?php } ?>
              </tbody>
            </table>
          </div>
        </section>
        <?php } ?>
        <?php
    });
}
