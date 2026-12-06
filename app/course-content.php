<?php
declare(strict_types=1);

const CAMPUS_CONTENT_URL = 'campus.php?vista=modulo&seccion=contenido';
const CAMPUS_CONTENT_WRITES = ['agregar-contenido', 'agregar-recurso-contenido', 'ordenar-recurso-contenido'];
const CAMPUS_CONTENT_OPTIONS = [
    'topic_type' => [
        'Introduccion',
        'Tema',
        'Subtema',
        'Contenido',
        'Ejercicios',
        'Evaluaciones',
        'Casos de Estudio',
        'Recursos Adicionales',
        'Practicas Recomendadas',
        'Referencias',
        'Bibliografias',
    ],
    'stage' => [
        'Mensual',
        'Bimestre 1',
        'Bimestre 2',
        'Trimestre 1',
        'Trimestre 2',
        'Trimestre 3',
        'Cuatrimestre 1',
        'Cuatrimestre 2',
        'Cuatrimestre 3',
        'Cuatrimestre 4',
        'Semestre 1',
        'Semestre 2',
        'Módulo 1',
        'Módulo 2',
        'Módulo 3',
        'Módulo 4',
        'Módulo 5',
        'Módulo 6',
        'Subcompetencia 1',
        'Subcompetencia 2',
        'Subcompetencia 3',
        'Subcompetencia 4',
        'Producto Final',
        'Evidencia',
    ],
    'approaches' => [
        'Diseño de Actividades Significativas',
        'Preguntas Reflexivas',
        'Discusiones en Grupo',
        'Evaluación Formativa',
        'Feedback Constructivo',
        'Variedad de Recursos',
    ],
    'teaching_methodology' => [
        'Aprendizaje Activo',
        'Aprendizaje Basado en Competencias',
        'Aprendizaje Basado en Proyectos',
        'Aprendizaje Basado en Problemas',
        'Aprendizaje Cooperativo',
        'Aprendizaje en Línea',
        'Aprendizaje Experiencial',
        'Aprendizaje Híbrido',
        'Aprendizaje Invertido',
        'Clases Magistrales',
        'Evaluación Formativa',
        'Flipped Classroom',
        'Gamificación',
        'Metodología Científica',
        'Metodología del Caso',
        'Metodología Inductiva',
        'Metodología Deductiva',
        'Peer Teaching',
        'Socrática',
        'Simulaciones Educativas',
        'Tutoría Personalizada',
        'Tutoría entre Pares',
        'Tutoría en Grupo',
        'Tutoría en Línea',
        'Tutoría Tradicional',
        'Uso de Laboratorios Virtuales',
        'Uso de Recursos Audiovisuales',
        'Uso de Recursos Multimedia',
        'Uso de TIC en el Aula',
    ],
    'activities' => [
        'Análisis de Casos',
        'Aplicación Práctica',
        'Aprendizaje Colaborativo',
        'Aprendizaje Individual',
        'Debate',
        'Demostración',
        'Ejercicios de Práctica',
        'Ejercicios Escritos',
        'Evaluación Continua',
        'Evaluación de Desempeño',
        'Evaluación Formativa',
        'Investigación Independiente',
        'Juegos Educativos',
        'Lectura y Resumen',
        'Mentoría',
        'Presentaciones',
        'Proyectos Grupales',
        'Proyectos Individuales',
        'Pruebas y Exámenes',
        'Revisión de Literatura',
        'Sesiones de Discusión',
        'Simulaciones',
        'Tareas Escritas',
        'Trabajo de Campo',
        'Trabajo en Laboratorio',
        'Tutoría Personalizada',
        'Tutoría en Grupo',
        'Tutoría en Línea',
        'Uso de Herramientas Digitales',
        'Uso de Recursos Multimedia',
        'Visitas Educativas',
    ],
    'resource_type' => [
        'Enlace',
        'Archivo',
        'Otro',
        'Contenido en Línea',
        'Videos y Multimedia',
        'Imágenes y Gráficos',
        'Simulaciones y Juegos Educativos',
        'Plataformas de Aprendizaje en Línea',
        'Bases de Datos y Recursos de Investigación',
        'Herramientas de Productividad',
        'Plataformas de Colaboración',
        'Contenido Generado por el Usuario',
        'Realidad Virtual',
        'Realidad Aumentada',
        'Contenido Abierto',
        'Aplicaciones Móviles Educativas',
        'Podcasts y Audiolibros',
        'Cursos en Línea Masivos',
        'Recursos de Programación y Desarrollo Web',
        'Plataformas de Evaluación y Retroalimentación',
        'Recursos de Ciencias y Matemáticas Interactivas',
        'Diccionarios y Traductores en Línea',
        'Recursos de Arte y Creatividad',
        'Bibliotecas Digitales y Archivos Históricos',
    ],
];

