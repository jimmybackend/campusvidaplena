<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}
require_once __DIR__ . '/../app/aws.php';

$prefix = $argv[1] ?? '';
$write = ($argv[2] ?? '') === '--write';
if (!preg_match('~^Data(?:[2-9]|[1-9][0-9]+)/$~D', $prefix)
    || ($argc !== 2 && !($argc === 3 && $write))) {
    fwrite(STDERR, "Uso: php scripts/aws-check.php Data<ID>/ [--write]\n");
    exit(2);
}
$key = null;
$uploaded = false;
try {
    $config = campusAwsConfig();
    $bucket = (string)($config['s3_bucket'] ?? '');
    if ($bucket === '') throw new RuntimeException('Bucket no configurado');
    if (!empty($config['s3_prefix']) && $config['s3_prefix'] !== $prefix) {
        throw new RuntimeException('El prefijo no coincide con la configuración');
    }
    if ($write && ($config['s3_prefix'] ?? '') !== $prefix) {
        throw new RuntimeException('Configura la raíz verificada antes de probar escritura');
    }
    $sts = new Aws\Sts\StsClient(campusAwsOptions($config, (string)($config['region'] ?? '')));
    $sts->getCallerIdentity();
    echo "STS: OK\n";
    $s3 = new Aws\S3\S3Client(campusAwsOptions($config, (string)($config['s3_region'] ?? '')));
    $s3->getBucketLocation(['Bucket' => $bucket]);
    echo "S3 ubicación: OK\n";
    $s3->listObjectsV2(['Bucket' => $bucket, 'Prefix' => $prefix, 'MaxKeys' => 1]);
    echo "S3 listado del prefijo: OK\n";
    if (!$write) {
        echo "Sin escritura: no se modificó el bucket.\n";
        exit(0);
    }
    $key = $prefix . 'campus-diagnostic-' . bin2hex(random_bytes(16)) . '.txt';
    $body = 'Campus Vida Plena - prueba de conectividad';
    $result = $s3->putObject([
        'Bucket' => $bucket, 'Key' => $key, 'Body' => $body,
        'ContentType' => 'text/plain', 'IfNoneMatch' => '*',
    ]);
    $uploaded = true;
    echo "S3 escritura: OK\n";
    echo "Objeto diagnóstico: " . $key . PHP_EOL;
    if (!empty($result['VersionId'])) echo "Versión: " . $result['VersionId'] . PHP_EOL;
    $get = $s3->getObject(['Bucket' => $bucket, 'Key' => $key]);
    if ((string)$get['Body'] !== $body) throw new RuntimeException('Contenido diferente');
    echo "S3 lectura y contenido: OK\n";
    echo "El objeto de prueba queda en S3; no se registró en Drive ni se eliminó.\n";
} catch (Aws\Exception\AwsException $e) {
    fwrite(STDERR, "AWS error: " . ($e->getAwsErrorCode() ?: 'sin código') . PHP_EOL);
    if ($uploaded) fwrite(STDERR, "El objeto de prueba sigue en S3.\n");
    exit(1);
} catch (Throwable $e) {
    fwrite(STDERR, "Error de diagnóstico: " . $e::class . PHP_EOL);
    if ($uploaded) fwrite(STDERR, "El objeto de prueba sigue en S3.\n");
    exit(1);
}
