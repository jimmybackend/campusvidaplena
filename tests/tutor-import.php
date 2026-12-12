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
