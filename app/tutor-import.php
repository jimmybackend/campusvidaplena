<?php
declare(strict_types=1);

namespace Campus\Tutor;

use DomainException;
use PDO;
use Throwable;

require_once __DIR__."/tutor-outline.php";

interface DriveCatalog
{
    // Solo registros activos y autorizados por ACL, sin búsqueda libre del cliente.
    public function candidates(int $course): array;
    public function extract(array $record): array;
}

final class Importer
{
    public function __construct(
        private PDO $db, private DriveCatalog $drive,
        private string $owner, private string $folder,
        private \Closure $authorize
    ) {
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        if ($owner === '' || !preg_match('~^Data(?:[2-9]|[1-9][0-9]+)/[^\x00-\x1f]+/$~D', $folder)
            || str_contains($folder, '..')) {
            throw new DomainException('scope');
        }
    }

    private function check(int $actor, int $course, string $action): void
    {
        if ($actor < 1 || $course < 1 || ($this->authorize)($actor, $course, $action) !== true) {
            throw new DomainException('denied');
        }
    }

    private function query(string $sql, array $args): \PDOStatement
    {
        $q = $this->db->prepare($sql);
        $q->execute($args);
        return $q;
    }

    private function locked(int $course, callable $work): mixed
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            if (!$this->query('SELECT id FROM CourseSubjects WHERE id=?'.$lock, [$course])->fetchColumn()) {
                throw new DomainException('course');
            }
            $value = $work();
            $this->db->commit();
            return $value;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    private function resolve(int $course): array
    {
        $matches = [];
        foreach ($this->drive->candidates($course) as $r) {
            if (($r['owner'] ?? null) !== $this->owner || ($r['folder'] ?? null) !== $this->folder
                || ($r['course'] ?? null) !== $course || ($r['mime'] ?? null) !== 'application/pdf') continue;
            foreach (['id','revision','sha256'] as $key) {
                if (!is_string($r[$key] ?? null) || trim($r[$key]) === '' || strlen($r[$key]) > 190) {
                    throw new DomainException('metadata');
                }
            }
            if (!preg_match('/^[a-f0-9]{64}$/D', $r['sha256'])) throw new DomainException('metadata');
            $matches[] = $r;
        }
        if (count($matches) !== 1) throw new DomainException($matches ? 'ambiguous' : 'missing');
        return $matches[0];
    }

    private const HEADINGS = [
        'unit'=>'subcompetencia', 'intro'=>'introducción', 'objective'=>'objetivos?',
        'title'=>'(?:título|unidad|capítulo)', 'topic'=>'(?:sub)?tema',
        'diagnostic'=>'actividad preliminar', 'integration'=>'actividad integradora',
        'activity'=>'actividad [1-4]', 'product'=>'producto final',
        'assessment'=>'autoevaluación', 'rubric'=>'rúbricas?',
        'references'=>'referencias|bibliografía', 'evidence'=>'evidencia del módulo',
        'question'=>'(?:(?:[0-9]+[.)]\s*)?¿|pregunta\s+)'
    ];

