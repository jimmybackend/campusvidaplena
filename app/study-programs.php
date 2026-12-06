<?php
declare(strict_types=1);

const CAMPUS_STUDY_PROGRAMS_URL = 'campus.php?vista=modulo&seccion=programas';
const CAMPUS_STUDY_LEVELS = ['Preescolar', 'Primaria', 'Secundaria', 'Bachillerato', 'Licenciatura', 'Posgrado', 'Doctorado'];
const CAMPUS_STUDY_FIELDS = ['name', 'school_id', 'level', 'description', 'graduate_profile', 'status'];

function campusStudyProgramId(mixed $value): int
{
    $id = is_string($value) ? filter_var($value, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 2147483647],
    ]) : false;
    if ($id === false) {
        throw new CampusError('Selecciona un programa de estudio válido.');
    }
    return $id;
}

function campusStudyProgramRecord(int $id): array
{
    $record = campusQuery(
        'SELECT name, school_id, level, description, graduate_profile, status FROM ProgramsOfStudy WHERE id = ?',
        [$id]
    )->fetch(PDO::FETCH_ASSOC);
    if ($record === false) {
        throw new CampusError('El programa de estudio solicitado ya no existe.', 404);
    }
    return $record;
}

function campusSaveStudyProgram(?int $id, array $form, int $actor): void
{
    $name = trim($form['name']);
    if (preg_match('/\A[\x{0020}-\x{D7FF}\x{E000}-\x{FFFF}]{1,255}\z/u', $name) !== 1) {
        throw new CampusError('Escribe un nombre de programa de hasta 255 caracteres válidos.');
    }
    $values = [$name, $form['level'], $form['status']];
    foreach (['description' => 'descripción', 'graduate_profile' => 'perfil de egreso'] as $field => $label) {
        $text = trim($form[$field]);
        if (strlen($text) > 65535
            || preg_match('/\A[\x{0009}\x{000A}\x{000D}\x{0020}-\x{D7FF}\x{E000}-\x{FFFF}]*\z/u', $text) !== 1) {
            throw new CampusError('Revisa la longitud y los caracteres del campo «' . $label . '».');
        }
        $values[] = $text === '' ? null : $text;
    }
    if (!in_array($form['level'], CAMPUS_STUDY_LEVELS, true) || !in_array($form['status'], ['Activo', 'Inactivo'], true)) {
        throw new CampusError('Selecciona un nivel educativo y un estado válidos.');
    }
    $school = campusSchoolRecordId($form['school_id']);

    if ($id !== null) {
        $current = campusStudyProgramRecord($id);
        if ((int) $current['school_id'] !== $school) {
            throw new CampusError('La escuela asignada a este programa de estudio no se puede cambiar.', 409);
        }
        $values[] = $id;
        $values[] = $school;
        $updated = campusQuery(
            'UPDATE ProgramsOfStudy SET name = ?, level = ?, status = ?, description = ?, graduate_profile = ?
             WHERE id = ? AND school_id = ?',
            $values
        );
        if ($updated->rowCount() === 0 && (int) campusStudyProgramRecord($id)['school_id'] !== $school) {
            throw new CampusError('La escuela del programa cambió. Abre el registro de nuevo.', 409);
        }
        return;
    }

    $values[] = $actor;
    $values[] = $school;
    $insert = campusQuery(
        "INSERT INTO ProgramsOfStudy (name, level, status, description, graduate_profile, user_id, school_id)
         SELECT ?, ?, ?, ?, ?, ?, id FROM Schools WHERE id = ? AND school_status = 'Activo'",
        $values
    );
    if ($insert->rowCount() !== 1) {
        throw new CampusError('Selecciona una escuela activa.');
    }
}

