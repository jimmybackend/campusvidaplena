<?php
declare(strict_types=1);

// Approved package: the SQL file is treated as data, never executed by PHP.
const CAMPUS_ANTHOLOGY_FILE = 'introduccion_filosofia_2027_v2.sql';
const CAMPUS_ANTHOLOGY_SHA = '49a8ba30c6d249efbe7ba80c723e8e848e44f80b326f905e077f578de7fecdcd';
const CAMPUS_ANTHOLOGY_MARK = '<!-- cvp:filosofia:2027:v2 -->';
const CAMPUS_ANTHOLOGY_DIR = '/etc/campusvidaplena/contenidos';

function campusAnthologyRows(string $path): array
{
    if (!is_readable($path) || filesize($path) > 1024 * 1024 || hash_file('sha256', $path) !== CAMPUS_ANTHOLOGY_SHA) {
        throw new CampusError('El archivo no corresponde a la antología autorizada de Filosofía 2027.');
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        throw new CampusError('No se pudo leer la antología.');
    }
    $rows = [];
    foreach ($lines as $line) {
        if (!str_starts_with($line, 'INSERT INTO cvp_filo_stage VALUES (')) {
            continue;
        }
        $literal = "'((?:[^']++|'')*+)'";
        $pattern = '~\AINSERT INTO cvp_filo_stage VALUES \(' . $literal . ',([0-9]+\.[0-9]{1,2}),' . $literal . ',' . $literal . ',' . $literal . ',([01])\);\z~D';
        if (!preg_match($pattern, $line, $m)) {
            throw new CampusError('La estructura del archivo no es válida.');
        }
        $decode = static fn(string $value): string => str_replace("''", "'", $value);
        $rows[] = ['stage'=>$decode($m[1]), 'index'=>$m[2], 'type'=>$decode($m[3]), 'name'=>$decode($m[4]), 'body'=>$decode($m[5]), 'base'=>$m[6] === '1'];
    }
    if (count($rows) !== 50 || count(array_filter($rows, static fn(array $row): bool => $row['base'])) !== 23) {
        throw new CampusError('La antología no contiene todos los registros autorizados.');
    }
    return $rows;
}

