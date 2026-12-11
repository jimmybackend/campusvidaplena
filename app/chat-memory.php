<?php
declare(strict_types=1);

/** Local, bounded rate limiter for the single Campus EC2; no SQL. */
function campusChatRate(array $config, string $ip, string $session): bool
{
    $base = session_save_path();
    if ($base === '' || !is_dir($base) || !is_writable($base)) throw new RuntimeException('Private session directory unavailable');
    $dir = $base . '/vida-chat';
    if (!is_dir($dir) && !@mkdir($dir, 0700) && !is_dir($dir)) throw new RuntimeException('Chat rate directory unavailable');
    $file = fopen($dir . '/rate.json', 'c+');
    if ($file === false) throw new RuntimeException('Chat rate file unavailable');
    try {
        if (!flock($file, LOCK_EX)) throw new RuntimeException('Chat rate lock unavailable');
        $now = time();
        $raw = stream_get_contents($file, 262145);
        if ($raw === false || strlen($raw) > 262144) throw new RuntimeException('Chat rate data invalid');
        $s = $raw === '' ? [] : json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
        if (!is_array($s)) throw new RuntimeException('Chat rate state invalid');
        $day = intdiv($now, 86400);
        $hour = intdiv($now, 3600);
        if (($s['day'] ?? null) !== $day) $s = ['day'=>$day,'daily'=>0];
        if (($s['hour'] ?? null) !== $hour) {
            $s['hour']=$hour; $s['hourly']=0; $s['ip']=[]; $s['session']=[];
        }
        $a = hash('sha256', $ip);
        $b = hash('sha256', $session);
        if ($s['daily'] >= max(1,min(2000,(int)($config['requests_per_day'] ?? 200)))
            || $s['hourly'] >= max(1,min(500,(int)($config['requests_per_hour'] ?? 60)))
            || ($s['ip'][$a] ?? 0) >= 8 || ($s['session'][$b] ?? 0) >= 8) return false;
        ++$s['daily']; ++$s['hourly'];
        $s['ip'][$a] = ($s['ip'][$a] ?? 0)+1;
        $s['session'][$b] = ($s['session'][$b] ?? 0)+1;
        $json = json_encode($s, JSON_THROW_ON_ERROR);
        rewind($file);
        if (!ftruncate($file, 0) || fwrite($file, $json) !== strlen($json) || !fflush($file)) throw new RuntimeException('Chat rate write failed');
        return true;
    } finally { flock($file, LOCK_UN); fclose($file); }
}

function campusChatNew(string $email): array
{
    $now = new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City'));
    return ['email'=>$email,'created'=>$now->format(DATE_ATOM),
        'key'=>'Data7/Chats/'.$now->format('d-m-Y').'/f_'.bin2hex(random_bytes(8)).'-Chat-'.$now->format('Ymd-His').'.txt',
        'turns'=>[],'strikes'=>0,'off_topic_streak'=>0,'etag'=>null];
}

function campusChatTranscript(array $chat): string
{
    $text = "CAMPUS MÓVIL VIDA PLENA\nRegistro de orientación académica\nFecha: ".$chat['created']."\nCorreo declarado (no verificado): ".$chat['email']."\nConsentimiento de almacenamiento: sí\n\n";
    $block = static function(string $value): string {
        $value = str_replace(["\r\n","\r"],"\n",$value);
        $value = preg_replace('~[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\x{202A}-\x{202E}\x{2066}-\x{2069}]~u','',$value) ?? '';
        return '  '.str_replace("\n","\n  ",$value);
    };
    foreach ($chat['turns'] as $turn) {
        $text .= '['.$turn['at']."] ASPIRANTE:\n".$block($turn['question'])."\nASISTENTE:\n".$block($turn['reply'])."\nEstado: ".$turn['status']."\n\n";
    }
    return $text;
}

function campusChatStore(array $config, array $chat): string
{
    if (($config['s3_prefix'] ?? '') !== 'Data7/' || !preg_match('~^Data7/Chats/(?:\d{2}-\d{2}-\d{4}|\d{4}/\d{2}/\d{2})/f_[a-f0-9]{16}-Chat-\d{8}-\d{6}\.txt$~D', $chat['key'])) {
        throw new RuntimeException('Chat storage root invalid');
    }
    $s3 = campusAwsS3($config);
    $args = ['Bucket'=>$config['s3_bucket'],'Key'=>$chat['key'],
        'Body'=>campusChatTranscript($chat),'ContentType'=>'text/plain; charset=utf-8',
        'ServerSideEncryption'=>'AES256','CacheControl'=>'no-store'];
    if ($chat['etag'] === null) $args['IfNoneMatch']='*';
    else $args['IfMatch']=$chat['etag'];
    $r = $s3->putObject($args);
    if (empty($r['ETag'])) throw new RuntimeException('Storage confirmation missing');
    return (string)$r['ETag'];
}

