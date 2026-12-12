<?php
declare(strict_types=1);

use Campus\Tutor\{DriveCatalog,Importer,Usage};

require __DIR__.'/../app/tutor-import.php';
require __DIR__.'/../app/tutor-usage.php';

function verify(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "OK $label\n";
}
function rejects(string $code, callable $f): void {
    try { $f(); } catch (DomainException $e) {
        verify($e->getMessage() === $code, $code);
        return;
    }
    throw new RuntimeException("Expected $code");
}

$mysql = isset($argv[3]);
if ($mysql) {
    if (!preg_match('~^/tmp/tutor-db\.[A-Za-z0-9]{8}/db\.sock$~D', $argv[3])) throw new RuntimeException('socket');
    $db = new PDO("mysql:unix_socket={$argv[3]};dbname=tutor_test;charset=utf8mb4",$argv[4],null,
        [PDO::ATTR_EMULATE_PREPARES=>false]);
} else {
    $db = new PDO('sqlite::memory:');
    $db->exec('PRAGMA foreign_keys=ON');
}
$db->exec('
    CREATE TABLE CourseSubjects(id INTEGER PRIMARY KEY);
    CREATE TABLE Users(id INTEGER PRIMARY KEY);
    CREATE TABLE CourseContents(id INTEGER PRIMARY KEY,course_id INT);
    CREATE TABLE ContentResources(id INTEGER PRIMARY KEY,content_id INT);
    INSERT INTO Users VALUES(9);
    INSERT INTO CourseSubjects VALUES(2),(3);
    INSERT INTO CourseContents VALUES(12,2),(13,3);
    INSERT INTO ContentResources VALUES(7,12);');
$sql = file_get_contents(__DIR__.'/../database/tutor-001.sql');
if (!$mysql) $sql = str_replace(' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4', '', $sql);
$db->exec($sql);
$db->exec($sql);
$drive = new class implements DriveCatalog {
    public array $doc, $rows = [];
    public int $reads = 0;
    public function candidates(int $course): array { return $this->rows; }
    public function extract(array $record): array { $this->reads++; return $this->doc; }
};
$drive->doc = json_decode(file_get_contents($argv[1]), true, flags: JSON_THROW_ON_ERROR);
$folder = 'Data99/d_test/';
$r = ['owner'=>'test','course'=>2,'folder'=>$folder,'mime'=>'application/pdf','id'=>'pdf1',
    'revision'=>'v1','sha256'=>$drive->doc['sha256']];
$service = new Importer($db,$drive,'test',$folder,fn($actor,$course,$op)=>$actor===9 && $course===2);
$stage = fn()=>$service->stage(9,2);
rejects('denied',fn()=>$service->stage(7,2));
rejects('missing',$stage);
$drive->rows = [['owner'=>'other']+$r,['folder'=>'Data99/d_other/']+$r];
rejects('missing',$stage);
$drive->rows = [$r,['id'=>'pdf2']+$r];
rejects('ambiguous',$stage);
$drive->rows = [['sha256'=>str_repeat('0',64)]+$r];
rejects('hash',$stage);
$drive->rows = [$r];
$id = $stage();
verify($stage()===$id && $drive->reads===2,'idempotencia sin relectura');
$view = $service->preview(9,2,$id);
verify(count($view['pages'])===2 && !$view['issues'],'estructura');
verify($view['pages'][1]['original_text']===$drive->doc['pages'][1]['text']
    && str_contains($view['pages'][1]['fragments'],'"question"'),'fidelidad y pregunta');
rejects('link',fn()=>$service->link(9,2,$id,1,13,7));
$service->link(9,2,$id,1,12,7);
verify($service->decide(9,2,$id,0,'Revisión docente')===1,'publicar');
rejects('immutable',fn()=>$service->link(9,2,$id,2,12,null));
rejects('conflict',fn()=>$service->decide(9,2,null,0,'Desactualizado'));
$drive->rows[0]['revision']='v2';
$id2 = $stage();
verify($id2!==$id && $service->decide(9,2,$id2,1,'Segunda versión')===2,'versión nueva');
verify($service->decide(9,2,$id,2,'Restaurar primera')===3 &&
    $db->query('SELECT COUNT(*) FROM TutorPages')->fetchColumn()===4,'reversión conserva historial');
$drive->rows[0]['revision']='v3';
$drive->doc['pages'][1]['text']='';
$bad = $stage();
verify(in_array('blank:2',$service->preview(9,2,$bad)['issues'],true),'página vacía');
rejects('issues',fn()=>$service->decide(9,2,$bad,3,'Sin completar'));
$db->exec("INSERT INTO TutorRates VALUES ('demo','mock','test',1,2,20,'2020-01-01','2100-01-01')");
$calls = 0;
$usage = new Usage($db,function ($region,$args) use (&$calls) {
    $calls++;
    if ($calls===1) throw new RuntimeException('private');
    if ($calls===4) return [];
    return ['usage'=>['inputTokens'=>100,'outputTokens'=>50],
        '@metadata'=>['headers'=>['x-amzn-requestid'=>'test-id']],
        'output'=>['message'=>['content'=>[['text'=>$calls===2?'invalid':'{"tipo":"tema"}']]]]];
});
rejects('context',fn()=>$usage->classify($id,1,'invalid'));
rejects('error',fn()=>$usage->classify($id,1,'demo'));
rejects('error',fn()=>$usage->classify($id,1,'demo',1));
verify($usage->classify($id,1,'demo',2)===['tipo'=>'tema'],'reintento');
rejects('unknown_usage',fn()=>$usage->classify($id,2,'demo'));
try { $usage->classify($id,1,'demo'); } catch (PDOException $e) { verify($e->getCode()==='23000','reserva única'); }
verify($calls===4 && (float)$db->query('SELECT SUM(mxn) FROM TutorUsage')->fetchColumn()===0.008
    && $db->query("SELECT COUNT(*) FROM TutorUsage WHERE state='error'")->fetchColumn()===2,
    'suma incluye JSON inválido sin duplicar ni inventar consumo');

require __DIR__.'/../app/tutor-drive.php';
$adapter = new Campus\Tutor\ReadOnlyDrive(fn($course)=>[$r],
    fn($record)=>fopen($argv[2],'rb'), fn($pdf)=>json_decode(file_get_contents($argv[1]),true));
verify((new Importer($db,$adapter,'test',$folder,fn()=>true))->stage(9,2)===$id,'catálogo estable');
verify($adapter->extract($r)['sha256']===$r['sha256'],'bytes del PDF');
rejects('bytes',fn()=>$adapter->extract(['sha256'=>str_repeat('0',64)]+$r));
$drive->rows[0]['revision']='batch';
for ($i=3;$i<=21;$i++) $drive->doc['pages'][]=['number'=>$i,'method'=>'text','text'=>'Página'];
$db->exec($mysql
    ? "CREATE TRIGGER simulated BEFORE INSERT ON TutorPages FOR EACH ROW
       BEGIN IF NEW.page_no=21 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='simulated'; END IF; END"
    : "CREATE TRIGGER simulated BEFORE INSERT ON TutorPages WHEN NEW.page_no=21
    BEGIN SELECT RAISE(ABORT,'simulated'); END");
try { $stage(); throw new RuntimeException('Expected failure'); }
catch (PDOException $e) {
    verify(str_contains($e->getMessage(),'simulated') && !$db->inTransaction()
        && (int)$db->query("SELECT COUNT(*) FROM TutorSources WHERE revision='batch'")->fetchColumn()===0
        && (int)$db->query('SELECT COUNT(*) FROM TutorPages')->fetchColumn()===6,'rollback segundo lote');
}
$db->exec('DROP TRIGGER simulated');
$batch = $stage();
verify(count($service->preview(9,2,$batch)['pages'])===21 && $stage()===$batch,'reintento de lote');

$drive->rows[0]['revision']='ocr-v1';
$drive->doc = json_decode(file_get_contents($argv[1]),true,flags:JSON_THROW_ON_ERROR);
$drive->doc['pages'][1]['method']='ocr';
$ocr = $stage();
$approve = fn($checks)=>$service->decide(9,2,$ocr,3,'Cotejo manual',$checks);
rejects('ocr_review',fn()=>$approve([]));
rejects('ocr_review',fn()=>$approve([2=>str_repeat('0',64)]));
$checks = [2=>hash('sha256',$drive->doc['pages'][1]['text'])];
$limited = new Importer($db,$drive,'test',$folder,fn($actor,$course,$action)=>$action!=='review_ocr');
rejects('denied',fn()=>$limited->decide(9,2,$ocr,3,'Revisar',$checks));
verify($approve($checks)===4 && str_starts_with(
    $db->query('SELECT reason FROM TutorReviews WHERE sequence_no=4')->fetchColumn(),'[OCR '),
    'cotejo OCR registrado');
$drive->rows[0]['revision']='ocr-blank';
$drive->doc['pages'][1]['text']='';
$empty = $stage();
rejects('issues',fn()=>$service->decide(9,2,$empty,4,'Vacía',[2=>hash('sha256','')]));

if (!$mysql) {
    $dir = dirname($argv[1]);
    $drive->doc = json_decode(file_get_contents($dir.'/long.json'),true,flags:JSON_THROW_ON_ERROR);
    $drive->rows[0]['revision']='long';
    $drive->rows[0]['sha256']=hash_file('sha256',$dir.'/long.pdf');
    $long = $stage();
    $pages = $service->preview(9,2,$long)['pages'];
    verify(count($pages)===115 && $long===$stage(),'115 páginas sintéticas sin duplicación');
    $correct = true;
    for ($n=3; $n<=115; $n++) {
        $correct = $correct && (int)$pages[$n-1]['page_no']===$n
            && trim($pages[$n-1]['original_text'])==="Lectura sintética $n";
    }
    verify($correct,'orden y texto hasta la última página');
}

$drive->rows[0]['revision']='paged';
$drive->doc['pages']=[];
foreach ([
    "Índice\nSubcompetencia 1\nSubcompetencia 2",
    "Introducción a la asignatura\nObjetivo general",
    "SUBCOMPETENCIA 1\nPortada",
    "SUBCOMPETENCIA 1 / 1\nIntroducción\nObjetivos",
    "SUBCOMPETENCIA 1 · ACTIVIDAD 1 · PRELIMINAR",
    "SUBCOMPETENCIA 1 · ACTIVIDAD 2",
    "SUBCOMPETENCIA 1 · ACTIVIDAD 2 · CONTINUACIÓN",
    "SUBCOMPETENCIA 1 · LECTURA\n1. Texto A\nproducto final dentro de un párrafo",
    "SUBCOMPETENCIA 1 · LECTURA\n1. Texto A",
    "SUBCOMPETENCIA 1 · ACTIVIDAD 3\nAutoevaluación 1",
    "SUBCOMPETENCIA 1 · ACTIVIDAD 3\nPreguntas de la autoevaluación 1\n1. Ejemplo A",
    "SUBCOMPETENCIA 1 · ACTIVIDAD 3\nPreguntas de la autoevaluación 1\n2. Ejemplo B",
    "Cierre\nProducto final integrador\nReferencias"
] as $index=>$text) {
    $drive->doc['pages'][]=['number'=>$index+1,'method'=>'text','text'=>$text];
}
$draft=$service->preview(9,2,$stage());
$marks=[];
foreach ($draft['pages'] as $page) {
    foreach (json_decode($page['fragments'],true,flags:JSON_THROW_ON_ERROR) as $mark) {
        $marks[$mark['type']][]=$mark['unit'];
    }
}
verify($marks['unit']===[1] && $marks['diagnostic']===[1] && $marks['activity']===[1,1],'cabeceras repetidas');
verify($marks['topic']===[1] && $marks['topic_continuation']===[1],'continuación de lectura');
verify($marks['question']===[1,1] && !in_array('question_order:1',$draft['issues'],true),'preguntas entre páginas');
verify($marks['product']===[0] && in_array('missing:1:product',$draft['issues'],true),'producto global separado');
$drive->rows[0]['revision']='paged-gap';
$drive->doc['pages'][11]['text']=str_replace('2. Ejemplo','3. Ejemplo',$drive->doc['pages'][11]['text']);
verify(in_array('question_order:1',$service->preview(9,2,$stage())['issues'],true),'salto de numeración');

$drive->rows[0]['revision']='linked';
$drive->doc['pages']=[];
foreach ([
    "SUBCOMPETENCIA 1\nPortada",
    "SUBCOMPETENCIA 1 · ACTIVIDAD 1 · PRELIMINAR\nTema 8 (pp. 4-5)",
    "SUBCOMPETENCIA 1 · ACTIVIDAD 2\nTema 8 (pp. 4–5)",
    "SUBCOMPETENCIA 1 · LECTURA PARA LA ACTIVIDAD 2\n8. Ejemplo\n8.1. Un subtema",
    "SUBCOMPETENCIA 1 · LECTURA PARA LA ACTIVIDAD 2 · CONTINUACIÓN\n8. Ejemplo\nB. Otro apartado",
    "SUBCOMPETENCIA 1 · LECTURA COMPLEMENTARIA OBLIGATORIA\n9. Otra lectura",
    "SUBCOMPETENCIA 1 · ACTIVIDAD 4\nAutoevaluación 1\nTema 9 (p. 6)",
    "SUBCOMPETENCIA 2\nPortada",
    "SUBCOMPETENCIA 2 · ACTIVIDAD 2\nTema 8 (pp. 4-5)"
] as $index=>$text) {
    $drive->doc['pages'][]=['number'=>$index+1,'method'=>'text','text'=>$text];
}
$preview=$service->preview(9,2,$stage());
$one=$preview['units'][1];
verify(count($one['readings'])===2 && $one['readings'][8]['pages']===[4,5],'lectura única multipágina');
verify($one['activities'][1]['role']==='diagnostic' && $one['activities'][1]['readings'][8]===[2]
    && $one['activities'][2]['readings'][8]===[3,4,5],'lectura compartida y páginas de referencia');
verify($one['mandatory']===[9] && $one['activities'][4]['role']==='assessment'
    && isset($one['activities'][4]['readings'][9]),'complementaria obligatoria y autoevaluación');
verify(array_column($one['readings'][8]['sections'],'key')===['8.1','B'],'apartados internos');
verify(!$preview['units'][2]['activities'][2]['readings']
    && in_array('unresolved:2:2:8:9',$preview['issues'],true),'aislamiento entre subcompetencias');
$drive->rows[0]['revision']='bad-range';
$drive->doc['pages'][1]['text']=str_replace('4-5','4-6',$drive->doc['pages'][1]['text']);
$wrong=$service->preview(9,2,$stage());
verify(in_array('range:1:1:8:2',$wrong['issues'],true)
    && !$wrong['units'][1]['activities'][1]['readings'],'rango incorrecto no vinculado');

$sql2 = file_get_contents(__DIR__.'/../database/tutor-002.sql');
if (!$mysql) $sql2 = str_replace(' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4','',$sql2);
$db->exec($sql2);
$db->exec($sql2);
$set = new class implements DriveCatalog {
    public array $rows, $texts;
    public int $reads = 0;
    public function candidates(int $course): array { return $this->rows; }
    public function extract(array $record): array {
        $this->reads++;
        $text = $this->texts[$record['id']];
        return ['sha256'=>hash('sha256',$text),'pages'=>[['number'=>1,'method'=>'text','text'=>$text]]];
    }
};
$set->texts=['a'=>"Unidad I\nTema 1\nLectura\n1.1 Apartado", 'b'=>"¿Pregunta original?\nSubcompetencia 2\nActividad 1"];
$make = fn($k,$pos)=>['id'=>$k,'course'=>2,'owner'=>'test','folder'=>$folder,'mime'=>'application/pdf',
    'revision'=>'1','collection'=>'synthetic','position'=>$pos,'parts'=>2,'edition'=>'A',
    'sha256'=>hash('sha256',$set->texts[$k])];
$a=$make('a',1);
$b=$make('b',2);
$plan = new Importer($db,$set,'test',$folder,fn($actor,$course,$op)=>$actor===9 && $course===2);
$requests=0;
$mode='ok';
$meter = new Usage($db,function ($region,$args) use (&$requests,&$mode) {
    $requests++;
    $lines=json_decode($args['messages'][0]['content'][0]['text'],true,flags:JSON_THROW_ON_ERROR);
    $tags=$lines[1]==='Unidad I' ? ['unidad','tema_principal','lectura','subtema'] : ['pregunta','subcompetencia','actividad'];
    $marks=[];
    foreach ($tags as $index=>$kind) $marks[]=['linea'=>$index+1,'tipo'=>$kind];
    if ($mode==='fake') $marks[0]['linea']=10000;
    if ($mode==='extra') $marks[0]['sql']='forbidden';
    return ['usage'=>['inputTokens'=>20,'outputTokens'=>10],'stopReason'=>'end_turn',
        'output'=>['message'=>['content'=>[['text'=>json_encode(['marcas'=>$marks])]]]]];
});
$propose=fn($retry=0)=>$plan->propose(9,2,$meter,'demo',$retry);
$set->rows=[$a];
rejects('missing_part',$propose);
$set->rows=[$a,['edition'=>'other']+$b];
rejects('ambiguous',$propose);
$set->rows=[$a,['position'=>1]+$b];
rejects('ambiguous',$propose);
$set->rows=[$a,['sha256'=>$a['sha256']]+$b];
rejects('ambiguous',$propose);
verify(!$requests && !$set->reads,'manifiesto inválido sin lecturas ni inferencia');
$set->rows=[$b,$a];
rejects('denied',fn()=>$plan->propose(10,2,$meter,'demo'));
$draft=$propose();
verify($draft['status']==='review' && count($draft['units'])===2 && !$draft['issues'],'borrador dinámico');
$first=$draft['units'][1]['steps'][1];
verify($first['start']['kind']==='tema_principal' && $first['start']['source']===$draft['sources'][0]
    && $draft['units'][2]['steps'][1]['order']===2,'secuencia en orden del catálogo');
verify($first['questions'][0]['source']===$draft['sources'][1] && $first['questions'][0]['line']===1
    && count($first['materials'])===2,'pregunta y lectura entre archivos');
verify($propose()===$draft && $requests===2 && $set->reads===2,'reutiliza estructura sin releer ni facturar');
$set->rows=[['revision'=>'2']+$b,$a];
$mode='fake';
rejects('error',$propose);
$mode='extra';
rejects('error',fn()=>$propose(1));
$mode='ok';
$next=$propose(2);
verify($next['id']!==$draft['id'] && $requests===5 && $set->reads===3,'solo reprocesa la parte modificada');
verify((int)$db->query('SELECT COUNT(*) FROM TutorDrafts')->fetchColumn()===2
    && (int)$db->query('SELECT COUNT(*) FROM TutorPageMaps')->fetchColumn()===3,'versiones y marcas atómicas');
$set->rows=[array_diff_key($a,array_flip(['collection','edition','parts','position']))];
verify(count($propose()['sources'])===1 && $requests===5,'un solo PDF sin manifiesto');

$set->rows=[['revision'=>'3']+$a,['revision'=>'3']+$b];
$mode='fake';
rejects('error',$propose);
rejects('retry',$propose);
$mode='ok';
$completed=$propose(1);
verify(count($completed['units'])===2 && $requests===8,'reanuda error y procesa la siguiente página sin reintento ficticio');
$forbidden=new Importer($db,$set,'test',$folder,fn($actor,$course,$action)=>$action!=='organize');
rejects('denied',fn()=>$forbidden->propose(9,2,$meter,'demo'));

$closure=Campus\Tutor\Program::build([['source',1,['U','A','E'],[
    ['tipo'=>'unidad','linea'=>1],['tipo'=>'actividad','linea'=>2],['tipo'=>'evidencia','linea'=>3]
]]]);
verify(count($closure['units'][1]['steps'])===1 && $closure['closing'][0]['line']===3,'evidencia global fuera de la última unidad');