function campusImportAnthology(int $course, ?callable $progress = null): string
{
    if ($course !== 1 || campusSchool() !== 1000) {
        throw new CampusError('La antología no pertenece a esta materia o escuela.', 403);
    }
    $path = CAMPUS_ANTHOLOGY_DIR . '/' . CAMPUS_ANTHOLOGY_FILE;
    $file = $_FILES['anthology_sql'] ?? null;
    if ($file !== null && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
            throw new CampusError('No se recibió correctamente el archivo.');
        }
        $path = $file['tmp_name'];
    }
    $rows = campusAnthologyRows($path);
    $progress?->__invoke(['phase'=>'validated','total'=>count($rows),'message'=>'Archivo autorizado: 50 contenidos.']);
    $db = campusDb();
    $lock = 'vidaplena.CourseContents.curso.1';
    if ((int) campusQuery('SELECT GET_LOCK(?, 10)', [$lock])->fetchColumn() !== 1) {
        throw new CampusError('Otra importación está en curso. Vuelve a intentarlo.', 409);
    }
    try {
        $db->beginTransaction();
        $subject = campusQuery("SELECT c.id,c.user_id,c.start_date,c.end_date FROM CourseSubjects c JOIN Programs p ON p.id=c.program_id WHERE c.id=? AND p.school_id=? AND p.name='Licenciatura en Teología' AND c.grade='Primero' AND c.name='Introducción a la Filosofía'", [$course, campusSchool()])->fetch(PDO::FETCH_ASSOC);
        if ($subject === false) {
            throw new CampusError('No se encontró la materia autorizada.', 409);
        }
        if ((int) campusQuery("SELECT COUNT(*) FROM CourseContents WHERE course_id=? AND LOCATE('<!-- cvp:filosofia:2027:v1 -->', COALESCE(description,''))>0", [$course])->fetchColumn() > 0) {
            throw new CampusError('La edición anterior ya fue importada. Se requiere una migración revisada antes de importar la versión sin autoevaluaciones.', 409);
        }
        // Validate all target keys before making any changes.
        $changes = [];
        $skipped = 0;
        foreach ($rows as $row) {
            $matches = campusQuery('SELECT id,name,description FROM CourseContents WHERE course_id=? AND stage=? AND topic_type=? AND CAST(`indexes` AS DECIMAL(7,2))=? FOR UPDATE', [$course,$row['stage'],$row['type'],$row['index']])->fetchAll(PDO::FETCH_ASSOC);
            if (count($matches)>1 || ($row['base'] && count($matches)!==1) || ($matches!==[] && $matches[0]['name']!==$row['name'])) {
                throw new CampusError('Importación cancelada por conflicto en el índice ' . $row['index'] . '.', 409);
            }
            if ($matches !== []) {
                if (str_contains((string)$matches[0]['description'], CAMPUS_ANTHOLOGY_MARK)) {
                    ++$skipped;
                    continue;
                }
                if (!$row['base']) {
                    throw new CampusError('Ya existe otro contenido en el índice ' . $row['index'] . '.', 409);
                }
                $changes[] = [$row, (int)$matches[0]['id']];
            } else {
                $changes[] = [$row, null];
            }
        }
        $updated=0; $inserted=0;
        $progress?->__invoke(['phase'=>'ready','total'=>count($rows),'processed'=>$skipped,'skipped'=>$skipped,'message'=>'Validación terminada. Iniciando transacción.']);
        foreach ($changes as [$row,$id]) {
            if ($id !== null) {
                campusQuery('UPDATE CourseContents SET description=? WHERE id=? AND course_id=?', [$row['body'],$id,$course]);
                ++$updated;
            } else {
                campusQuery("INSERT INTO CourseContents (user_id,`indexes`,course_id,topic_type,name,description,start_date,end_date,hours,status,stage) VALUES (?,?,?,?,?,?,?,?,0,'Activo',?)", [$subject['user_id'],$row['index'],$course,$row['type'],$row['name'],$row['body'],$subject['start_date'],$subject['end_date'],$row['stage']]);
                ++$inserted;
            }
            $progress?->__invoke(['phase'=>'row','total'=>count($rows),'processed'=>$updated+$inserted+$skipped,'updated'=>$updated,'inserted'=>$inserted,'skipped'=>$skipped,'message'=>($id === null ? 'INSERT ' : 'UPDATE ') . $row['index'] . ' · ' . $row['name']]);
        }
        $db->commit();
        $progress?->__invoke(['phase'=>'committed','total'=>count($rows),'processed'=>count($rows),'updated'=>$updated,'inserted'=>$inserted,'skipped'=>$skipped,'message'=>'Transacción confirmada en MySQL.']);
        return $updated+$inserted===0 ? 'Esta edición ya está importada. No se modificó ningún registro.' : "Antología importada: $updated actualizados, $inserted nuevos.";
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    } finally {
        campusQuery('SELECT RELEASE_LOCK(?)', [$lock]);
    }
}

// Rebuild only a restricted set of HTML tags. No source attributes, scripts, URLs,
// images or event handlers are emitted. CSS comes from the local stylesheet.
function campusAnthologySafeHtml(string $html): string
{
    $tokens = preg_split('/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    $result = '';
    foreach ($tokens ?: [] as $token) {
        if (preg_match('/\A<\/(article|section|h2|h3|p|strong|em|ol|li)>\z/iD', $token, $m)) {
            $result .= '</' . strtolower($m[1]) . '>';
        } elseif (preg_match('/\A<(article|section|h2|h3|p|strong|em|ol|li)(?:\s+[^>]*)?>\z/iD', $token, $m)) {
            $tag = strtolower($m[1]);
            $class = $tag === 'article' ? 'campus-anthology' : ($tag === 'section' ? 'campus-anthology-page' : (str_contains($token, 'background:#f8f1e2') ? 'campus-anthology-quote' : ''));
            $result .= '<'.$tag.($class === '' ? '' : ' class="'.$class.'"').'>';
        } elseif (preg_match('/\A<br\s*\/?\s*>\z/iD', $token)) {
            $result .= '<br>';
        } elseif (!str_starts_with($token, '<')) {
            $result .= campusEscape(html_entity_decode($token, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
    }
    return $result;
}
