<?php
declare(strict_types=1);

namespace Campus\Tutor;

use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use PDO;

final class Academic
{
    private const KINDS = ['course_intro','unit_intro','diagnostic','activity','integration','product','assessment','evidence'];
    private const UNGRADED = ['course_intro','unit_intro','diagnostic'];

    public function __construct(private PDO $db, private int $school) {}

    private static function utc(mixed $date): int
    {
        if (!is_string($date)) throw new DomainException('date');
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$date,new DateTimeZone('UTC'));
        if (!$parsed || $parsed->format('Y-m-d H:i:s') !== $date) throw new DomainException('date');
        return $parsed->getTimestamp();
    }

    // Auditoría de un plan antes de publicarlo. No crea actividades ausentes.
    public static function validate(array $steps, array $policy, string $zone): array
    {
        $issues = [];
        if (!in_array($zone,DateTimeZone::listIdentifiers(),true)) $issues[]='timezone';
        if (!is_int($policy['minimum_bp'] ?? null) || $policy['minimum_bp']<0 || $policy['minimum_bp']>10000
            || !is_int($policy['version'] ?? null) || $policy['version']<1) $issues[]='policy';
        if (!array_is_list($steps) || !$steps) return [...$issues,'empty'];
        $known = $counts = [];
        $unit = $weight = 0;
        $previous = null;
        foreach ($steps as $i=>$s) {
            $key = $s['key'] ?? null;
            $kind = $s['kind'] ?? null;
            if (!is_string($key) || !preg_match('/^[a-z][a-z0-9_-]{0,63}$/D',$key)
                || isset($known[$key]) || !in_array($kind,self::KINDS,true)) return [...$issues,'step'];
            if (!is_string($s['title'] ?? null) || trim($s['title'])==='') $issues[]="title:$key";
            if ($kind==='unit_intro') $unit++;
            $scope = in_array($kind,['course_intro','evidence'],true) ? 0 : $unit;
            if (($s['unit'] ?? null)!==$scope || ($scope===0 && !in_array($kind,['course_intro','evidence'],true))
                || ($kind==='course_intro' && $i!==0) || ($kind==='evidence' && $i!==count($steps)-1)) {
                $issues[]="scope:$key";
            }
            if ($kind==='unit_intro') $rank=1;
            if ($scope>0) {
                $next=array_search($kind,self::KINDS,true);
                if ($next<$rank) $issues[]="order:$key";
                $rank=$next;
            }
            $counts[$scope][$kind]=($counts[$scope][$kind] ?? 0)+1;
            $deps=$s['requires'] ?? null;
            if (!is_array($deps) || !array_is_list($deps)
                || ($previous!==null && !in_array($previous,$deps,true))) return [...$issues,"dependency:$key"];
            foreach ($deps as $dep) {
                if (!is_string($dep) || !isset($known[$dep])) return [...$issues,"dependency:$key"];
            }
            $known[$key]=true;
            $previous=$key;
            if (($s['origin'] ?? null)==='proposal') {
                if (!is_int($s['approved_by'] ?? null) || $s['approved_by']<1) $issues[]="proposal:$key";
            } elseif (($s['origin'] ?? null)!=='source' || !is_string($s['source'] ?? null)
                || !preg_match('/^[a-f0-9]{64}$/D',$s['source']) || !is_int($s['page'] ?? null) || $s['page']<1) {
                $issues[]="source:$key";
            }
            try {
                if (self::utc($s['opens'] ?? null)>self::utc($s['due'] ?? null)) $issues[]="date:$key";
            } catch (DomainException) { $issues[]="date:$key"; }
            $points=$s['weight_bp'] ?? null;
            if (!is_int($points) || $points<0 || $points>10000) return [...$issues,"weight:$key"];
            if (in_array($kind,self::UNGRADED,true)) {
                if ($points!==0) $issues[]="diagnostic_weight:$key";
            } elseif (!is_string($s['rubric_version'] ?? null) || trim($s['rubric_version'])===''
                || !is_array($policy['rubrics'][$s['rubric_version']] ?? null)
                || !$policy['rubrics'][$s['rubric_version']]) {
                $issues[]="rubric:$key";
            }
            $weight+=$points;
        }
        if ($unit<1 || $unit>4) $issues[]='units';
        if ($weight!==10000) $issues[]='weights';
        foreach (['course_intro','evidence'] as $type) {
            if (($counts[0][$type] ?? 0)!==1) $issues[]=$type;
        }
        for ($n=1;$n<=$unit;$n++) {
            foreach (['unit_intro','diagnostic','integration','product','assessment'] as $type) {
                if (($counts[$n][$type] ?? 0)!==1) $issues[]="$n:$type";
            }
            $total=$counts[$n]['activity'] ?? 0;
            if ($total<1 || $total>4) $issues[]="$n:activity";
        }
        return $issues;
    }

    private function rows(string $sql,array $params): array
    {
        $stmt=$this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // La identidad y la escuela vienen de la sesión y la configuración del servidor.
    public function calendar(int $student, DateTimeImmutable $now): array
    {
        if ($student<1 || $this->school<1) throw new DomainException('denied');
        $plans=$this->rows("SELECT DISTINCT e.enrollment_id,p.*,d.source_order,c.name AS subject,y.cycle
            FROM TutorEnrollments e
            JOIN TutorPlans p ON p.plan_id=e.plan_id
            JOIN TutorDrafts d ON d.draft_id=p.draft_id AND d.course_id=p.course_id
            JOIN Users u ON u.id=e.student_id AND u.role='Alumno' AND u.userstatus='Activo'
            JOIN AssignStudentsToClassroom a ON a.id=e.assignment_id AND a.student_id=u.id
                AND a.cycle_id=p.cycle_id AND a.estado='Activo'
            JOIN CourseSubjects c ON c.id=p.course_id AND c.program_id=a.program_id AND c.status='Activo'
            JOIN Cycles y ON y.id=p.cycle_id AND y.program_id=a.program_id AND y.cycle_status='Activo'
            JOIN Classrooms g ON g.id=a.classroom_id AND g.cycle_Id=y.id AND g.status='Activo'
            JOIN Programs r ON r.id=a.program_id AND r.program_status='Activo'
            JOIN UserSchools us ON us.UserId=u.id AND us.SchoolId=r.school_id
            JOIN Schools s ON s.id=us.SchoolId AND s.school_status='Activo'
            WHERE e.active=1 AND e.student_id=? AND s.id=? AND p.approved_by IS NOT NULL
                AND p.approved_at IS NOT NULL AND p.approved_at<=?
            ORDER BY p.cycle_id,p.course_id",[$student,$this->school,gmdate('Y-m-d H:i:s',$now->getTimestamp())]);
        $result=$seen=[];
        foreach ($plans as $p) {
            $pair=$p['cycle_id'].':'.$p['course_id'];
            if (isset($seen[$pair])) throw new DomainException('duplicate_enrollment');
            $seen[$pair]=true;
            $steps=json_decode($p['steps_json'],true,flags:JSON_THROW_ON_ERROR);
            $policy=json_decode($p['policy_json'],true,flags:JSON_THROW_ON_ERROR);
            $sources=json_decode($p['source_order'],true,flags:JSON_THROW_ON_ERROR);
            if (json_decode($p['issues_json'],true,flags:JSON_THROW_ON_ERROR)!==[]
                || self::validate($steps,$policy,$p['timezone_name'])) continue;
            $pages=[];
            foreach ($this->rows('SELECT digest,page_count FROM TutorSources WHERE course_id=?',[$p['course_id']]) as $src) {
                $pages[$src['digest']]=(int)$src['page_count'];
            }
            foreach ($steps as $step) {
                if ($step['origin']==='source' && (!in_array($step['source'],$sources,true)
                    || $step['page']>($pages[$step['source']] ?? 0))) continue 2;
            }
            $events=[];
            foreach ($this->rows('SELECT step_key,state,score_bp FROM TutorStepEvents
                WHERE enrollment_id=? AND recorded_at<=? ORDER BY sequence_no',[
                    $p['enrollment_id'],gmdate('Y-m-d H:i:s',$now->getTimestamp())]) as $event) {
                $events[$event['step_key']]=$event;
            }
            $result[]=['enrollment'=>$p['enrollment_id'],'subject'=>$p['subject'],'cycle'=>$p['cycle'],
                'cycle_id'=>(int)$p['cycle_id'],'course_id'=>(int)$p['course_id'],'version'=>(int)$p['version_no'],
                'timezone'=>$p['timezone_name'],'steps'=>self::states($steps,$policy,$events,$now,new DateTimeZone($p['timezone_name']))];
        }
        return $result;
    }

    private static function states(array $steps,array $policy,array $events,DateTimeImmutable $now,DateTimeZone $tz): array
    {
        $done=$out=[];
        foreach ($steps as $s) {
            $key=$s['key'];
            $event=$events[$key] ?? [];
            $state=$event['state'] ?? 'available';
            $score=$event['score_bp'] ?? null;
            $passed=in_array($s['kind'],self::UNGRADED,true)
                ? $state==='completed'
                : $state==='graded' && $score!==null && is_numeric($score)
                    && $score>=$policy['minimum_bp'] && $score<=10000;
            $open=self::utc($s['opens']);
            $due=self::utc($s['due']);
            $eligible=$now->getTimestamp()>=$open;
            foreach ($s['requires'] as $dep) $eligible=$eligible && ($done[$dep] ?? false);
            $done[$key]=$eligible && $passed;
            if (!$eligible) $state='locked';
            elseif ($passed) $state='completed';
            elseif (in_array($state,['submitted','review'],true)) { /* La entrega previa sigue en revisión. */ }
            elseif ($now->getTimestamp()>$due) $state='expired';
            elseif ($state==='graded') $state='correction';
            elseif (!in_array($state,['available','started','draft','correction'],true)) $state='locked';
            $out[]=['key'=>$key,'unit'=>$s['unit'],'title'=>$s['title'],'kind'=>$s['kind'],'state'=>$state,
                'opens'=>$now->setTimestamp($open)->setTimezone($tz)->format(DATE_ATOM),
                'due'=>$now->setTimestamp($due)->setTimezone($tz)->format(DATE_ATOM),
                'can_start'=>in_array($state,['available','started','draft'],true)];
        }
        return $out;
    }

    public function requireAvailable(int $student,string $enrollment,string $step,DateTimeImmutable $now): array
    {
        foreach ($this->calendar($student,$now) as $plan) {
            if ($plan['enrollment']!==$enrollment) continue;
            foreach ($plan['steps'] as $item) {
                if ($item['key']===$step && $item['can_start']) return $item;
            }
        }
        throw new DomainException('denied');
    }
}
