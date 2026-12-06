<?php
declare(strict_types=1);

const CAMPUS_CYCLES_URL = 'campus.php?vista=modulo&seccion=ciclos';
const CAMPUS_CYCLE_SYSTEMS = ['Presencial', 'No presencial', 'Semi presencial', 'En línea'];
const CAMPUS_CYCLE_FIELDS = ['cycle', 'school_system', 'cycle_status', 'program_id'];

function campusCycleId(mixed $value): int
{
    $id = is_string($value) ? filter_var($value, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 2147483647],
    ]) : false;
    if ($id === false) {
        throw new CampusError('Selecciona un ciclo válido.');
    }
    return $id;
}

function campusCycleRecord(int $id): array
{
    $cycle = campusQuery(
        'SELECT cycle, school_system, cycle_status, program_id FROM Cycles WHERE id = ?',
        [$id]
    )->fetch(PDO::FETCH_ASSOC);
    if ($cycle === false) {
        throw new CampusError('El ciclo solicitado ya no existe.', 404);
    }
    return $cycle;
}

function campusSaveCycle(?int $id, array $form): void
{
    $name = trim($form['cycle']);
    if (preg_match('/\A[\x{0020}-\x{D7FF}\x{E000}-\x{FFFF}]{1,100}\z/u', $name) !== 1) {
        throw new CampusError('Escribe un nombre de ciclo de hasta 100 caracteres válidos.');
    }
    if (!in_array($form['school_system'], CAMPUS_CYCLE_SYSTEMS, true)
        || !in_array($form['cycle_status'], ['Activo', 'Inactivo'], true)) {
        throw new CampusError('Selecciona una modalidad y un estado válidos.');
    }
    $program = campusProgramId($form['program_id']);
    $values = [$name, $form['school_system'], $form['cycle_status'], $program];

    $db = campusDb();
    $db->beginTransaction();
    try {
        $assigned = null;
        if ($id !== null) {
            $current = campusQuery('SELECT program_id FROM Cycles WHERE id = ? FOR UPDATE', [$id])->fetch(PDO::FETCH_ASSOC);
            if ($current === false) {
                throw new CampusError('El ciclo solicitado ya no existe.', 404);
            }
            $assigned = $current['program_id'];
            if ($assigned !== null && (int) $assigned !== $program) {
                throw new CampusError('La carrera asignada al ciclo no se puede cambiar.', 409);
            }
        }
        if ($assigned === null && !campusQuery(
            "SELECT p.id FROM Programs p
             JOIN Schools s ON s.id = p.school_id AND s.school_status = 'Activo'
             WHERE p.id = ? AND p.program_status = 'Activo' LOCK IN SHARE MODE",
            [$program]
        )->fetchColumn()) {
            throw new CampusError('Selecciona una carrera activa de una escuela activa.');
        }
        if ($id === null) {
            campusQuery('INSERT INTO Cycles (cycle, school_system, cycle_status, program_id) VALUES (?, ?, ?, ?)', $values);
        } else {
            $values[] = $id;
            campusQuery('UPDATE Cycles SET cycle = ?, school_system = ?, cycle_status = ?, program_id = ? WHERE id = ?', $values);
        }
        $db->commit();
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }
}