function campusChatModeration(string $message): bool
{
    return preg_match('~\b(?:pendej[oa]s?|imb[eé]cil(?:es)?|est[uú]pid[oa]s?|idiotas?|vete a la mierda|hij[oa] de puta)\b~iu', $message) === 1;
}

function campusChatBlocked(array $chat): bool
{
    return ($chat['strikes'] ?? 0)>=3 || ($chat['off_topic_streak'] ?? 0)>=3 || count($chat['turns'] ?? [])>=30;
}

function campusChatModelText(string $text): string
{
    return preg_replace([
        '~[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}~i',
        '~\b[A-Z]{4}\d{6}[HM][A-Z]{5}[A-Z0-9]\d\b~i',
        '~(?<!\d)(?:\+?52[ -]?)?(?:\d[ -]?){9}\d(?!\d)~',
    ], '[dato omitido]', $text) ?? '';
}

function campusChatFacts(array $catalog): array
{
    $str = static function(mixed $v): string {
        if (!is_string($v) || trim($v)==='') throw new RuntimeException('Missing catalog fact');
        return $v;
    };
    $list = static function(array $v) use ($str): string {
        if ($v===[]) throw new RuntimeException('Empty catalog fact');
        return implode("\n",array_map(static fn($item) => '• '.$str($item),$v));
    };
    $program = $str($catalog['programa'] ?? null);
    $facts = [
        'saludo'=>'¡Dios te bendiga! Con gusto te oriento sobre la '.$program.'.',
        'duracion'=>'La '.$program.' dura '.$str($catalog['duracion']['texto']??null).' ('.(int)$catalog['duracion']['cuatrimestres'].' cuatrimestres de '.(int)$catalog['duracion']['semanasPorCiclo'].' semanas).',
        'modalidad'=>'Modalidad: '.$str($catalog['modalidad']??null).".\n".implode("\n",array_map(static fn($v)=>'• '.$str($v['nombre']).': '.$str($v['detalle']),$catalog['opciones'])),
        'ubicacion'=>'El Campus se encuentra en '.$str($catalog['ubicacion']??null).'.',
        'admision'=>"Requisitos de admisión:\n".$list($catalog['admision']),
        'objetivo'=>$str($catalog['objetivo']??null),
        'egreso'=>"Perfil de egreso:\n".$list($catalog['egreso']),
        'campo_laboral'=>"Campo laboral:\n".$list($catalog['campoLaboral']),
        'titulacion'=>"Opciones de titulación:\n".$list($catalog['titulacion']),
        'contacto'=>'Puedes comunicarte por WhatsApp al '.$str($catalog['whatsapp']['texto']??null).' o por correo a inf@campusvidaplena.com.mx.',
        'inscripcion'=>'Para iniciar tu solicitud de registro, pulsa «Quiero inscribirme». El Campus te orientará sobre los pasos de admisión.',
        'dato_no_publicado'=>'Ese dato no está confirmado en la información institucional disponible. Te recomendamos consultarlo directamente con el Campus.',
    ];
    $plan=[];
    foreach($catalog['plan'] as $term) {
        $n=(int)$term['cuatrimestre'];
        if ($n<1 || $n>8 || isset($facts['plan_'.$n])) throw new RuntimeException('Invalid curriculum');
        $facts['plan_'.$n]='Cuatrimestre '.$n.":\n".$list($term['materias']);
        $plan[]=$facts['plan_'.$n];
    }
    if(count($plan)!==8) throw new RuntimeException('Incomplete curriculum');
    $facts['plan']=implode("\n\n",$plan);
    return $facts;
}

/** The model can select facts, not author arbitrary text visible to visitors. */
function campusChatDecision(string $raw,array $facts): array
{
    $raw=trim($raw);
    if(preg_match('~\A\x60{3}(?:json)?\s*(.*?)\s*\x60{3}\z~is',$raw,$m)===1) $raw=$m[1];
    $data=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
    if(!is_array($data)||!in_array($data['status']??null,['allowed','off_topic','abuse'],true)) throw new RuntimeException('Invalid model decision');
    if($data['status']!=='allowed') return ['status'=>$data['status'],'reply'=>'','keys'=>[]];
    $keys=$data['keys']??null;
    if(!is_array($keys)||!array_is_list($keys)||count($keys)<1||count($keys)>3) throw new RuntimeException('Invalid fact selection');
    $parts=[];
    foreach($keys as $key) {
        if(!is_string($key)||!isset($facts[$key])) throw new RuntimeException('Unknown fact selection');
        $parts[$key]=$facts[$key];
    }
    return ['status'=>'allowed','reply'=>implode("\n\n",$parts),'keys'=>array_keys($parts)];
}
