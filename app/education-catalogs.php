<?php
declare(strict_types=1);

const CAMPUS_EDUCATION_CATALOGS = [
    'academias' => ['Academies', 'guardar-academia', 'program_id', 'Carrera', [
        'name' => ['Nombre', 'short', true],
        'description' => ['Descripción', 'text', false],
        'status' => ['Estado', ['Activo', 'Inactivo'], true],
    ]],
    'materias' => ['CourseSubjects', 'guardar-materia', 'academy_id', 'Academia', [
        'name' => ['Nombre', 'short', true],
        'grade' => ['Grado', ['Primero', 'Segundo', 'Tercero', 'Cuarto', 'Quinto', 'Sexto'], true],
        'start_date' => ['Fecha de inicio', 'date', true],
        'end_date' => ['Fecha de término', 'date', true],
        'credits' => ['Créditos', 'int', true],
        'hours' => ['Horas totales', 'int', true],
        'hours_per_week' => ['Horas por semana', 'int', true],
        'course_type' => ['Tipo de curso', ['Gratuito', 'Pagado'], true],
        'cost' => ['Costo', 'money', false],
        'cost_of_material_per_hour' => ['Costo de material por hora', 'money', false],
        'paypal' => ['Referencia de PayPal', 'text', false],
        'description' => ['Descripción', 'text', false],
        'general_objective' => ['Objetivo general', 'text', false],
        'specific_objective' => ['Objetivo específico', 'text', false],
        'status' => ['Estado', ['Activo', 'Inactivo'], true],
    ]],
    'biblioteca' => ['LinksLibrary', 'guardar-recurso', 'school_id', 'Escuela', [
        'document_name' => ['Nombre del recurso', 'short', true],
        'link' => ['Enlace', 'url', true],
        'educational_level' => ['Nivel educativo', ['Preescolar', 'Primaria', 'Secundaria', 'Preparatoria', 'Universidad', 'Posgrado', 'Doctorado'], true],
        'status' => ['Estado', ['Pendiente', 'Activo', 'Inactivo'], true],
    ]],
];

function campusEducationSection(string $view): ?string
{
    foreach (CAMPUS_EDUCATION_CATALOGS as $section => [, $action]) {
        if ($view === $action) {
            return $section;
        }
    }
    return null;
}

function campusEducationId(mixed $value): int
{
    $id = is_string($value) ? filter_var($value, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 2147483647],
    ]) : false;
    if ($id === false) {
        throw new CampusError('Selecciona un registro válido.');
    }
    return $id;
}

function campusEducationUrl(string $section): string
{
    return 'campus.php?vista=modulo&seccion=' . $section;
}

function campusEducationRecords(string $section, ?int $id = null): array
{
    [$table, , , , $fields] = CAMPUS_EDUCATION_CATALOGS[$section];
    $names = $id !== null ? array_keys($fields) : match ($section) {
        'academias' => ['name', 'status'],
        'materias' => ['name', 'grade', 'status'],
        'biblioteca' => ['document_name', 'link', 'educational_level', 'status'],
    };
    $columns = implode(', ', array_map(static fn (string $column): string => 'r.' . $column, $names));
    [$context, $joins] = match ($section) {
        'academias' => ["CONCAT_WS(' · ', p.name, s.name)",
            'LEFT JOIN Programs p ON p.id = r.program_id LEFT JOIN Schools s ON s.id = p.school_id'],
        'materias' => ["CONCAT_WS(' · ', a.name, p.name, s.name)",
            'LEFT JOIN Academies a ON a.id = r.academy_id LEFT JOIN Programs p ON p.id = r.program_id LEFT JOIN Schools s ON s.id = p.school_id'],
        'biblioteca' => ['s.name', 'LEFT JOIN Schools s ON s.id = r.school_id'],
    };
    $order = match ($section) {
        'materias' => 'r.id',
        'biblioteca' => 'r.document_name, r.id',
        'academias' => 'r.name, r.id',
    };
    $sql = "SELECT r.id, $columns, $context AS context_label FROM $table r $joins";
    if ($id === null) {
        return campusQuery("$sql ORDER BY $order")->fetchAll(PDO::FETCH_ASSOC);
    }
    $row = campusQuery("$sql WHERE r.id = ?", [$id])->fetch(PDO::FETCH_ASSOC);
    if ($row === false) {
        throw new CampusError('El registro solicitado ya no existe.', 404);
    }
    return $row;
}