function campusCyclesScreen(array $admin, ?int $id, array $form, string $notice = '', bool $error = false, bool $showForm = false): void
{
    $cycles = campusQuery(
        'SELECT c.id, c.cycle, c.school_system, c.cycle_status, c.program_id, p.name AS program, s.name AS school
         FROM Cycles c LEFT JOIN Programs p ON p.id = c.program_id
         LEFT JOIN Schools s ON s.id = p.school_id ORDER BY c.cycle, c.id'
    )->fetchAll(PDO::FETCH_ASSOC);
    $current = $id === null ? null : campusQuery(
        'SELECT c.program_id, p.name AS program, s.name AS school
         FROM Cycles c LEFT JOIN Programs p ON p.id = c.program_id
         LEFT JOIN Schools s ON s.id = p.school_id WHERE c.id = ?',
        [$id]
    )->fetch(PDO::FETCH_ASSOC);
    if ($current === false) {
        throw new CampusError('El ciclo solicitado ya no existe.', 404);
    }
    $assigned = $current['program_id'] ?? null;
    $programs = $showForm && $assigned === null ? campusQuery(
        "SELECT p.id, p.name AS program, s.name AS school
         FROM Programs p JOIN Schools s ON s.id = p.school_id AND s.school_status = 'Activo'
         WHERE p.program_status = 'Activo' ORDER BY s.name, p.name, p.id"
    )->fetchAll(PDO::FETCH_ASSOC) : [];

    campusScreen('Ciclos', static function () use ($id, $form, $notice, $error, $showForm, $cycles, $current, $assigned, $programs): void {
        ?>
  <p class="portal-notice campus-catalog-alert" data-catalog-alert role="status" hidden></p>
  <div data-catalog-content data-catalog-url="<?= campusEscape(CAMPUS_CYCLES_URL) ?>">
  <?php if ($notice !== '') { ?>
    <p class="portal-notice campus-update-notice--<?= $error ? 'error' : 'success' ?>" role="<?= $error ? 'alert' : 'status' ?>"><?= campusEscape($notice) ?></p>
  <?php } ?>
  <div data-catalog-list>
  <h2>Ciclos registrados</h2>
  <?php if ($cycles === []) { ?>
    <p>Todavía no hay ciclos registrados.</p>
  <?php } else { ?>
    <table class="portal-table campus-catalog-table">
      <thead><tr><th scope="col">Registro</th><th scope="col">Acciones</th></tr></thead>
      <tbody>
    <?php foreach ($cycles as $cycle) { ?>
      <tr>
        <td>
          <strong><?= campusEscape($cycle['cycle']) ?></strong>
          <p><?= campusEscape(implode(' · ', array_filter([
              $cycle['program'] ?? 'Sin carrera', $cycle['school'], $cycle['school_system'], $cycle['cycle_status'],
          ]))) ?></p>
        </td>
        <td><?php campusCatalogActions(CAMPUS_CYCLES_URL, 'formulario-ciclo', 'guardar-ciclo', 'cycle_id', (int) $cycle['id'], $cycle['cycle'], $cycle['cycle_status'] === 'Activo'); ?></td>
      </tr>
    <?php } ?>
      </tbody>
    </table>
  <?php } ?>
    <p><a class="campus-catalog-add" data-catalog-link href="<?= campusEscape(CAMPUS_CYCLES_URL . '&nuevo=1#formulario-ciclo') ?>">Agregar</a></p>
  </div>
    <?php if ($showForm) { ?>
    <section data-catalog-editor>
  <h2 id="formulario-ciclo"><?= $id === null ? 'Agregar ciclo' : 'Editar ciclo' ?></h2>
  <?php if ($assigned === null && $programs === []) { ?>
    <p>Registra o reactiva una carrera de una escuela activa para asignarle un ciclo.</p>
    <a href="<?= campusEscape(CAMPUS_PROGRAMS_URL) ?>">Ir a Carreras</a>
  <?php } else { ?>
    <form class="portal-form campus-catalog-form" method="post" action="campus.php?vista=guardar-ciclo">
      <?php campusCsrfField(); ?>
      <?php if ($id !== null) { ?><input type="hidden" name="cycle_id" value="<?= $id ?>"><?php } ?>
      <div>
        <?php if ($assigned !== null) { ?>
          <strong>Carrera</strong>
          <p><?= campusEscape(implode(' · ', array_filter([$current['program'], $current['school']]))) ?></p>
          <input type="hidden" name="program_id" value="<?= (int) $assigned ?>">
        <?php } else { ?>
          <label for="ciclo-program_id">Carrera</label>
          <select id="ciclo-program_id" name="program_id" required>
            <option value="">Seleccionar carrera</option>
            <?php foreach ($programs as $program) { ?>
              <option value="<?= (int) $program['id'] ?>"<?= (string) $program['id'] === (string) ($form['program_id'] ?? '') ? ' selected' : '' ?>>
                <?= campusEscape($program['program'] . ' · ' . $program['school']) ?>
              </option>
            <?php } ?>
          </select>
        <?php } ?>
      </div>
      <div>
        <label for="ciclo-nombre">Nombre del ciclo</label>
        <input id="ciclo-nombre" name="cycle" value="<?= campusEscape($form['cycle'] ?? '') ?>" maxlength="100" required>
      </div>
      <?php foreach (['school_system' => ['Modalidad', CAMPUS_CYCLE_SYSTEMS], 'cycle_status' => ['Estado', ['Activo', 'Inactivo']]] as $key => [$label, $options]) { ?>
        <div>
          <label for="ciclo-<?= $key ?>"><?= campusEscape($label) ?></label>
          <select id="ciclo-<?= $key ?>" name="<?= $key ?>" required>
            <?php if ($key === 'school_system') { ?><option value="">Seleccionar modalidad</option><?php } ?>
            <?php foreach ($options as $option) { ?>
              <option value="<?= campusEscape($option) ?>"<?= $option === ($form[$key] ?? '') ? ' selected' : '' ?>><?= campusEscape($option) ?></option>
            <?php } ?>
          </select>
        </div>
      <?php } ?>
      <div class="campus-catalog-form-actions">
        <button type="submit"><?= $id === null ? 'Agregar ciclo' : 'Guardar cambios' ?></button>
        <a data-catalog-link href="<?= campusEscape(CAMPUS_CYCLES_URL) ?>">Cancelar</a>
      </div>
    </form>
  <?php } ?>
    </section>
    <?php } ?>
  </div>
        <?php
    }, $admin, 'ciclos');
}