function campusStudyProgramsScreen(array $admin, ?int $id, array $form, string $notice = '', bool $error = false, bool $showForm = false): void
{
    $records = campusQuery(
        'SELECT p.id, p.name, p.level, p.status, s.name AS school
         FROM ProgramsOfStudy p LEFT JOIN Schools s ON s.id = p.school_id ORDER BY s.name, p.name, p.id'
    )->fetchAll(PDO::FETCH_ASSOC);
    $record = $id === null ? null : campusStudyProgramRecord($id);
    $assigned = $record['school_id'] ?? null;
    $schoolName = $assigned === null ? '' : (campusQuery('SELECT name FROM Schools WHERE id = ?', [$assigned])->fetchColumn() ?: 'Escuela #' . $assigned);
    $schools = $showForm && $assigned === null ? campusQuery(
        "SELECT id, name FROM Schools WHERE school_status = 'Activo' ORDER BY name, id"
    )->fetchAll(PDO::FETCH_ASSOC) : [];

    campusScreen('Programas de estudio', static function () use ($id, $form, $notice, $error, $showForm, $records, $assigned, $schoolName, $schools): void {
        ?>
  <p class="portal-notice campus-catalog-alert" data-catalog-alert role="status" hidden></p>
  <div data-catalog-content data-catalog-url="<?= campusEscape(CAMPUS_STUDY_PROGRAMS_URL) ?>">
  <?php if ($notice !== '') { ?>
    <p class="portal-notice campus-update-notice--<?= $error ? 'error' : 'success' ?>" role="<?= $error ? 'alert' : 'status' ?>"><?= campusEscape($notice) ?></p>
  <?php } ?>
  <div data-catalog-list>
  <h2>Programas de estudio registrados</h2>
  <?php if ($records === []) { ?>
    <p>Todavía no hay programas de estudio registrados.</p>
  <?php } else { ?>
    <table class="portal-table campus-catalog-table">
      <thead><tr><th scope="col">Registro</th><th scope="col">Acciones</th></tr></thead>
      <tbody>
    <?php foreach ($records as $program) { ?>
      <tr>
        <td>
          <strong><?= campusEscape($program['name']) ?></strong>
          <p><?= campusEscape(implode(' · ', [$program['school'] ?? 'Escuela sin registro', $program['level'], $program['status']])) ?></p>
        </td>
        <td><?php campusCatalogActions(CAMPUS_STUDY_PROGRAMS_URL, 'formulario-programa-estudio', 'guardar-programa-estudio', 'study_program_id', (int) $program['id'], $program['name'], $program['status'] === 'Activo'); ?></td>
      </tr>
    <?php } ?>
      </tbody>
    </table>
  <?php } ?>
    <p><a class="campus-catalog-add" data-catalog-link href="<?= campusEscape(CAMPUS_STUDY_PROGRAMS_URL . '&nuevo=1#formulario-programa-estudio') ?>">Agregar</a></p>
  </div>
    <?php if ($showForm) { ?>
    <section data-catalog-editor>
  <h2 id="formulario-programa-estudio"><?= $id === null ? 'Agregar programa de estudio' : 'Editar programa de estudio' ?></h2>
  <?php if ($assigned === null && $schools === []) { ?>
    <p>Registra o reactiva una escuela para asignarle un programa de estudio.</p>
    <a href="<?= campusEscape(CAMPUS_SCHOOLS_URL) ?>">Ir a Escuelas</a>
  <?php } else { ?>
    <form class="portal-form campus-catalog-form" method="post" action="campus.php?vista=guardar-programa-estudio">
      <?php campusCsrfField(); ?>
      <?php if ($id !== null) { ?><input type="hidden" name="study_program_id" value="<?= $id ?>"><?php } ?>
      <div>
        <?php if ($assigned !== null) { ?>
          <strong>Escuela</strong>
          <p><?= campusEscape($schoolName) ?></p>
          <input type="hidden" name="school_id" value="<?= (int) $assigned ?>">
        <?php } else { ?>
          <label for="programa-estudio-escuela">Escuela</label>
          <select id="programa-estudio-escuela" name="school_id" required>
            <option value="">Seleccionar escuela</option>
            <?php foreach ($schools as $school) { ?>
              <option value="<?= (int) $school['id'] ?>"<?= (string) $school['id'] === (string) ($form['school_id'] ?? '') ? ' selected' : '' ?>>
                <?= campusEscape($school['name']) ?>
              </option>
            <?php } ?>
          </select>
        <?php } ?>
      </div>
      <div>
        <label for="programa-estudio-nombre">Nombre</label>
        <input id="programa-estudio-nombre" name="name" value="<?= campusEscape($form['name'] ?? '') ?>" maxlength="255" required>
      </div>
      <?php foreach (['level' => ['Nivel educativo', CAMPUS_STUDY_LEVELS], 'status' => ['Estado', ['Activo', 'Inactivo']]] as $field => [$label, $options]) { ?>
        <div>
          <label for="programa-estudio-<?= $field ?>"><?= campusEscape($label) ?></label>
          <select id="programa-estudio-<?= $field ?>" name="<?= $field ?>" required>
            <?php if ($field === 'level') { ?><option value="">Seleccionar nivel</option><?php } ?>
            <?php foreach ($options as $option) { ?>
              <option value="<?= campusEscape($option) ?>"<?= $option === ($form[$field] ?? '') ? ' selected' : '' ?>><?= campusEscape($option) ?></option>
            <?php } ?>
          </select>
        </div>
      <?php } ?>
      <?php foreach (['description' => 'Descripción', 'graduate_profile' => 'Perfil de egreso'] as $field => $label) { ?>
        <div class="campus-program-description">
          <label for="programa-estudio-<?= $field ?>"><?= campusEscape($label) ?></label>
          <textarea id="programa-estudio-<?= $field ?>" name="<?= $field ?>" rows="4"><?= campusEscape($form[$field] ?? '') ?></textarea>
        </div>
      <?php } ?>
      <div class="campus-catalog-form-actions">
        <button type="submit"><?= $id === null ? 'Agregar programa de estudio' : 'Guardar cambios' ?></button>
        <a data-catalog-link href="<?= campusEscape(CAMPUS_STUDY_PROGRAMS_URL) ?>">Cancelar</a>
      </div>
    </form>
  <?php } ?>
    </section>
    <?php } ?>
  </div>
        <?php
    }, $admin, 'programas');
}