    private static function analyze(array $pages): array
    {
        if (!$pages || !array_is_list($pages) || count($pages) > 400) throw new DomainException('pages');
        $unit = $bytes = 0;
        $seen = $issues = $rows = [];
        $assessment = false;
        // Una portada numerada y cabeceras compuestas distinguen este formato del texto continuo.
        $covers = $headers = false;
        foreach ($pages as $p) {
            if (!is_string($p['text'] ?? null)) throw new DomainException('page');
            $covers = $covers || preg_match('/^\s*SUBCOMPETENCIA\h+\d+\h*(?:\R|$)/iu', $p['text']);
            $headers = $headers || preg_match('~^\s*SUBCOMPETENCIA\h+\d+\h*(?:·|/\h*\d+)~iu', $p['text']);
        }
        $paged = $covers && $headers;
        $numbers = $activityIds = $topics = [];
        $global = false;
        foreach ($pages as $i => $page) {
            $n = $i + 1;
            $text = $page['text'] ?? null;
            if (($page['number'] ?? null) !== $n || !is_string($text) || !mb_check_encoding($text, 'UTF-8')
                || strlen($text) > 262144 || ($bytes += strlen($text)) > 12582912
                || !in_array($page['method'] ?? null, ['text','ocr'], true)) throw new DomainException('page');
            if (trim($text) === '') $issues[] = "blank:$n";
            if ($page['method'] === 'ocr') $issues[] = "ocr:$n";
            $marks = [];
            $first = true;
            $readingTitle = false;
            $questions = $paged && preg_match('/^\h*Preguntas de la autoevaluación\h+(\d+)\h*$/imu', $text, $section);
            if ($questions && (int)$section[1] !== $unit) $issues[] = "assessment_unit:$n";
            if ($paged) $assessment = false;
            foreach (preg_split('/\R/u', $text) as $line => $raw) {
                $label = trim($raw);
                if ($label === '') continue;
                $top = $first;
                $first = false;
                if ($paged && $top && preg_match('~^SUBCOMPETENCIA\h+(\d+)\h*(.*)$~iu', $label, $header)) {
                    $index = (int)$header[1];
                    if ($header[2] === '') {
                        if ($index !== $unit + 1) $issues[] = "order:$n";
                    } else {
                        if ($index !== $unit) $issues[] = "header:$n";
                        $readingTitle = (bool)preg_match('/^·\h*LECTURA\b/iu', $header[2]);
                        if (!preg_match('/^·\h*ACTIVIDAD\h+(\d+)\b/iu', $header[2], $match)) continue;
                        $kind = preg_match('/\bPRELIMINAR\b/iu', $label) ? 'diagnostic' : 'activity';
                        $key = $unit.':'.$match[1];
                        if (!isset($activityIds[$key])) {
                            $activityIds[$key] = true;
                            $seen[$unit][$kind] = ($seen[$unit][$kind] ?? 0) + 1;
                            $marks[] = ['unit'=>$unit,'type'=>$kind,'line'=>$line+1,'label'=>$label];
                        }
                        continue;
                    }
                }
                if ($readingTitle) {
                    $readingTitle = false;
                    if (preg_match('/^(\d+)\.\h+/', $label, $topic)) {
                        $key = $unit.':'.$topic[1];
                        $kind = isset($topics[$key]) ? 'topic_continuation' : 'topic';
                        $topics[$key] = true;
                        $seen[$unit][$kind] = ($seen[$unit][$kind] ?? 0) + 1;
                        $marks[] = ['unit'=>$unit,'type'=>$kind,'number'=>(int)$topic[1],
                            'line'=>$line+1,'label'=>$label];
                        continue;
                    }
                }
                if ($paged && $questions) {
                    if (preg_match('/^(\d+)[.)]\h+/', $label, $q)) {
                        $numbers[$unit][] = (int)$q[1];
                        $seen[$unit]['question'] = count($numbers[$unit]);
                        $marks[] = ['unit'=>$unit,'type'=>'question','number'=>(int)$q[1],
                            'line'=>$line+1,'label'=>$label];
                        if (count($marks)>1000) throw new DomainException('fragment_limit');
                    }
                    continue;
                }
                if ($paged && $unit === 0 && !$top && !preg_match('/^(?:introducción(?: a la asignatura)?|objetivos?(?: general| específicos)?)$/iu',$label)) continue;
                if ($paged && $unit && preg_match('/^producto final integrador$/iu',$label)) $global = true;
                foreach (self::HEADINGS as $type => $pattern) {
                    if ($paged && $type === 'unit' && (!$top || !preg_match('/^subcompetencia\h+\d+$/iu',$label))) continue;
                    if ($paged && in_array($type,['question','activity'],true)) continue;
                    if ($paged && $type === 'topic' && !preg_match('/^(?:sub)?tema\h+\d+/iu',$label)) continue;
                    if ($paged && $type === 'product' && !preg_match('/^producto final(?: integrador)?(?:\h*[:·-].*)?$/iu',$label)) continue;
                    if ($assessment && $type === 'question') $pattern .= '|[0-9]+[.)]\\s+';
                    $end = $type === 'question' ? '' : '\\b';
                    if (!preg_match("~^(?:$pattern)$end~iu", $label)) continue;
                    if ($type !== 'question') $assessment = $type === 'assessment';
                    if ($type === 'unit' && ++$unit > 4) throw new DomainException('unit_limit');
                    $scope = $global ? 0 : $unit;
                    $seen[$scope][$type] = ($seen[$scope][$type] ?? 0) + 1;
                    $marks[] = ['unit'=>$scope, 'type'=>$type, 'line'=>$line+1, 'label'=>$label];
                    if (count($marks) > 1000) throw new DomainException('fragment_limit');
                    break;
                }
            }
            $rows[] = [$n, $text, $page['method'], json_encode($marks, JSON_THROW_ON_ERROR)];
        }
        foreach ($numbers as $u => $sequence) {
            if ($sequence !== range(1,count($sequence))) $issues[] = "question_order:$u";
        }
        if (!$unit) $issues[] = 'missing:unit';
        foreach (['intro','objective'] as $type) {
            if (empty($seen[0][$type])) $issues[] = "missing:$type";
        }
        foreach (['references','evidence'] as $type) {
            if (!array_column($seen, $type)) $issues[] = "missing:$type";
        }
        for ($u = 1; $u <= $unit; $u++) {
            foreach (['intro','objective','topic','diagnostic','activity','integration','product',
                      'assessment','question','rubric'] as $type) {
                if (empty($seen[$u][$type])) $issues[] = "missing:$u:$type";
            }
        }
        return [$rows, $issues];
    }