const CAMPUS_CONTENT_TEXT = [
    'description' => 'Contenido o descripción',
    'learning_objective' => 'Objetivo de aprendizaje',
    'competencies' => 'Competencias',
    'skills' => 'Habilidades',
    'additional_resources' => 'Recursos adicionales',
    'evaluation_and_feedback' => 'Evaluación y retroalimentación',
    'tools_and_technology' => 'Herramientas y tecnología',
];

function campusContentUrl(int $course, ?int $content = null): string
{
    return CAMPUS_CONTENT_URL . '&curso=' . $course . ($content === null ? '' : '&contenido=' . $content);
}

function campusContentIndex(string $raw, bool $content = false): string
{
    $value = str_replace(',', '.', trim($raw));
    // FLOAT tiene menos precisión que DOUBLE. Conserva seis cifras significativas en el temario.
    $pattern = $content ? '/\A[0-9]{1,6}(?:\.[0-9]{1,5})?\z/' : '/\A[0-9]{1,9}(?:\.[0-9]{1,6})?\z/';
    $significant = strlen(ltrim(rtrim(str_replace('.', '', $value), '0'), '0'));
    if (preg_match($pattern, $value) !== 1 || ($content && $significant > 6)) {
        throw new CampusError('Escribe un índice numérico, por ejemplo 1.3.');
    }
    return $value;
}

function campusContentCourse(int $course): array
{
    $record = campusQuery('SELECT id, name, start_date, end_date FROM CourseSubjects WHERE id = ?', [$course])->fetch(PDO::FETCH_ASSOC);
    if ($record === false) {
        throw new CampusError('El curso solicitado no está disponible.', 404);
    }
    return $record;
}

function campusContentEntry(int $course, int $content): array
{
    $record = campusQuery(
        'SELECT id, name, description FROM CourseContents WHERE id = ? AND course_id = ?',
        [$content, $course]
    )->fetch(PDO::FETCH_ASSOC);
    if ($record === false) {
        throw new CampusError('La entrada no pertenece al curso seleccionado.', 404);
    }
    return $record;
}

function campusContentLocation(string $input): ?string
{
    $value = trim($input);
    if ($value === '' || preg_match('/[\x00-\x20\x7f]/', $value) || str_contains($value, '\\')) {
        return null;
    }
    if (str_starts_with($value, '/') && !str_starts_with($value, '//')) {
        return $value;
    }
    return campusEducationHttpUrl($value) ? $value : null;
}

function campusContentEmbed(string $url): ?string
{
    $parts = parse_url($url);
    if ($parts === false || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
        return null;
    }
    $host = strtolower($parts['host'] ?? '');
    $path = $parts['path'] ?? '';
    parse_str($parts['query'] ?? '', $query);
    $video = null;
    if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'www.youtube-nocookie.com', 'youtube-nocookie.com'], true)) {
        if (preg_match('~\A/(?:embed|shorts|live)/([A-Za-z0-9_-]{11})/?\z~', $path, $matches)) {
            $video = $matches[1];
        } elseif ($path === '/watch' && is_string($query['v'] ?? null)) {
            $video = $query['v'];
        }
    } elseif ($host === 'youtu.be') {
        $video = ltrim($path, '/');
    }
    if ($video !== null && preg_match('/\A[A-Za-z0-9_-]{11}\z/', $video)) {
        return 'https://www.youtube-nocookie.com/embed/' . $video . '?autoplay=0';
    }
    if (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)
        && preg_match('~\A/(?:video/)?([0-9]{1,20})(?:/([a-zA-Z0-9]+))?/?\z~', $path, $matches)) {
        $hash = $matches[2] ?? $query['h'] ?? null;
        $hashQuery = is_string($hash) && preg_match('/\A[a-zA-Z0-9]+\z/', $hash) ? '&h=' . $hash : '';
        return 'https://player.vimeo.com/video/' . $matches[1] . '?autoplay=0' . $hashQuery;
    }
    return null;
}

