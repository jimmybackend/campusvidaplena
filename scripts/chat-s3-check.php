<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') exit(1);
require __DIR__.'/../app/aws.php';
require __DIR__.'/../app/chat-memory.php';
if($argc!==2||$argv[1]!=='--write') {
    fwrite(STDERR,"Uso: php scripts/chat-s3-check.php --write\nCrea un TXT diagnóstico y una segunda versión en Data7/Chats; no elimina objetos.\n");
    exit(2);
}
$chat=null;
try{
    $config=campusAwsConfig();
    if(($config['s3_prefix']??'')!=='Data7/') throw new RuntimeException('Confirma Data7/ en la configuración');
    $config['s3_enabled']=true; // Only the local diagnostic, never changes the configuration file.
    $chat=campusChatNew('diagnostico@example.invalid');
    $chat['turns'][]=['at'=>$chat['created'],'question'=>'PRUEBA TÉCNICA SIN DATOS PERSONALES','reply'=>'Diagnóstico de escritura condicional','status'=>'diagnostic'];
    $chat['etag']=campusChatStore($config,$chat);
    echo "S3 creación condicional: OK\nObjeto: ".$chat['key'].PHP_EOL;
    $chat['turns'][]=['at'=>$chat['created'],'question'=>'SEGUNDA PRUEBA TÉCNICA','reply'=>'Diagnóstico de actualización','status'=>'diagnostic'];
    $chat['etag']=campusChatStore($config,$chat);
    echo "S3 actualización condicional: OK\n";
    $r=campusAwsS3($config)->getObject(['Bucket'=>$config['s3_bucket'],'Key'=>$chat['key']]);
    if((string)$r['Body']!==campusChatTranscript($chat)) throw new RuntimeException('Contenido no coincide');
    echo "S3 lectura y contenido: OK\nEl TXT de diagnóstico se conserva; no se eliminó ningún objeto.\n";
}catch(Aws\Exception\AwsException $e){
    fwrite(STDERR,'AWS: '.($e->getAwsErrorCode()?:'sin código').PHP_EOL);
    exit(1);
}catch(Throwable $e){
    fwrite(STDERR,'Diagnóstico: '.$e::class.PHP_EOL);
    exit(1);
}
