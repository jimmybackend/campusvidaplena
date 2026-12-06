<?php
declare(strict_types=1);

const CAMPUS_SCHOOLS_URL = 'campus.php?vista=modulo&seccion=escuelas';
const CAMPUS_SCHOOL_FIELDS = [
    'name' => ['Nombre de la escuela', 255, 'text'],
    'school_type' => ['Nivel educativo', ['Preescolar', 'Primaria', 'Secundaria', 'Preparatoria', 'Universidad', 'Posgrado', 'Doctorado']],
    'address' => ['Domicilio', 255, 'text'],
    'city' => ['Ciudad', 255, 'text'],
    'state' => ['Estado o provincia', 255, 'text'],
    'country' => ['País', 255, 'text'],
    'postalcode' => ['Código postal', 10, 'text'],
    'phone' => ['Teléfono', 15, 'tel'],
    'email' => ['Correo electrónico', 255, 'email'],
    'website' => ['Sitio web', 255, 'url'],
    'school_status' => ['Estado de la escuela', ['Activo', 'Inactivo']],
];

function campusSchoolRecordId(mixed $value): int
{
    if (!is_string($value)) {
        throw new CampusError('Selecciona una escuela válida.');
    }
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    if ($id === false) {
        throw new CampusError('Selecciona una escuela válida.');
    }
    return $id;
}

function campusSchoolRecord(int $id): array
{
    $columns = implode(', ', array_keys(CAMPUS_SCHOOL_FIELDS));
    $school = campusQuery("SELECT $columns FROM Schools WHERE id = ?", [$id])->fetch(PDO::FETCH_ASSOC);
    if ($school === false) {
        throw new CampusError('La escuela solicitada ya no existe.', 404);
    }
    return $school;
}

function campusSaveSchool(?int $id, array $form): void
{
    $values = [];
    foreach (CAMPUS_SCHOOL_FIELDS as $field => [$label, $rule]) {
        $value = trim($form[$field] ?? '');
        if ($value === '' && in_array($field, ['name', 'school_status'], true)) {
            throw new CampusError('Completa el campo «' . $label . '».');
        }
        if ($value === '') {
            $values[$field] = null;
            continue;
        }
        if (is_array($rule)) {
            if (!in_array($value, $rule, true)) {
                throw new CampusError('Selecciona una opción válida para «' . $label . '».');
            }
        } elseif (preg_match('/\A[\x{0020}-\x{D7FF}\x{E000}-\x{FFFF}]{1,' . $rule . '}\z/u', $value) !== 1) {
            throw new CampusError('Revisa los caracteres y la longitud del campo «' . $label . '».');
        }
        $values[$field] = $value;
    }

    if ($values['email'] !== null && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        throw new CampusError('Escribe un correo electrónico válido.');
    }
    if ($values['website'] !== null
        && (!filter_var($values['website'], FILTER_VALIDATE_URL) || !preg_match('~\Ahttps?://~i', $values['website']))) {
        throw new CampusError('Escribe un sitio web que comience con https:// o http://.');
    }
    if ($id !== null && $id === campusSchool() && $values['school_status'] === 'Inactivo') {
        throw new CampusError('La escuela principal recibe el registro público de alumnos y debe permanecer activa.');
    }

    $fields = array_keys($values);
    $parameters = array_values($values);
    if ($id === null) {
        $columns = implode(', ', $fields);
        $placeholders = implode(', ', array_fill(0, count($fields), '?'));
        campusQuery("INSERT INTO Schools ($columns) VALUES ($placeholders)", $parameters);
        return;
    }

    $assignments = implode(' = ?, ', $fields) . ' = ?';
    $parameters[] = $id;
    if (campusQuery("UPDATE Schools SET $assignments WHERE id = ?", $parameters)->rowCount() === 0) {
        campusSchoolRecord($id);
    }
}