function campusEducationParents(string $section): array
{
    $sql = match ($section) {
        'academias' => "SELECT p.id, CONCAT_WS(' · ', p.name, s.name) AS label FROM Programs p
            JOIN Schools s ON s.id = p.school_id AND s.school_status = 'Activo'
            WHERE p.program_status = 'Activo' ORDER BY s.name, p.name, p.id",
        'materias' => "SELECT a.id, CONCAT_WS(' · ', a.name, p.name, s.name) AS label FROM Academies a
            JOIN Programs p ON p.id = a.program_id AND p.program_status = 'Activo'
            JOIN Schools s ON s.id = p.school_id AND s.school_status = 'Activo'
            WHERE a.status = 'Activo' ORDER BY s.name, p.name, a.name, a.id",
        'biblioteca' => "SELECT id, name AS label FROM Schools WHERE school_status = 'Activo' ORDER BY name, id",
    };
    return campusQuery($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function campusEducationHttpUrl(string $value): bool
{
    return filter_var($value, FILTER_VALIDATE_URL) !== false && preg_match('~\Ahttps?://~i', $value) === 1;
}

function campusEducationValue(string $raw, string $label, string|array $type, bool $required): string|int|null
{
    $value = trim($raw);
    if ($value === '') {
        if ($required) {
            throw new CampusError('Completa el campo «' . $label . '».');
        }
        return null;
    }
    $normalized = match (true) {
        is_array($type) => in_array($value, $type, true) ? $value : false,
        $type === 'short' => preg_match('/\A[\x{0020}-\x{D7FF}\x{E000}-\x{FFFF}]{1,255}\z/u', $value) === 1 ? $value : false,
        $type === 'text' => strlen($value) <= 65535 && preg_match('/\A[\x{0009}\x{000A}\x{000D}\x{0020}-\x{D7FF}\x{E000}-\x{FFFF}]+\z/u', $value) === 1 ? $value : false,
        $type === 'url' => strlen($value) <= 65535 && campusEducationHttpUrl($value) ? $value : false,
        $type === 'int' => filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 2147483647]]),
        $type === 'money' => preg_match('/\A[0-9]{1,8}(?:[.,][0-9]{1,2})?\z/', $value) === 1 ? str_replace(',', '.', $value) : false,
        $type === 'date' => preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $value, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $value : false,
    };
    if ($normalized === false) {
        throw new CampusError('Revisa el valor del campo «' . $label . '».');
    }
    return $normalized;
}

