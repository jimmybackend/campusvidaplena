<?php
declare(strict_types=1);

const CAMPUS_CLASSROOMS_URL = 'campus.php?vista=modulo&seccion=salones';
const CAMPUS_CLASSROOM_OPTIONS = [
    'shift' => ['Turno', ['Matutino', 'Vespertino', 'Nocturno', 'Mixto', 'Libre']],
    'grade' => ['Grado', ['Primero', 'Segundo', 'Tercero', 'Cuarto', 'Quinto', 'Sexto']],
    'group_abc' => ['Grupo', ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J']],
    'status' => ['Estado', ['Activo', 'Inactivo']],
];
const CAMPUS_CLASSROOM_FIELDS = ['shift', 'grade', 'group_abc', 'monthly_Tuition_Cost', 'location', 'status', 'cycle_Id'];

function campusClassroomId(mixed $value): int
{
    $id = is_string($value) ? filter_var($value, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 2147483647],
    ]) : false;
    if ($id === false) {
        throw new CampusError('Selecciona un salón válido.');
    }
    return $id;
}

function campusClassroomRecord(int $id): array
{
    $room = campusQuery(
        'SELECT shift, grade, group_abc, monthly_Tuition_Cost, location, status, cycle_Id FROM Classrooms WHERE id = ?',
        [$id]
    )->fetch(PDO::FETCH_ASSOC);
    if ($room === false) {
        throw new CampusError('El salón solicitado ya no existe.', 404);
    }
    return $room;
}

function campusSaveClassroom(?int $id, array $form): void
{
    foreach (CAMPUS_CLASSROOM_OPTIONS as $field => [$label, $options]) {
        if (!in_array($form[$field], $options, true)) {
            throw new CampusError('Selecciona una opción válida para «' . $label . '».');
        }
    }
    $location = trim($form['location']);
    if ($location === '' || strlen($location) > 65535
        || preg_match('/\A[\x{0009}\x{000A}\x{000D}\x{0020}-\x{D7FF}\x{E000}-\x{FFFF}]+\z/u', $location) !== 1) {
        throw new CampusError('Revisa la ubicación del salón.');
    }
    $tuition = str_replace(',', '.', trim($form['monthly_Tuition_Cost']));
    if ($tuition !== '' && preg_match('/\A[0-9]{1,8}(?:\.[0-9]{1,2})?\z/', $tuition) !== 1) {
        throw new CampusError('Escribe la colegiatura sin separadores de miles y con hasta dos decimales.');
    }
    $cycle = campusCycleId($form['cycle_Id']);
    $values = [$form['shift'], $form['grade'], $form['group_abc'], $tuition === '' ? null : $tuition, $location, $form['status'], $cycle];

    $db = campusDb();
    $db->beginTransaction();
    try {
        $assigned = null;
        if ($id !== null) {
            $current = campusQuery('SELECT cycle_Id FROM Classrooms WHERE id = ? FOR UPDATE', [$id])->fetch(PDO::FETCH_ASSOC);
            if ($current === false) {
                throw new CampusError('El salón solicitado ya no existe.', 404);
            }
            $assigned = $current['cycle_Id'];
            if ($assigned !== null && (int) $assigned !== $cycle) {
                throw new CampusError('El ciclo asignado al salón no se puede cambiar.', 409);
            }
        }
        if ($assigned === null && !campusQuery(
            "SELECT c.id FROM Cycles c
             JOIN Programs p ON p.id = c.program_id AND p.program_status = 'Activo'
             JOIN Schools s ON s.id = p.school_id AND s.school_status = 'Activo'
             WHERE c.id = ? AND c.cycle_status = 'Activo' LOCK IN SHARE MODE",
            [$cycle]
        )->fetchColumn()) {
            throw new CampusError('Selecciona un ciclo activo de una carrera y una escuela activas.');
        }
        if ($id === null) {
            campusQuery(
                'INSERT INTO Classrooms (shift, grade, group_abc, monthly_Tuition_Cost, location, status, cycle_Id)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                $values
            );
        } else {
            $values[] = $id;
            campusQuery(
                'UPDATE Classrooms SET shift = ?, grade = ?, group_abc = ?, monthly_Tuition_Cost = ?, location = ?,
                 status = ?, cycle_Id = ? WHERE id = ?',
                $values
            );
        }
        $db->commit();
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }
}

