<?php
declare(strict_types=1);

use Campus\Tutor\{Academic,PlanRegistry};
require __DIR__.'/../app/tutor-plan.php';
require __DIR__.'/../app/tutor-calendar.php';
require __DIR__.'/../app/bootstrap.php';
require __DIR__.'/../app/screens.php';

function checkF2(bool $value, string $name): void {
    if (!$value) throw new RuntimeException($name);
    echo "OK $name\n";
}
function denyF2(callable $run, string $expected): void {
    try { $run(); } catch (DomainException $e) {
        checkF2($e->getMessage()===$expected,$expected);
        return;
    }
    throw new RuntimeException($expected);
}
function stepsF2(int $count): array {
    $kinds=['course_intro','unit_intro','diagnostic',...array_fill(0,$count,'activity'),
        'integration','product','assessment','evidence'];
    $list=[];
    foreach ($kinds as $i=>$kind) {
        $list[]=['key'=>"s$i",'kind'=>$kind,'unit'=>in_array($kind,['course_intro','evidence'],true)?0:1,
            'title'=>"Actividad <$i>",'requires'=>$i?['s'.($i-1)]:[],'origin'=>'source',
            'source'=>str_repeat('a',64),'page'=>1,'weight_bp'=>$kind==='evidence'?10000:0,
            'rubric_version'=>'r1','opens'=>'2031-01-01 06:00:00','due'=>'2031-02-01 06:00:00'];
    }
    return $list;
}
$db=new PDO('sqlite::memory:');
$db->exec("PRAGMA foreign_keys=ON;
CREATE TABLE Users(id INTEGER PRIMARY KEY, role TEXT,userstatus TEXT);
CREATE TABLE Schools(id INTEGER PRIMARY KEY,school_status TEXT);
CREATE TABLE UserSchools(UserId INT,SchoolId INT);
CREATE TABLE Programs(id INTEGER PRIMARY KEY,school_id INT,program_status TEXT);
CREATE TABLE CourseSubjects(id INTEGER PRIMARY KEY,program_id INT,name TEXT,status TEXT);
CREATE TABLE Cycles(id INTEGER PRIMARY KEY,cycle TEXT,program_id INT,cycle_status TEXT);
CREATE TABLE Classrooms(id INTEGER PRIMARY KEY,cycle_Id INT,status TEXT);
CREATE TABLE AssignStudentsToClassroom(id INTEGER PRIMARY KEY,student_id INT,cycle_id INT,program_id INT,classroom_id INT,estado TEXT);
CREATE TABLE TutorDrafts(draft_id TEXT PRIMARY KEY,course_id INT,source_order TEXT,outline_json TEXT);
CREATE TABLE TutorSources(digest TEXT PRIMARY KEY,course_id INT,page_count INT);
INSERT INTO Users VALUES(5,'Alumno','Activo'),(6,'Alumno','Activo'),(9,'Administración','Activo');
INSERT INTO Schools VALUES(10,'Activo');
INSERT INTO UserSchools VALUES(5,10),(6,10);
INSERT INTO Programs VALUES(7,10,'Activo');
INSERT INTO CourseSubjects VALUES(8,7,'Estudio <X>','Activo');
INSERT INTO Cycles VALUES(1,'A',7,'Activo'),(2,'B',7,'Activo');
INSERT INTO Classrooms VALUES(1,1,'Activo'),(2,2,'Activo');
INSERT INTO AssignStudentsToClassroom VALUES(1,5,1,7,1,'Activo'),(2,5,2,7,2,'Activo'),(3,6,1,7,1,'Activo');");
$sql=str_replace(' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4','',file_get_contents(__DIR__.'/../database/tutor-003.sql'));
$db->exec($sql);
$db->exec($sql);
$src=str_repeat('a',64);
$db->prepare('INSERT INTO TutorSources VALUES (?,8,1)')->execute([$src]);
$db->prepare('INSERT INTO TutorDrafts VALUES (?,8,?,?)')->execute(['d',json_encode([$src]),json_encode([
    'sources'=>[$src],'issues'=>['review'],'source_warnings'=>[]])]);
$zone='America/Mexico_City';
$policy=['minimum_bp'=>7500,'version'=>1,'rubrics'=>['r1'=>['Criterio sintético']]];
foreach ([2,3,4] as $n) checkF2(!Academic::validate(stepsF2($n),$policy,$zone),"plan de $n actividades");
checkF2((bool)Academic::validate(stepsF2(5),$policy,$zone),'máximo de actividades');
checkF2((bool)Academic::validate(stepsF2(2),[],$zone),'sin nota mínima');
$steps=stepsF2(2);
$invalid=$steps;
$invalid[3]['requires']=[];
checkF2((bool)Academic::validate($invalid,$policy,$zone),'salto de requisito');
$invalid=$steps;
$invalid[3]['origin']='proposal';
checkF2((bool)Academic::validate($invalid,$policy,$zone),'propuesta sin aprobación');
$registry=new PlanRegistry($db,fn($id,$course,$cycle,$action)=>$id===9 && $course===8);
$register=fn($cycle,$version,$approve,$resolve)=>$registry->register(9,'d',$cycle,$version,$zone,$policy,$steps,
    $resolve?['review'=>'Cotejo autorizado']:[],$approve);
denyF2(fn()=>$register(1,1,true,false),'unresolved');
$draft=$register(1,1,false,false);
checkF2(!$draft['approved'] && $draft['issues']===['review'],'incidencia registrada');
denyF2(fn()=>$register(1,1,true,true),'version_conflict');
$academic=new Academic($db,10);
$now=new DateTimeImmutable('2031-01-01 06:00:00 UTC');
$add=$db->prepare('INSERT INTO TutorEnrollments VALUES(?,?,5,?,1,9)');
$add->execute(['old',1,$draft['plan']]);
checkF2(!$academic->calendar(5,$now),'sin calendario no aprobado');
foreach ([1,2] as $cycle) {
    $plan=$register($cycle,2,true,true);
    $add->execute(["e$cycle",$cycle,$plan['plan']]);
    checkF2($register($cycle,2,true,true)===$plan,"repetición ciclo $cycle");
}
$calendar=fn()=>$academic->calendar(5,$now);
checkF2(count($calendar())===2,'dos ciclos');
checkF2(!$academic->calendar(6,$now),'mismo grupo sin matrícula');
checkF2(!(new Academic($db,11))->calendar(5,$now),'otra escuela');
denyF2(fn()=>$academic->requireAvailable(6,'e1','s0',$now),'denied');
denyF2(fn()=>$academic->requireAvailable(5,'e1','s1',$now),'denied');
denyF2(fn()=>$academic->requireAvailable(5,'e1','s0',$now->modify('-1 second')),'denied');
checkF2($academic->requireAvailable(5,'e1','s0',$now)['can_start'],'apertura inclusiva');
$end=new DateTimeImmutable('2031-02-01 06:00:00 UTC');
checkF2($academic->requireAvailable(5,'e1','s0',$end)['can_start'],'cierre inclusivo');
denyF2(fn()=>$academic->requireAvailable(5,'e1','s0',$end->modify('+1 second')),'denied');
$event=$db->prepare("INSERT INTO TutorStepEvents VALUES ('e1',?,?,?, ?,9,'2031-01-01 06:00:00')");
foreach (['s0','s1','s2'] as $key) $event->execute([$key,1,'completed',null]);
checkF2($academic->requireAvailable(5,'e1','s3',$now)['can_start'],'diagnóstico terminado');
$event->execute(['s3',1,'submitted',null]);
denyF2(fn()=>$academic->requireAvailable(5,'e1','s4',$now),'denied');
$event->execute(['s3',2,'graded',7499]);
denyF2(fn()=>$academic->requireAvailable(5,'e1','s4',$now),'denied');
$event->execute(['s3',3,'graded',7500]);
checkF2($academic->requireAvailable(5,'e1','s4',$now)['can_start'],'umbral aprobado');
denyF2(fn()=>$academic->requireAvailable(5,'e2','s4',$now),'denied');
$event->execute(['s3',4,'graded',7000]);
denyF2(fn()=>$academic->requireAvailable(5,'e1','s4',$now),'denied');
ob_start();
campusCalendarScreen($calendar());
$html=ob_get_clean();
checkF2(str_contains($html,'Estudio &lt;X&gt;') && !str_contains($html,'Estudio <X>') && str_contains($html,'Requiere corrección'),'HTML escapado y estado');
$db->exec("UPDATE AssignStudentsToClassroom SET estado='Inactivo' WHERE id=1");
checkF2(count($calendar())===1,'baja acotada por ciclo');
$approved=$register(1,2,true,true)['plan'];
denyF2(fn()=>$registry->enroll(9,2,$approved),'denied');
denyF2(fn()=>$registry->enroll(5,3,$approved),'denied');
denyF2(fn()=>$registry->enroll(9,3,$draft['plan']),'denied');
$id=$registry->enroll(9,3,$approved);
checkF2($registry->enroll(9,3,$approved)===$id && count($academic->calendar(6,$now))===1,'matrícula explícita idempotente');
$db->exec("UPDATE TutorEnrollments SET active=0 WHERE student_id=6");
denyF2(fn()=>$registry->enroll(9,3,$approved),'enrollment_conflict');
checkF2(!$academic->calendar(6,$now),'baja no reactivada');

$two=stepsF2(2);
$endStep=array_pop($two);
$copy=array_slice($two,1);
foreach ($copy as $s) {
    $s['unit']=2;
    $s['key']='next_'.$s['key'];
    $s['requires']=[end($two)['key']];
    $two[]=$s;
}
$endStep['requires']=[end($two)['key']];
$two[]=$endStep;
checkF2(!Academic::validate($two,$policy,$zone),'dependencia entre subcompetencias y cierre único');
$two[2]['due']='2031-02-31 12:00:00';
checkF2((bool)Academic::validate($two,$policy,$zone),'fecha inválida');
checkF2((bool)Academic::validate($steps,$policy,'Invalid/Zone'),'zona institucional inválida');
$bad=$steps;
$bad[3]['page']=99;
denyF2(fn()=>$registry->register(9,'d',1,4,$zone,$policy,$bad,['review'=>'Validado'],true),'unresolved');
checkF2(!str_contains(json_encode($calendar()),'rubrics'),'sin reglas internas en respuesta');