    public function stage(int $actor, int $course): string
    {
        $this->check($actor, $course, 'import');
        $r = $this->resolve($course);
        $identity = [$course, $this->owner, $r['id'], $r['revision'], $r['sha256']];
        $id = hash('sha256', json_encode($identity, JSON_THROW_ON_ERROR));
        $exists = fn() => $this->query('SELECT digest FROM TutorSources WHERE digest=?', [$id])->fetchColumn();
        if ($exists()) return $id;
        $doc = $this->drive->extract($r);
        if (!hash_equals($r['sha256'], $doc['sha256'] ?? '')) throw new DomainException('hash');
        [$rows, $issues] = self::analyze($doc['pages'] ?? []);
        return $this->locked($course, function () use ($exists, $id, $course, $r, $rows, $issues) {
            if ($exists()) return $id;
            $this->query('INSERT INTO TutorSources (digest,course_id,catalog_id,revision,sha256,page_count,issues)
                VALUES (?,?,?,?,?,?,?)', [$id,$course,$r['id'],$r['revision'],$r['sha256'],count($rows),
                json_encode($issues, JSON_THROW_ON_ERROR)]);
            foreach (array_chunk($rows, 20) as $batch) {
                $values = [];
                foreach ($batch as $row) array_push($values, $id, ...$row);
                $this->query('INSERT INTO TutorPages (digest,page_no,original_text,method,fragments) VALUES '.
                    implode(',', array_fill(0, count($batch), '(?,?,?,?,?)')), $values);
            }
            return $id;
        });
    }

    public function preview(int $actor, int $course, string $id): array
    {
        $this->check($actor, $course, 'review');
        $source = $this->query('SELECT * FROM TutorSources WHERE course_id=? AND digest=?', [$course,$id])
            ->fetch(PDO::FETCH_ASSOC);
        if (!$source) throw new DomainException('source');
        $source['issues'] = json_decode($source['issues'], true, flags: JSON_THROW_ON_ERROR);
        $source['pages'] = $this->query('SELECT * FROM TutorPages WHERE digest=? ORDER BY page_no', [$id])
            ->fetchAll(PDO::FETCH_ASSOC);
        $outline = Outline::build($source["pages"]);
        $source["units"] = $outline["units"];
        $source["issues"] = array_merge($source["issues"], $outline["issues"]);
        return $source;
    }

    // Enlace explícito, nunca por coincidencia aproximada del título.
    public function link(int $actor, int $course, string $id, int $page, int $content, ?int $resource): void
    {
        $this->check($actor, $course, 'review');
        $this->locked($course, function () use ($course,$id,$page,$content,$resource) {
            if (!$this->query('SELECT id FROM CourseContents WHERE course_id=? AND id=?', [$course,$content])->fetchColumn()
                || ($resource !== null && !$this->query('SELECT id FROM ContentResources WHERE content_id=? AND id=?',
                    [$content,$resource])->fetchColumn())) throw new DomainException('link');
            $q = $this->query('UPDATE TutorPages SET content_id=?, resource_id=? WHERE digest=? AND page_no=?
                AND content_id IS NULL AND digest IN (SELECT digest FROM TutorSources WHERE course_id=?)
                AND NOT EXISTS (SELECT 1 FROM TutorReviews WHERE digest=?)', [$content,$resource,$id,$page,$course,$id]);
            if ($q->rowCount() !== 1) throw new DomainException('immutable');
        });
    }

    /** @param array<int,string> $ocrChecks SHA-256 del texto cotejado por página OCR. */
    public function decide(int $actor, int $course, ?string $id, int $expected, string $reason, array $ocrChecks = []): int
    {
        $this->check($actor, $course, 'publish');
        if (trim($reason) === '' || mb_strlen($reason) > 500) throw new DomainException('reason');
        return $this->locked($course, function () use ($actor,$course,$id,$expected,$reason,$ocrChecks) {
            $last = (int)$this->query('SELECT MAX(sequence_no) FROM TutorReviews WHERE course_id=?', [$course])->fetchColumn();
            if ($last !== $expected) throw new DomainException('conflict');
            if ($id !== null) {
                $view = $this->preview($actor,$course,$id);
                foreach ($view['issues'] as $issue) {
                    if (!str_starts_with($issue, 'ocr:')) throw new DomainException('issues');
                }
                if (count($view['pages']) !== (int)$view['page_count']) throw new DomainException('pages');
                $required = [];
                foreach ($view['pages'] as $page) {
                    if ($page['method'] === 'ocr') {
                        $required[(int)$page['page_no']] = hash('sha256', $page['original_text']);
                    }
                }
                ksort($ocrChecks);
                if ($required !== $ocrChecks) throw new DomainException('ocr_review');
                if ($required) {
                    $this->check($actor,$course,'review_ocr');
                    $reason = '[OCR '.hash('sha256', json_encode($required, JSON_THROW_ON_ERROR)).'] '.$reason;
                    if (mb_strlen($reason) > 500) throw new DomainException('reason');
                }
            }
            $this->query('INSERT INTO TutorReviews (course_id,sequence_no,digest,reviewer_id,reason)
                VALUES (?,?,?,?,?)', [$course,$last+1,$id,$actor,$reason]);
            return $last+1;
        });
    }
}