function campusClassroomsScreen(array $admin, ?int $id, array $form, string $notice = '', bool $error = false, bool $showForm = false): void
{
    $rooms = campusQuery(
        'SELECT r.id, r.grade, r.group_abc, r.shift, r.location, r.status, c.cycle, p.name AS program, s.name AS school
         FROM Classrooms r LEFT JOIN Cycles c ON c.id = r.cycle_Id LEFT JOIN Programs p ON p.id = c.program_id
         LEFT JOIN Schools s ON s.id = p.school_id ORDER BY s.name, p.name, c.cycle, r.grade, r.group_abc, r.id'
    )->fetchAll(PDO::FETCH_ASSOC);
    $record = $id === null ? null : campusClassroomRecord($id);
    $assigned = $record['cycle_Id'] ?? null;
    $cycleLabel = $assigned === null ? '' : campusClassroomCycleLabel(
        campusQuery(
            'SELECT c.cycle, p.name AS program, s.name AS school FROM Cycles c
             LEFT JOIN Programs p ON p.id = c.program_id LEFT JOIN Schools s ON s.id = p.school_id WHERE c.id = ?',
            [$assigned]
        )->fetch(PDO::FETCH_ASSOC) ?: ['cycle' => 'Ciclo #' . $assigned]
    );
    $cycles = $showForm && $assigned === null ? campusQuery(
        "SELECT c.id, c.cycle, p.name AS program, s.name AS school FROM Cycles c
         JOIN Programs p ON p.id = c.program_id AND p.program_status = 'Activo'
         JOIN Schools s ON s.id = p.school_id AND s.school_status = 'Activo'
         WHERE c.cycle_status = 'Activo' ORDER BY s.name, p.name, c.cycle, c.id"
    )->fetchAll(PDO::FETCH_ASSOC) : [];

    campusScreen('Salones', static function () use ($id, $form, $notice, $error, $showForm, $rooms, $assigned, $cycleLabel, $cycles): void {
        ?>
  <p class="portal-notice campus-catalog-alert" data-catalog-alert role="status" hidden></p>
  <div data-catalog-content data-catalog-url="<?= campusEscape(CAMPUS_CLASSROOMS_URL) ?>">
  <?php if ($notice !== '') { ?>
    <p class="portal-notice campus-update-notice--<?= $error ? 'error' : 'success' ?>" role="<?= $error ? 'alert' : 'status' ?>"><?= campusEscape($notice) ?></p>
  <?php } ?>
  <div data-catalog-list>
  <h2>Salones registrados</h2>
  <?php if ($rooms === []) { ?>
    <p>Todavía no hay salones registrados.</p>
  <?php } else { ?>
    <table class="portal-table campus-catalog-table">
      <thead><tr><th scope="col">Registro</th><th scope="col">Acciones</th></tr></thead>
      <tbody>
    <?php foreach ($rooms as $room) {
        $name = $room['grade'] . ' ' . $room['group_abc'];
        ?>
      <tr>
        <td>
          <strong><?= campusEscape($name) ?></strong>
          <p><?= campusEscape(implode(' · ', [$room['shift'], $room['location'], $room['status']])) ?></p>
          <p><?= campusEscape(campusClassroomCycleLabel($room)) ?></p>
        </td>
        <td><?php campusCatalogActions(CAMPUS_CLASSROOMS_URL, 'formulario-salon', 'guardar-salon', 'classroom_id', (int) $room['id'], $name, $room['status'] === 'Activo'); ?></td>
      </tr>
    <?php } ?>
      </tbody>
    </table>
  <?php } ?>
    <p><a class="campus-catalog-add" data-catalog-link href="<?= campusEscape(CAMPUS_CLASSROOMS_URL . '&nuevo=1#formulario-salon') ?>">Agregar</a></p>
  </div>
    <?php if ($showForm) { ?>
    <section data-catalog-editor>
  <h2 id="formulario-salon"><?= $id === null ? 'Agregar salón' : 'Editar salón' ?></h2>
  <?php if ($assigned === null && $cycles === []) { ?>
    <p>Registra o reactiva un ciclo para poder asignarle un salón.</p>
    <a href="<?= campusEscape(CAMPUS_CYCLES_URL) ?>">Ir a Ciclos</a>
  <?php } else { ?>
    <form class="portal-form campus-catalog-form" method="post" action="campus.php?vista=guardar-salon">
      <?php campusCsrfField(); ?>
      <?php if ($id !== null) { ?><input type="hidden" name="classroom_id" value="<?= $id ?>"><?php } ?>
      <div>
        <?php if ($assigned !== null) { ?>
          <strong>Ciclo</strong>
          <p><?= campusEscape($cycleLabel) ?></p>
          <input type="hidden" name="cycle_Id" value="<?= (int) $assigned ?>">
        <?php } else { ?>
          <label for="salon-ciclo">Ciclo</label>
          <select id="salon-ciclo" name="cycle_Id" required>
            <option value="">Seleccionar ciclo</option>
            <?php foreach ($cycles as $cycle) { ?>
              <option value="<?= (int) $cycle['id'] ?>"<?= (string) $cycle['id'] === (string) ($form['cycle_Id'] ?? '') ? ' selected' : '' ?>>
                <?= campusEscape(campusClassroomCycleLabel($cycle)) ?>
              </option>
            <?php } ?>
          </select>
        <?php } ?>
      </div>
      <?php foreach (CAMPUS_CLASSROOM_OPTIONS as $key => [$label, $options]) { ?>
        <div>
          <label for="salon-<?= $key ?>"><?= campusEscape($label) ?></label>
          <select id="salon-<?= $key ?>" name="<?= $key ?>" required>
            <?php if ($key !== 'status') { ?><option value="">Seleccionar</option><?php } ?>
            <?php foreach ($options as $option) { ?>
              <option value="<?= campusEscape($option) ?>"<?= $option === ($form[$key] ?? '') ? ' selected' : '' ?>><?= campusEscape($option) ?></option>
            <?php } ?>
          </select>
        </div>
      <?php } ?>
      <div>
        <label for="salon-ubicacion">Ubicación</label>
        <textarea id="salon-ubicacion" name="location" rows="3" required><?= campusEscape($form['location'] ?? '') ?></textarea>
      </div>
      <div>
        <label for="salon-colegiatura">Colegiatura mensual (opcional)</label>
        <input id="salon-colegiatura" name="monthly_Tuition_Cost" inputmode="decimal" value="<?= campusEscape($form['monthly_Tuition_Cost'] ?? '') ?>">
      </div>
      <div class="campus-catalog-form-actions">
        <button type="submit"><?= $id === null ? 'Agregar salón' : 'Guardar cambios' ?></button>
        <a data-catalog-link href="<?= campusEscape(CAMPUS_CLASSROOMS_URL) ?>">Cancelar</a>
      </div>
    </form>
  <?php } ?>
    </section>
    <?php } ?>
  </div>
        <?php
    }, $admin, 'salones');
}

function campusClassroomCycleLabel(array $row): string
{
    return implode(' · ', array_filter([$row['cycle'] ?? 'Sin ciclo', $row['program'] ?? '', $row['school'] ?? '']));
}
