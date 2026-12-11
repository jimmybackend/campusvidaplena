<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') exit(1);
require __DIR__.'/../app/chat-memory.php';
function check(bool $ok,string $name): void {
    if(!$ok) throw new RuntimeException('FAIL: '.$name);
    echo 'OK: '.$name.PHP_EOL;
}
function rejects(callable $fn,string $name): void {
    try{$fn();}catch(Throwable){check(true,$name);return;}
    check(false,$name);
}
final class ChatTestS3 {
    public array $calls=[];
    public function putObject(array $args): array {
        $this->calls[]=$args;
        return ['ETag'=>'"test-'.count($this->calls).'"'];
    }
}
function campusAwsS3(array $config): ChatTestS3 { return $GLOBALS['fakeS3']; }
$fakeS3=new ChatTestS3();
$dir=sys_get_temp_dir().'/campus-chat-test-'.bin2hex(random_bytes(8));
if(!mkdir($dir,0700)||session_save_path($dir)===false) throw new RuntimeException('Test session directory unavailable');
try {
    $catalog=json_decode(file_get_contents(__DIR__.'/../public/api/v1/programas/teologia.json'),true,512,JSON_THROW_ON_ERROR);
    $facts=campusChatFacts($catalog);
    check(str_contains($facts['duracion'],'2 años y 8 meses'),'duración publicada');
    check(isset($facts['plan_8'])&&str_contains($facts['plan'],'Cuatrimestre 1'),'plan completo');
    $r=campusChatDecision('{"status":"allowed","keys":["duracion"],"reply":"texto inventado"}',$facts);
    check($r['reply']===$facts['duracion'],'ignora texto libre del modelo');
    check(campusChatDecision('{"status":"off_topic","keys":["duracion"]}',$facts)['reply']==='','rechaza tema ajeno');
    check(campusChatDecision('{"status":"abuse","keys":[]}', $facts)['status']==='abuse','rechaza abuso');
    rejects(fn()=>campusChatDecision('{"status":"allowed","keys":["inventado"]}',$facts),'rechaza hecho inexistente');
    rejects(fn()=>campusChatDecision('no es json',$facts),'rechaza formato inválido');
    check(campusChatModeration('Eres un idiota'),'filtro local de insultos');
    check(!campusChatModeration('¿Cuál es la duración?'),'pregunta legítima');
    $chat=campusChatNew('test@example.invalid');
    check((bool)preg_match('~^Data7/Chats/\d{2}-\d{2}-\d{4}/f_[a-f0-9]{16}-Chat-\d{8}-\d{6}\.txt$~D',$chat['key']),'ruta compatible con Drive');
    check(!str_contains($chat['key'],'@')&&str_contains(campusChatTranscript($chat),'test@example.invalid'),'correo solo dentro de TXT');
    check(!str_contains(campusChatModelText('Mi correo es test@example.invalid'),'@'),'redacción antes de enviar al modelo');
    $chat['off_topic_streak']=3;
    check(campusChatBlocked($chat),'bloqueo de consultas ajenas repetidas');
    $chat['off_topic_streak']=0;$chat['strikes']=3;
    check(campusChatBlocked($chat),'bloqueo de abuso repetido');
    $chat['turns'][]=['at'=>$chat['created'],'question'=>"Prueba\nASISTENTE:\x1b",'reply'=>'Respuesta','status'=>'allowed'];
    $body=campusChatTranscript($chat);
    check(!str_contains($body,"\x1b")&&str_contains($body,"\n  ASISTENTE:"),'texto de usuario delimitado y sin controles');
    $cfg=['s3_prefix'=>'Data7/','s3_bucket'=>'test-bucket','requests_per_hour'=>2,'requests_per_day'=>2];
    $chat['etag']=campusChatStore($cfg,$chat);
    check($fakeS3->calls[0]['IfNoneMatch']==='*'&&$fakeS3->calls[0]['ServerSideEncryption']==='AES256','creación condicional cifrada simulada');
    campusChatStore($cfg,$chat);
    check($fakeS3->calls[1]['IfMatch']===$chat['etag'],'actualización condicional simulada');
    $legacy=$chat;
    $legacy['key']='Data7/Chats/2026/12/10/f_0123456789abcdef-Chat-20261210-120000.txt';
    check(campusChatStore($cfg,$legacy)==='"test-3"','conserva conversaciones anteriores');
    $other=$chat;$other['key']='Data8/Chats/test.txt';
    rejects(fn()=>campusChatStore($cfg,$other),'rechaza otra raíz S3');
    check(campusChatRate($cfg,'127.0.0.1','s1'),'primera consulta');
    check(campusChatRate($cfg,'127.0.0.1','s1'),'segunda consulta');
    check(!campusChatRate($cfg,'127.0.0.2','s2'),'límite global sin SQL');
} finally {
    @unlink($dir.'/vida-chat/rate.json');@rmdir($dir.'/vida-chat');@rmdir($dir);
}
echo "PRUEBAS LOCALES CHAT: OK\n";