function campusContentResourceUrl(string $input): ?string
{
    $decoded = trim(html_entity_decode($input, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if (preg_match('~\A<iframe\b[^>]*?\s+src\s*=\s*(["\x27])(.*?)\1[^>]*>\s*</iframe>\s*\z~is', $decoded, $matches)) {
        $src = campusContentLocation($matches[2]);
        return $src === null ? null : campusContentEmbed($src);
    }
    return campusContentLocation($input);
}

function campusSaveCourseContent(string $view, int $course, ?int $content, int $actor): string
{
    campusContentCourse($course);
    if ($content !== null) {
        campusContentEntry($course, $content);
    }
    if ($view === 'agregar-contenido') {
        $index = campusContentIndex(campusPost('indexes'), true);
        $values = [
            'name' => campusEducationValue(campusPost('name'), 'Nombre', 'short', true),
            'topic_type' => campusEducationValue(campusPost('topic_type'), 'Tipo', CAMPUS_CONTENT_OPTIONS['topic_type'], true),
            'stage' => campusEducationValue(campusPost('stage'), 'Etapa', CAMPUS_CONTENT_OPTIONS['stage'], true),
            'start_date' => campusEducationValue(campusPost('start_date'), 'Fecha de inicio', 'date', true),
            'end_date' => campusEducationValue(campusPost('end_date'), 'Fecha de término', 'date', true),
            'hours' => campusEducationValue(campusPost('hours'), 'Horas', 'int', true),
            'status' => campusEducationValue(campusPost('status'), 'Estado', ['Activo', 'Inactivo'], true),
        ];
        if ($values['end_date'] < $values['start_date']) {
            throw new CampusError('La fecha de término debe ser igual o posterior a la fecha de inicio.');
        }
        foreach (CAMPUS_CONTENT_TEXT as $field => $label) {
            $values[$field] = campusEducationValue(campusPost($field), $label, 'text', false);
        }
        foreach (['approaches' => 'Enfoque', 'teaching_methodology' => 'Metodología', 'activities' => 'Actividad'] as $field => $label) {
            $values[$field] = campusEducationValue(campusPost($field), $label, CAMPUS_CONTENT_OPTIONS[$field], false);
        }
        $columns = implode(', ', array_keys($values));
        $args = [$course, $actor, $index, ...array_values($values)];
        $params = implode(', ', array_fill(0, count($args), '?'));
        campusQuery("INSERT INTO CourseContents (course_id, user_id, `indexes`, $columns) VALUES ($params)", $args);
        return 'Contenido agregado.';
    }

    if ($content === null) {
        throw new CampusError('Selecciona la entrada que recibirá el recurso.');
    }
    $index = campusContentIndex(campusPost('indexes'));
    if ($view === 'ordenar-recurso-contenido') {
        $id = campusEducationId($_POST['resource_id'] ?? null);
        $updated = campusQuery('UPDATE ContentResources SET `indexes` = ? WHERE id = ? AND content_id = ?', [$index, $id, $content]);
        if ($updated->rowCount() === 0 && !campusQuery(
            'SELECT id FROM ContentResources WHERE id = ? AND content_id = ?', [$id, $content]
        )->fetchColumn()) {
            throw new CampusError('El recurso no pertenece a esta entrada.', 404);
        }
        return 'Orden del recurso actualizado.';
    }
    $raw = trim(campusPost('resource_url'));
    $url = campusContentResourceUrl($raw);
    if (strlen($raw) > 65535 || ($raw !== '' && $url === null)) {
        throw new CampusError('Usa una URL HTTP o HTTPS, una ruta del Campus o un iframe de YouTube o Vimeo.');
    }
    campusQuery(
        'INSERT INTO ContentResources (content_id, user_id, `indexes`, resource_type, resource_name, resource_url, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$content, $actor, $index,
            campusEducationValue(campusPost('resource_type'), 'Tipo de recurso', CAMPUS_CONTENT_OPTIONS['resource_type'], false),
            campusEducationValue(campusPost('resource_name'), 'Nombre del recurso', 'short', true),
            $url, campusEducationValue(campusPost('status'), 'Estado', ['Activo', 'Inactivo'], true)],
    );
    return 'Recurso agregado.';
}

function campusContentSelect(string $field, string $label, array $options, bool $required = true): void
{
    ?>
    <div>
      <label for="contenidos-<?= $field ?>"><?= campusEscape($label) ?></label>
      <select id="contenidos-<?= $field ?>" name="<?= $field ?>"<?= $required ? ' required' : '' ?>>
        <?php if ($field !== 'status') { ?><option value="">Seleccionar</option><?php } ?>
        <?php foreach ($options as $option) { ?>
          <option value="<?= campusEscape($option) ?>"><?= campusEscape($option === 'Introduccion' ? 'Introducción' : $option) ?></option>
        <?php } ?>
      </select>
    </div>
    <?php
}

function campusContentPostFields(int $course, ?int $content): void
{
    campusCsrfField();
    ?>
    <input type="hidden" name="course_id" value="<?= $course ?>">
    <?php if ($content !== null) { ?><input type="hidden" name="content_id" value="<?= $content ?>"><?php }
}

function campusContentPreview(?string $stored, string $title): void
{
    $url = $stored === null ? null : campusContentResourceUrl($stored);
    if ($url === null) {
        return;
    }
    $embed = campusContentEmbed($url);
    $extension = strtolower(pathinfo(parse_url($url, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
    if ($embed !== null) {
        ?>
        <iframe class="campus-content-player" title="<?= campusEscape($title) ?>" src="<?= campusEscape($embed) ?>"
          sandbox="allow-scripts allow-same-origin allow-presentation" referrerpolicy="strict-origin-when-cross-origin"
          loading="lazy" allowfullscreen></iframe>
        <?php
    } elseif (!str_starts_with(strtolower($url), 'http://')) {
        if (in_array($extension, ['mp4', 'webm', 'ogv'], true)) {
            ?><video class="campus-content-player" controls preload="none" src="<?= campusEscape($url) ?>"></video><?php
        } elseif (in_array($extension, ['mp3', 'm4a', 'ogg', 'wav', 'opus'], true)) {
            ?><audio class="campus-content-player" controls preload="none" src="<?= campusEscape($url) ?>"></audio><?php
        }
    }
    ?><a href="<?= campusEscape($url) ?>" target="_blank" rel="noopener noreferrer">Abrir recurso</a><?php
}

function campusCourseContentScreen(array $admin, ?int $course, ?int $content, string $notice): void
{
    $courses = campusQuery(
        "SELECT c.id, c.name, CONCAT_WS(' · ', p.name, s.name) AS context_label
         FROM CourseSubjects c LEFT JOIN Programs p ON p.id = c.program_id
         LEFT JOIN Schools s ON s.id = p.school_id ORDER BY c.id"
    )->fetchAll(PDO::FETCH_ASSOC);
    $subject = $course === null ? null : campusContentCourse($course);
    $contents = $course === null ? [] : campusQuery(
        'SELECT id, `indexes`, name, stage, topic_type, status FROM CourseContents
         WHERE course_id = ? ORDER BY `indexes`, id',
        [$course]
    )->fetchAll(PDO::FETCH_ASSOC);
    $entry = $course === null || $content === null ? null : campusContentEntry($course, $content);
    $resources = $entry === null ? [] : campusQuery(
        'SELECT id, content_id, user_id, `indexes`, resource_type, resource_name, resource_url, status, creation_date
         FROM ContentResources WHERE content_id = ? ORDER BY COALESCE(`indexes`, id), id',
        [$content]
    )->fetchAll(PDO::FETCH_ASSOC);
    $url = $course === null ? CAMPUS_CONTENT_URL : campusContentUrl($course, $content);
    campusScreen('Contenido', static function () use ($course, $content, $notice, $courses, $subject, $contents, $entry, $resources, $url): void {
        ?>
    <p class="portal-notice campus-catalog-alert" data-catalog-alert role="status" hidden></p>
    <div data-catalog-content data-catalog-url="<?= campusEscape($url) ?>">
      <?php if ($notice !== '') { ?><p class="portal-notice campus-update-notice--success" role="status"><?= campusEscape($notice) ?></p><?php } ?>
      <form class="portal-form" method="get" action="campus.php">
        <input type="hidden" name="vista" value="modulo">
        <input type="hidden" name="seccion" value="contenido">
        <div>
          <label for="contenido-curso">Curso o materia</label>
          <select id="contenido-curso" name="curso" required>
            <option value="">Seleccionar curso</option>
            <?php foreach ($courses as $row) { ?>
              <option value="<?= (int) $row['id'] ?>"<?= (int) $row['id'] === $course ? ' selected' : '' ?>>
                <?= campusEscape($row['name'] . ($row['context_label'] === '' ? '' : ' · ' . $row['context_label'])) ?>
              </option>
            <?php } ?>
          </select>
        </div>
        <div class="campus-catalog-form-actions"><button type="submit">Ver contenido</button></div>
      </form>
      <?php if ($subject !== null) { ?>
        <h2><?= campusEscape($subject['name']) ?></h2>
        <?php if ($course === 1 && campusSchool() === 1000) { ?>
          <details class="campus-content-editor">
            <summary>Importar antología académica</summary>
            <form class="portal-form" data-anthology-import method="post" enctype="multipart/form-data" action="campus.php?vista=importar-antologia">
              <?php campusContentPostFields($course, $content); ?>
              <p>Introducción a la Filosofía · Edición 2027 · 50 registros · Sin autoevaluaciones ni respuestas. Se conservan los IDs existentes y no se duplican los contenidos.</p>
              <div><label for="anthology-sql">Archivo SQL autorizado (edición v2)</label>
                <input id="anthology-sql" type="file" name="anthology_sql" accept=".sql">
              </div>
              <p>Si el archivo ya está instalado en la carpeta privada de contenidos del servidor, no es necesario seleccionarlo.</p>
              <div class="campus-catalog-form-actions"><button type="submit">Importar antología</button></div>
              <div data-anthology-progress hidden><progress max="50" value="0" aria-label="Registros procesados"></progress><p data-anthology-status role="status"></p><ol data-anthology-log></ol><a href="<?= campusEscape(campusContentUrl($course)) ?>">Recargar contenido</a></div>
            </form>
          </details>
        <?php } ?>
        <?php if ($contents === []) { ?><p>El curso todavía no tiene entradas de contenido.</p><?php } else { ?>
          <div class="campus-content-scroll">
            <table class="campus-content-table">
              <thead><tr><th>Índice</th><th>Nombre</th><th>Etapa</th><th>Tipo</th><th>Estado</th></tr></thead>
              <tbody>
                <?php foreach ($contents as $row) {
                    $entryUrl = campusContentUrl($course, (int) $row['id']) . '#recursos-contenido';
                    ?>
                  <tr<?= (int) $row['id'] === $content ? ' class="campus-content-selected"' : '' ?>>
                    <td><?= campusEscape((string) $row['indexes']) ?></td>
                    <td><a href="<?= campusEscape($entryUrl) ?>"<?= (int) $row['id'] === $content ? ' aria-current="true"' : '' ?>><?= campusEscape($row['name']) ?></a></td>
                    <td><?= campusEscape($row['stage']) ?></td>
                    <td><?= campusEscape($row['topic_type'] === 'Introduccion' ? 'Introducción' : $row['topic_type']) ?></td>
                    <td><?= campusEscape($row['status']) ?></td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
        <?php } ?>
        <details class="campus-content-editor">
          <summary>Agregar contenido</summary>
          <form class="portal-form campus-catalog-form" method="post" action="campus.php?vista=agregar-contenido">
            <?php campusContentPostFields($course, $content); ?>
            <div><label for="contenido-indice">Índice</label><input id="contenido-indice" name="indexes" inputmode="decimal" placeholder="1.3" required></div>
            <div><label for="contenido-nombre">Nombre</label><input id="contenido-nombre" name="name" maxlength="255" required></div>
            <?php campusContentSelect('topic_type', 'Tipo de contenido', CAMPUS_CONTENT_OPTIONS['topic_type']); ?>
            <?php campusContentSelect('stage', 'Etapa', CAMPUS_CONTENT_OPTIONS['stage']); ?>
            <div><label for="contenido-inicio">Fecha de inicio</label><input id="contenido-inicio" name="start_date" type="date" value="<?= campusEscape($subject['start_date']) ?>" required></div>
            <div><label for="contenido-fin">Fecha de término</label><input id="contenido-fin" name="end_date" type="date" value="<?= campusEscape($subject['end_date']) ?>" required></div>
            <div><label for="contenido-horas">Horas</label><input id="contenido-horas" name="hours" type="number" min="0" step="1" required></div>
            <?php campusContentSelect('status', 'Estado', ['Activo', 'Inactivo']); ?>
            <?php foreach (CAMPUS_CONTENT_TEXT as $field => $label) { ?>
              <div class="campus-program-description">
                <label for="contenido-<?= $field ?>"><?= campusEscape($label) ?></label>
                <textarea id="contenido-<?= $field ?>" name="<?= $field ?>" rows="3"></textarea>
              </div>
            <?php } ?>
            <?php campusContentSelect('approaches', 'Enfoque', CAMPUS_CONTENT_OPTIONS['approaches'], false); ?>
            <?php campusContentSelect('teaching_methodology', 'Metodología', CAMPUS_CONTENT_OPTIONS['teaching_methodology'], false); ?>
            <?php campusContentSelect('activities', 'Actividad', CAMPUS_CONTENT_OPTIONS['activities'], false); ?>
            <div class="campus-catalog-form-actions"><button type="submit">Guardar contenido</button></div>
          </form>
        </details>
      <?php } ?>
      <?php if ($entry !== null) { campusContentResources($course, $content, $entry, $resources); } ?>
    </div>
        <?php
    }, $admin, 'contenido');
}

function campusContentResources(int $course, int $content, array $entry, array $resources): void
{
    ?>
    <section id="recursos-contenido">
      <h2>Recursos de <?= campusEscape($entry['name']) ?></h2>
      <?php if ($entry['description'] !== null && $entry['description'] !== '') { ?>
        <?php if (str_starts_with($entry['description'], CAMPUS_ANTHOLOGY_MARK)) { ?>
          <?= campusAnthologySafeHtml($entry['description']) ?>
        <?php } else { ?>
          <p class="campus-content-description"><?= campusEscape($entry['description']) ?></p>
        <?php } ?>
      <?php } ?>
      <?php if ($resources === []) { ?><p>Esta entrada todavía no tiene recursos.</p><?php } else { ?>
        <div class="campus-content-scroll">
          <table class="campus-content-table">
            <thead><tr><th>ID</th><th>ID de contenido</th><th>ID de usuario</th><th>Índice</th><th>Tipo</th>
              <th>Nombre y recurso</th><th>Estado</th><th>Fecha de creación</th></tr></thead>
            <tbody>
              <?php foreach ($resources as $row) { ?>
                <tr>
                  <td><?= (int) $row['id'] ?></td><td><?= (int) $row['content_id'] ?></td><td><?= (int) $row['user_id'] ?></td>
                  <td>
                    <form class="campus-catalog-form campus-content-order" method="post" action="campus.php?vista=ordenar-recurso-contenido">
                      <?php campusContentPostFields($course, $content); ?>
                      <input type="hidden" name="resource_id" value="<?= (int) $row['id'] ?>">
                      <label for="recurso-orden-<?= (int) $row['id'] ?>">Índice</label>
                      <input id="recurso-orden-<?= (int) $row['id'] ?>" name="indexes" inputmode="decimal"
                        value="<?= campusEscape((string) ($row['indexes'] ?? $row['id'])) ?>" required>
                      <button type="submit">Guardar orden</button>
                    </form>
                  </td>
                  <td><?= campusEscape($row['resource_type'] ?? '—') ?></td>
                  <td>
                    <strong><?= campusEscape($row['resource_name']) ?></strong>
                    <?php campusContentPreview($row['resource_url'], $row['resource_name']); ?>
                  </td>
                  <td><?= campusEscape($row['status']) ?></td>
                  <td><?= campusEscape($row['creation_date']) ?></td>
                </tr>
              <?php } ?>
            </tbody>
          </table>
        </div>
      <?php } ?>
      <details class="campus-content-editor">
        <summary>Agregar recurso</summary>
        <form class="portal-form campus-catalog-form" method="post" action="campus.php?vista=agregar-recurso-contenido">
          <?php campusContentPostFields($course, $content); ?>
          <div><label for="recurso-indice">Índice</label><input id="recurso-indice" name="indexes" inputmode="decimal" placeholder="1.3" required></div>
          <div><label for="recurso-nombre">Nombre</label><input id="recurso-nombre" name="resource_name" maxlength="255" required></div>
          <?php campusContentSelect('resource_type', 'Tipo de recurso', CAMPUS_CONTENT_OPTIONS['resource_type'], false); ?>
          <div><label for="recurso-estado">Estado</label><select id="recurso-estado" name="status"><option>Activo</option><option>Inactivo</option></select></div>
          <div class="campus-program-description">
            <label for="recurso-url">URL o iframe de YouTube o Vimeo</label>
            <textarea id="recurso-url" name="resource_url" rows="3"></textarea>
          </div>
          <div class="campus-catalog-form-actions"><button type="submit">Guardar recurso</button></div>
        </form>
      </details>
    </section>
    <?php
}
