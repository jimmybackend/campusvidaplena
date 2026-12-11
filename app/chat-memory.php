<?php
declare(strict_types=1);

/** Local, bounded rate limiter for the single Campus EC2; no SQL. */
function campusChatRate(array $config, string $ip, string $session): bool
{
    $dir = session_save_path() . '/vida-chat';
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
        'key'=>'Data7/Chats/'.$now->format('Y/m/d').'/'.$now->format('His').'-'.bin2hex(random_bytes(16)).'.txt',
        'turns'=>[],'strikes'=>0,'etag'=>null];
}

function campusChatTranscript(array $chat): string
{
    $text = "CAMPUS MÓVIL VIDA PLENA\nRegistro de orientación académica\nFecha: ".$chat['created']."\nCorreo declarado (no verificado): ".$chat['email']."\nConsentimiento de almacenamiento: sí\n\n";
    foreach ($chat['turns'] as $turn) {
        $text .= '['.$turn['at']."] ASPIRANTE:\n".$turn['question']."\nASISTENTE:\n".$turn['reply']."\nEstado: ".$turn['status']."\n\n";
    }
    return $text;
}

function campusChatStore(array $config, array $chat): string
{
    if (($config['s3_prefix'] ?? '') !== 'Data7/' || !preg_match('~^Data7/Chats/\d{4}/\d{2}/\d{2}/\d{6}-[a-f0-9]{32}\.txt$~D', $chat['key'])) {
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

function campusChatDecision(string $raw): array
{
    $data = json_decode(trim($raw), true, 8, JSON_THROW_ON_ERROR);
    if (!is_array($data) || !in_array($data['status'] ?? null, ['allowed','off_topic','abuse'], true)) throw new RuntimeException('Invalid model decision');
    if ($data['status'] !== 'allowed') return ['status'=>$data['status'],'reply'=>''];
    if (!is_string($data['reply'] ?? null) || trim($data['reply']) === '') throw new RuntimeException('Empty model answer');
    return ['status'=>'allowed','reply'=>mb_substr(trim($data['reply']),0,3000)];
}
