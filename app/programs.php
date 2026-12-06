<?php
declare(strict_types=1);

const CAMPUS_PROGRAMS_URL = 'campus.php?vista=modulo&seccion=carreras';
const CAMPUS_PROGRAM_FIELDS = [
    'name' => ['Nombre de la carrera', 150],
    'revoe' => ['RVOE', 100],
    'duration' => ['Duración', 50],
];
const CAMPUS_PROGRAM_LEVELS = ['Preescolar', 'Primaria', 'Secundaria', 'Preparatoria', 'Licenciatura', 'Maestría', 'Doctorado'];

function campusProgramId(mixed $value): int
{
    $id = is_string($value) ? filter_var($value, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 2147483647],
    ]) : false;
    if ($id === false) {
        throw new CampusError('Selecciona una carrera válida.');
    }
    return $id;
}

function campusProgramRecord(int $id): array
{
    $program = campusQuery(
        'SELECT name, revoe, duration, description, education_level, school_id, program_status FROM Programs WHERE id = ?',
        [$id]
    )->fetch(PDO::FETCH_ASSOC);
    if ($program === false) {
        throw new CampusError('La carrera solicitada ya no existe.', 404);
    }
    return $program;
}

function campusSaveProgram(?int $id, array $form): void
{
    $values = [];
    foreach (CAMPUS_PROGRAM_FIELDS as $field => [$label, $max]) {
        $value = trim($form[$field]);
        if (preg_match('/\A[\x{0020}-\x{D7FF}\x{E000}-\x{FFFF}]{1,' . $max . '}\z/u', $value) !== 1) {
            throw new CampusError('Completa «' . $label . '» con un máximo de ' . $max . ' caracteres válidos.');
        }
        $values[] = $value;
    }
    $description = trim($form['description']);
    if (strlen($description) > 65535 || preg_match('/\A[\x{0009}\x{000A}\x{000D}\x{0020}-\x{D7FF}\x{E000}-\x{FFFF}]*\z/u', $description) !== 1) {
        throw new CampusError('Revisa la longitud y los caracteres de la descripción.');
    }
    if (!in_array($form['education_level'], CAMPUS_PROGRAM_LEVELS, true)
        || !in_array($form['program_status'], ['Activo', 'Inactivo'], true)) {
        throw new CampusError('Selecciona un nivel educativo y un estado válidos.');
    }
    $school = campusSchoolRecordId($form['school_id']);
    array_push($values, $description === '' ? null : $description, $form['education_level'], $form['program_status']);

    $db = campusDb();
    $db->beginTransaction();
    try {
        if ($id !== null) {
            $current = campusQuery('SELECT school_id FROM Programs WHERE id = ? FOR UPDATE', [$id])->fetch(PDO::FETCH_ASSOC);
            if ($current === false) {
                throw new CampusError('La carrera solicitada ya no existe.', 404);
            }
            if ($current['school_id'] !== null && (int) $current['school_id'] !== $school) {
                throw new CampusError('La escuela asignada a esta carrera no se puede cambiar.', 409);
            }
        }
        if ($id === null || $current['school_id'] === null) {
            if (!campusQuery(
                "SELECT id FROM Schools WHERE id = ? AND school_status = 'Activo' LOCK IN SHARE MODE",
                [$school]
            )->fetchColumn()) {
                throw new CampusError('Selecciona una escuela activa.');
            }
        }
        $values[] = $school;
        if ($id === null) {
            campusQuery(
                'INSERT INTO Programs (name, revoe, duration, description, education_level, program_status, school_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                $values
            );
        } else {
            $values[] = $id;
            campusQuery(
                'UPDATE Programs SET name = ?, revoe = ?, duration = ?, description = ?,
                 education_level = ?, program_status = ?, school_id = ? WHERE id = ?',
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

function campusProgramsScreen(array $admin, ?int $id, array $form, string $notice = '', bool $error = false, bool $showForm = false): void
{
    $schools = $showForm ? campusQuery("SELECT id, name FROM Schools WHERE school_status = 'Activo' ORDER BY name, id")->fetchAll(PDO::FETCH_ASSOC) : [];
    $programs = campusQuery(
        'SELECT p.id, p.name, p.revoe, p.education_level, p.program_status, s.name AS school
         FROM Programs p LEFT JOIN Schools s ON s.id = p.school_id ORDER BY p.name, p.id'
    )->fetchAll(PDO::FETCH_ASSOC);
    $record = $id === null ? null : campusProgramRecord($id);
    $assigned = $record['school_id'] ?? null;
    $schoolName = $assigned === null ? '' : (string) campusQuery('SELECT name FROM Schools WHERE id = ?', [$assigned])->fetchColumn();

    campusScreen('Carreras', static function () use ($id, $form, $notice, $error, $showForm, $schools, $programs, $assigned, $schoolName): void {
        ?>
  <p class="portal-notice campus-catalog-alert" data-catalog-alert role="status" hidden></p>
  <div data-catalog-content data-catalog-url="<?= campusEscape(CAMPUS_PROGRAMS_URL) ?>">
  <?php if ($notice !== '') { ?>
    <p class="portal-notice campus-update-notice--<?= $error ? 'error' : 'success' ?>" role="<?= $error ? 'alert' : 'status' ?>"><?= campusEscape($notice) ?></p>
  <?php } ?>
  <div data-catalog-list>
  <h2>Carreras registradas</h2>
  <?php if ($programs === []) { ?>
    <p>Todavía no hay carreras registradas.</p>
  <?php } else { ?>
    <table class="portal-table campus-catalog-table">
      <thead><tr><th scope="col">Registro</th><th scope="col">Acciones</th></tr></thead>
      <tbody>
    <?php foreach ($programs as $program) { ?>
      <tr>
        <td>
          <strong><?= campusEscape($program['name']) ?></strong>
          <p><?= campusEscape(implode(' · ', [
              $program['school'] ?? 'Sin escuela', $program['education_level'], $program['program_status'],
          ])) ?></p>
          <?php if ($program['revoe'] !== '') { ?><p>RVOE <?= campusEscape($program['revoe']) ?></p><?php } ?>
        </td>
        <td><?php campusCatalogActions(CAMPUS_PROGRAMS_URL, 'formulario-carrera', 'guardar-carrera', 'program_id', (int) $program['id'], $program['name'], $program['program_status'] === 'Activo'); ?></td>
      </tr>
    <?php } ?>
      </tbody>
    </table>
  <?php } ?>
    <p><a class="campus-catalog-add" data-catalog-link href="<?= campusEscape(CAMPUS_PROGRAMS_URL . '&nuevo=1#formulario-carrera') ?>">Agregar</a></p>
  </div>
    <?php if ($showForm) { ?>
    <section data-catalog-editor>
  <h2 id="formulario-carrera"><?= $id === null ? 'Agregar carrera' : 'Editar carrera' ?></h2>
  <?php if ($assigned === null && $schools === []) { ?>
    <p>Da de alta o reactiva una escuela para asignarle una carrera.</p>
    <a href="<?= campusEscape(CAMPUS_SCHOOLS_URL) ?>">Ir a Escuelas</a>
  <?php } else { ?>
    <form class="portal-form campus-catalog-form" method="post" action="campus.php?vista=guardar-carrera">
      <?php campusCsrfField(); ?>
      <?php if ($id !== null) { ?><input type="hidden" name="program_id" value="<?= $id ?>"><?php } ?>
      <div>
        <?php if ($assigned !== null) { ?>
          <strong>Escuela</strong>
          <p><?= campusEscape($schoolName) ?></p>
          <input type="hidden" name="school_id" value="<?= (int) $assigned ?>">
        <?php } else { ?>
          <label for="carrera-school_id">Escuela</label>
          <select id="carrera-school_id" name="school_id" required>
            <option value="">Seleccionar escuela</option>
            <?php foreach ($schools as $school) { ?>
              <option value="<?= (int) $school['id'] ?>"<?= (string) $school['id'] === (string) ($form['school_id'] ?? '') ? ' selected' : '' ?>>
                <?= campusEscape($school['name']) ?>
              </option>
            <?php } ?>
          </select>
        <?php } ?>
      </div>
      <?php foreach (CAMPUS_PROGRAM_FIELDS as $key => [$label, $length]) { ?>
        <div>
          <label for="carrera-<?= $key ?>"><?= campusEscape($label) ?></label>
          <input id="carrera-<?= $key ?>" name="<?= $key ?>" value="<?= campusEscape($form[$key] ?? '') ?>" maxlength="<?= $length ?>" required>
        </div>
      <?php } ?>
      <?php foreach (['education_level' => ['Nivel educativo', CAMPUS_PROGRAM_LEVELS], 'program_status' => ['Estado', ['Activo', 'Inactivo']]] as $key => [$label, $options]) { ?>
        <div>
          <label for="carrera-<?= $key ?>"><?= campusEscape($label) ?></label>
          <select id="carrera-<?= $key ?>" name="<?= $key ?>" required>
            <?php if ($key === 'education_level') { ?><option value="">Seleccionar nivel</option><?php } ?>
            <?php foreach ($options as $option) { ?>
              <option value="<?= campusEscape($option) ?>"<?= $option === ($form[$key] ?? '') ? ' selected' : '' ?>><?= campusEscape($option) ?></option>
            <?php } ?>
          </select>
        </div>
      <?php } ?>
      <div class="campus-program-description">
        <label for="carrera-description">Descripción</label>
        <textarea id="carrera-description" name="description" rows="4"><?= campusEscape($form['description'] ?? '') ?></textarea>
      </div>
      <div class="campus-catalog-form-actions">
        <button type="submit"><?= $id === null ? 'Agregar carrera' : 'Guardar cambios' ?></button>
        <a data-catalog-link href="<?= campusEscape(CAMPUS_PROGRAMS_URL) ?>">Cancelar</a>
      </div>
    </form>
  <?php } ?>
    </section>
    <?php } ?>
  </div>
        <?php
    }, $admin, 'carreras');
}