function campusSaveEducationRecord(string $section, ?int $id, array $form, int $actor): void
{
    [$table, , $parent, , $fields] = CAMPUS_EDUCATION_CATALOGS[$section];
    $values = [];
    foreach ($fields as $field => [$label, $type, $required]) {
        $values[$field] = campusEducationValue($form[$field] ?? '', $label, $type, $required);
    }
    if ($section === 'materias' && $values['end_date'] < $values['start_date']) {
        throw new CampusError('La fecha de término debe ser igual o posterior a la fecha de inicio.');
    }
    $columns = array_keys($fields);
    $params = array_values($values);
    if ($id !== null) {
        $set = implode(' = ?, ', $columns) . ' = ?';
        $params[] = $id;
        if (campusQuery("UPDATE $table SET $set WHERE id = ?", $params)->rowCount() === 0) {
            campusEducationRecords($section, $id);
        }
        return;
    }

    $parentId = campusEducationId($form[$parent] ?? '');
    $columnSql = implode(', ', $columns);
    $valueSql = implode(', ', array_fill(0, count($params), '?'));
    [$relations, $selection, $source] = match ($section) {
        'academias' => ['program_id', 'p.id', "FROM Programs p JOIN Schools s ON s.id = p.school_id
            WHERE p.id = ? AND p.program_status = 'Activo' AND s.school_status = 'Activo'"],
        'materias' => ['academy_id, program_id', 'a.id, p.id', "FROM Academies a
            JOIN Programs p ON p.id = a.program_id JOIN Schools s ON s.id = p.school_id
            WHERE a.id = ? AND a.status = 'Activo' AND p.program_status = 'Activo' AND s.school_status = 'Activo'"],
        'biblioteca' => ['school_id', 's.id', "FROM Schools s WHERE s.id = ? AND s.school_status = 'Activo'"],
    };
    array_push($params, $actor, $parentId);
    if (campusQuery(
        "INSERT INTO $table ($columnSql, user_id, $relations) SELECT $valueSql, ?, $selection $source",
        $params
    )->rowCount() !== 1) {
        throw new CampusError('La opción seleccionada ya no está activa. Elige otra.');
    }
}

function campusEducationScreen(
    string $section,
    array $admin,
    ?int $id,
    array $form,
    string $notice = '',
    bool $error = false,
    bool $showForm = false
): void {
    [, $action, $parent, $parentLabel, $fields] = CAMPUS_EDUCATION_CATALOGS[$section];
    $url = campusEducationUrl($section);
    $title = campusAdminModule($section);
    $records = campusEducationRecords($section);
    $parents = $showForm && $id === null ? campusEducationParents($section) : [];
    $record = $showForm && $id !== null ? campusEducationRecords($section, $id) : [];
    if ($form === []) {
        $form = $id === null ? ['status' => $section === 'biblioteca' ? 'Pendiente' : 'Activo'] : $record;
    }

    campusScreen($title, static function () use (
        $id, $form, $notice, $error, $showForm, $records, $parents, $record, $section, $action, $parent, $parentLabel, $fields, $url
    ): void {
        ?>
  <p class="portal-notice campus-catalog-alert" data-catalog-alert role="status" hidden></p>
  <div data-catalog-content data-catalog-url="<?= campusEscape($url) ?>">
    <?php if ($notice !== '') { ?>
      <p class="portal-notice campus-update-notice--<?= $error ? 'error' : 'success' ?>" role="<?= $error ? 'alert' : 'status' ?>"><?= campusEscape($notice) ?></p>
    <?php } ?>
    <div data-catalog-list>
      <?php if ($records === []) { ?>
        <p>Todavía no hay registros.</p>
      <?php } else { ?>
        <table class="portal-table campus-catalog-table">
          <thead><tr><th scope="col">Registro</th><th scope="col">Acciones</th></tr></thead>
          <tbody>
            <?php foreach ($records as $row) {
                $name = $row['name'] ?? $row['document_name'];
                $details = array_filter([$row['context_label'], $row['grade'] ?? $row['educational_level'] ?? '', $row['status']]);
                ?>
              <tr>
                <td>
                  <strong><?= campusEscape($name) ?></strong>
                  <?php if ($section === 'materias') { ?><p>ID <?= (int) $row['id'] ?></p><?php } ?>
                  <p><?= campusEscape(implode(' · ', $details)) ?></p>
                  <?php if ($section === 'biblioteca' && campusEducationHttpUrl($row['link'])) { ?>
                    <p><a href="<?= campusEscape($row['link']) ?>" target="_blank" rel="noopener noreferrer">Abrir recurso</a></p>
                  <?php } ?>
                </td>
                <td><?php campusCatalogActions($url, 'formulario-educativo', $action, 'record_id', (int) $row['id'], $name, $row['status'] !== 'Inactivo'); ?></td>
              </tr>
            <?php } ?>
          </tbody>
        </table>
      <?php } ?>
      <p><a class="campus-catalog-add" data-catalog-link href="<?= campusEscape($url . '&nuevo=1#formulario-educativo') ?>">Agregar</a></p>
    </div>
    <?php if ($showForm) { ?>
      <section data-catalog-editor>
        <h2 id="formulario-educativo"><?= $id === null ? 'Agregar registro' : 'Editar registro' ?></h2>
        <?php if ($id === null && $parents === []) { ?>
          <p>Da de alta o reactiva un registro de «<?= campusEscape($parentLabel) ?>» para continuar.</p>
          <a data-catalog-link href="<?= campusEscape($url) ?>">Cancelar</a>
        <?php } else { ?>
          <form class="portal-form campus-catalog-form" method="post" action="<?= campusEscape('campus.php?vista=' . $action) ?>">
            <?php campusCsrfField(); ?>
            <?php if ($id !== null) { ?>
              <input type="hidden" name="record_id" value="<?= $id ?>">
              <p><?= campusEscape($record['context_label'] ?: 'Sin vínculo registrado') ?></p>
            <?php } else { ?>
              <div>
                <label for="educativo-vinculo"><?= campusEscape($parentLabel) ?></label>
                <select id="educativo-vinculo" name="<?= $parent ?>" required>
                  <option value="">Seleccionar</option>
                  <?php foreach ($parents as $option) { ?>
                    <option value="<?= (int) $option['id'] ?>"<?= (string) $option['id'] === (string) ($form[$parent] ?? '') ? ' selected' : '' ?>><?= campusEscape($option['label']) ?></option>
                  <?php } ?>
                </select>
              </div>
            <?php } ?>
            <?php foreach ($fields as $field => [$label, $type, $required]) {
                $value = (string) ($form[$field] ?? '');
                ?>
              <div<?= $type === 'text' ? ' class="campus-program-description"' : '' ?>>
                <label for="educativo-<?= $field ?>"><?= campusEscape($label) ?></label>
                <?php if (is_array($type)) { ?>
                  <select id="educativo-<?= $field ?>" name="<?= $field ?>" required>
                    <option value="">Seleccionar</option>
                    <?php foreach ($type as $option) { ?>
                      <option value="<?= campusEscape($option) ?>"<?= $option === $value ? ' selected' : '' ?>><?= campusEscape($option) ?></option>
                    <?php } ?>
                  </select>
                <?php } elseif ($type === 'text') { ?>
                  <textarea id="educativo-<?= $field ?>" name="<?= $field ?>" rows="3"><?= campusEscape($value) ?></textarea>
                <?php } else { ?>
                  <input id="educativo-<?= $field ?>" name="<?= $field ?>"
                    type="<?= match ($type) { 'date' => 'date', 'url' => 'url', 'int' => 'number', default => 'text' } ?>"
                    <?= $type === 'short' ? 'maxlength="255"' : '' ?>
                    <?= $type === 'int' ? 'min="0" max="2147483647" step="1"' : '' ?>
                    <?= $type === 'money' ? 'inputmode="decimal"' : '' ?>
                    value="<?= campusEscape($value) ?>"<?= $required ? ' required' : '' ?>>
                <?php } ?>
              </div>
            <?php } ?>
            <div class="campus-catalog-form-actions">
              <button type="submit"><?= $id === null ? 'Agregar' : 'Guardar cambios' ?></button>
              <a data-catalog-link href="<?= campusEscape($url) ?>">Cancelar</a>
            </div>
          </form>
        <?php } ?>
      </section>
    <?php } ?>
  </div>
        <?php
    }, $admin, $section);
}
