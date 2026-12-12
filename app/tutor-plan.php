<?php
declare(strict_types=1);

namespace Campus\Tutor;

use DomainException;
use PDO;

require_once __DIR__.'/tutor-academic.php';

/** Proceso institucional privado. El portal del alumno solo recibe permisos SELECT. */
final class PlanRegistry
{
    public function __construct(private PDO $db, private \Closure $authorize) {}

    public function register(int $actor, string $draft, int $cycle, int $version, string $zone,
        array $policy, array $steps, array $resolutions, bool $approve): array
    {
        $q=$this->db->prepare('SELECT course_id,source_order,outline_json FROM TutorDrafts WHERE draft_id=?');
        $q->execute([$draft]);
        $row=$q->fetch(PDO::FETCH_ASSOC);
        if (!$row || $actor<1 || $version<1 || $cycle<1
            || ($this->authorize)($actor,(int)$row['course_id'],$cycle,$approve?'approve':'draft')!==true) {
            throw new DomainException('denied');
        }
        $q=$this->db->prepare('SELECT c.id FROM CourseSubjects c JOIN Cycles y ON y.program_id=c.program_id
            WHERE c.id=? AND y.id=?');
        $q->execute([$row['course_id'],$cycle]);
        if (!$q->fetchColumn()) throw new DomainException('cycle');
        $outline=json_decode($row['outline_json'],true,flags:JSON_THROW_ON_ERROR);
        $sources=json_decode($row['source_order'],true,flags:JSON_THROW_ON_ERROR);
        $issues=Academic::validate($steps,$policy,$zone);
        $warnings=$outline['issues'] ?? [];
        foreach ($outline['source_warnings'] ?? [] as $digest=>$list) {
            foreach ($list as $warning) $warnings[]=$digest.':'.$warning;
        }
        foreach ($warnings as $warning) {
            if (!is_string($resolutions[$warning] ?? null) || trim($resolutions[$warning])==='') $issues[]=$warning;
        }
        if (!$sources || !array_is_list($sources) || $sources!==($outline['sources'] ?? null)) $issues[]='sources';
        $page=$this->db->prepare('SELECT s.page_count FROM TutorSources s WHERE s.course_id=? AND s.digest=?');
        $limits=[];
        foreach ($sources as $digest) {
            $page->execute([$row['course_id'],$digest]);
            $limits[$digest]=(int)$page->fetchColumn();
            if (!$limits[$digest]) $issues[]='unknown_source';
        }
        foreach ($steps as $step) {
            if (($step['origin'] ?? '')==='proposal') {
                if (($step['approved_by'] ?? null)!==$actor || !$approve) $issues[]='proposal_approval';
            } elseif (($step['page'] ?? 1)>($limits[$step['source'] ?? ''] ?? 0)) $issues[]='page';
        }
        if ($approve && $issues) throw new DomainException('unresolved');
        $policy['resolutions']=$resolutions;
        $args=[$draft,(int)$row['course_id'],$cycle,$version,$zone,json_encode($policy,JSON_THROW_ON_ERROR),
            json_encode($steps,JSON_THROW_ON_ERROR),json_encode($issues,JSON_THROW_ON_ERROR),$approve?$actor:null];
        $id=hash('sha256',json_encode($args,JSON_THROW_ON_ERROR));
        $q=$this->db->prepare('SELECT plan_id FROM TutorPlans WHERE course_id=? AND cycle_id=? AND version_no=?');
        $q->execute([$row['course_id'],$cycle,$version]);
        $existing=$q->fetchColumn();
        if ($existing!==false && $existing!==$id) throw new DomainException('version_conflict');
        if (!$existing) {
            $q=$this->db->prepare('INSERT INTO TutorPlans
                (plan_id,draft_id,course_id,cycle_id,version_no,timezone_name,policy_json,steps_json,issues_json,approved_by,approved_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,?)');
            $q->execute([$id,...$args,$approve?gmdate('Y-m-d H:i:s'):null]);
        }
        return ['plan'=>$id,'issues'=>$issues,'approved'=>$approve];
    }

    // Una orden institucional explícita asigna el plan. Nunca se infiere la materia por grupo.
    public function enroll(int $actor,int $assignment,string $plan): string
    {
        $this->db->beginTransaction();
        try {
            $lock=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':'';
            $q=$this->db->prepare("SELECT a.student_id,p.course_id,p.cycle_id FROM AssignStudentsToClassroom a
                JOIN TutorPlans p ON p.cycle_id=a.cycle_id
                JOIN CourseSubjects c ON c.id=p.course_id AND c.program_id=a.program_id AND c.status='Activo'
                JOIN Programs r ON r.id=a.program_id AND r.program_status='Activo'
                JOIN Schools s ON s.id=r.school_id AND s.school_status='Activo'
                JOIN UserSchools us ON us.SchoolId=s.id AND us.UserId=a.student_id
                JOIN Users u ON u.id=a.student_id AND u.role='Alumno' AND u.userstatus='Activo'
                JOIN Cycles y ON y.id=a.cycle_id AND y.program_id=a.program_id AND y.cycle_status='Activo'
                JOIN Classrooms g ON g.id=a.classroom_id AND g.cycle_Id=y.id AND g.status='Activo'
                WHERE a.id=? AND a.estado='Activo' AND p.plan_id=? AND p.approved_by IS NOT NULL
                  AND p.approved_at<=? AND p.issues_json='[]'".$lock);
            $q->execute([$assignment,$plan,gmdate('Y-m-d H:i:s')]);
            $row=$q->fetch(PDO::FETCH_ASSOC);
            if (!$row || $actor<1 || ($this->authorize)($actor,(int)$row['course_id'],(int)$row['cycle_id'],
                'enroll',(int)$row['student_id'],$assignment)!==true) throw new DomainException('denied');
            $q=$this->db->prepare('SELECT e.enrollment_id,e.active FROM TutorEnrollments e
                JOIN TutorPlans p ON e.plan_id=p.plan_id WHERE e.student_id=? AND p.course_id=? AND p.cycle_id=?'.$lock);
            $q->execute([$row['student_id'],$row['course_id'],$row['cycle_id']]);
            $id=hash('sha256',$plan.'|'.$assignment.'|'.$row['student_id']);
            $exists=false;
            foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $prior) {
                if ($prior['enrollment_id']===$id && (int)$prior['active']===1) $exists=true;
                elseif ($prior['enrollment_id']===$id || (int)$prior['active']===1) throw new DomainException('enrollment_conflict');
            }
            if (!$exists) {
                $q=$this->db->prepare('INSERT INTO TutorEnrollments
                    (enrollment_id,assignment_id,student_id,plan_id,active,authorized_by) VALUES (?,?,?,?,1,?)');
                $q->execute([$id,$assignment,$row['student_id'],$plan,$actor]);
            }
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