function campusSchoolsScreen(array $admin, ?int $id, array $form, string $notice = '', bool $error = false, bool $showForm = false): void
{
    $schools = campusQuery(
        'SELECT id, name, school_type, school_status FROM Schools ORDER BY name, id'
    )->fetchAll(PDO::FETCH_ASSOC);
    $defaultSchool = campusSchool();

    campusScreen('Escuelas', static function () use ($id, $form, $notice, $error, $showForm, $schools, $defaultSchool): void {
        ?>
  <p class="portal-notice campus-catalog-alert" data-catalog-alert role="status" hidden></p>
  <div data-catalog-content data-catalog-url="<?= campusEscape(CAMPUS_SCHOOLS_URL) ?>">
  <?php if ($notice !== '') { ?>
    <p class="portal-notice campus-update-notice--<?= $error ? 'error' : 'success' ?>" role="<?= $error ? 'alert' : 'status' ?>"><?= campusEscape($notice) ?></p>
  <?php } ?>
  <div data-catalog-list>
  <h2>Escuelas registradas</h2>
  <?php if ($schools === []) { ?>
    <p>Todavía no hay escuelas registradas.</p>
  <?php } else { ?>
    <table class="portal-table campus-catalog-table">
      <thead><tr><th scope="col">Registro</th><th scope="col">Acciones</th></tr></thead>
      <tbody>
    <?php foreach ($schools as $school) {
        $schoolId = (int) $school['id'];
        ?>
      <tr>
        <td>
          <strong><?= campusEscape($school['name']) ?></strong>
          <p><?= campusEscape(implode(' · ', array_filter([
              'ID ' . $schoolId, $school['school_type'], $school['school_status'],
              $schoolId === $defaultSchool ? 'Registro público' : '',
          ]))) ?></p>
        </td>
        <td><?php campusCatalogActions(CAMPUS_SCHOOLS_URL, 'formulario-escuela', 'guardar-escuela', 'school_id', $schoolId, $school['name'], $school['school_status'] === 'Activo' && $schoolId !== $defaultSchool); ?></td>
      </tr>
    <?php } ?>
      </tbody>
    </table>
  <?php } ?>
    <p><a class="campus-catalog-add" data-catalog-link href="<?= campusEscape(CAMPUS_SCHOOLS_URL . '&nuevo=1#formulario-escuela') ?>">Agregar</a></p>
  </div>
    <?php if ($showForm) { ?>
    <section data-catalog-editor>
  <h2 id="formulario-escuela"><?= $id === null ? 'Agregar escuela' : 'Editar escuela' ?></h2>
  <form class="portal-form campus-catalog-form" method="post" action="campus.php?vista=guardar-escuela">
    <?php campusCsrfField(); ?>
    <?php if ($id !== null) { ?><input type="hidden" name="school_id" value="<?= $id ?>"><?php } ?>
    <?php foreach (CAMPUS_SCHOOL_FIELDS as $field => $settings) {
        [$label, $rule] = $settings;
        $value = $form[$field] ?? '';
        $required = in_array($field, ['name', 'school_status'], true) ? ' required' : '';
        ?>
      <div>
        <label for="escuela-<?= $field ?>"><?= campusEscape($label) ?></label>
        <?php if (is_array($rule)) { ?>
          <select id="escuela-<?= $field ?>" name="<?= $field ?>"<?= $required ?>>
            <?php if ($field === 'school_type') { ?><option value="">Seleccionar</option><?php } ?>
            <?php foreach ($rule as $option) {
                if ($field === 'school_status' && $id === $defaultSchool && $option === 'Inactivo') {
                    continue;
                }
                ?>
              <option value="<?= campusEscape($option) ?>"<?= $option === $value ? ' selected' : '' ?>><?= campusEscape($option) ?></option>
            <?php } ?>
          </select>
        <?php } else { ?>
          <input id="escuela-<?= $field ?>" name="<?= $field ?>" type="<?= $settings[2] ?>"
            maxlength="<?= $rule ?>" value="<?= campusEscape($value) ?>"<?= $required ?>>
        <?php } ?>
      </div>
    <?php } ?>
    <div class="campus-catalog-form-actions">
      <button type="submit"><?= $id === null ? 'Agregar escuela' : 'Guardar cambios' ?></button>
      <a data-catalog-link href="<?= campusEscape(CAMPUS_SCHOOLS_URL) ?>">Cancelar</a>
    </div>
  </form>
    </section>
    <?php } ?>
  </div>
        <?php
    }, $admin, 'escuelas');
}
