<?php
declare(strict_types=1);

function campusAwsConfig(): array
{
    $path = '/etc/campusvidaplena/aws-bedrock.php';
    if (!is_readable($path)) return [];
    $config = require $path;
    if (!is_array($config)) throw new RuntimeException('Configuración AWS inválida');
    return $config;
}

function campusAwsOptions(array $config, string $region): array
{
    $autoload = '/opt/campusvidaplena-bedrock/vendor/autoload.php';
    if (!is_readable($autoload)) throw new RuntimeException('SDK AWS no instalado');
    require_once $autoload;
    if ($region === '') throw new RuntimeException('Región AWS no configurada');
    $options = [
        'region' => $region, 'version' => 'latest', 'retries' => 0,
        'http' => ['connect_timeout' => 4, 'timeout' => 20],
    ];
    if (($config['auth_mode'] ?? '') === 'credentials') {
        if (empty($config['access_key_id']) || empty($config['secret_access_key'])) {
            throw new RuntimeException('Credenciales AWS incompletas');
        }
        $options['credentials'] = ['key' => $config['access_key_id'], 'secret' => $config['secret_access_key']];
        if (!empty($config['session_token'])) $options['credentials']['token'] = $config['session_token'];
    } elseif (($config['auth_mode'] ?? '') === 'instance_role') {
        $options['credentials'] = Aws\Credentials\CredentialProvider::memoize(
            Aws\Credentials\CredentialProvider::instanceProfile(['timeout' => 2, 'retries' => 0])
        );
    } else {
        throw new RuntimeException('Modo AWS inválido');
    }
    return $options;
}

function campusAwsS3(array $config): Aws\S3\S3Client
{
    if (($config['s3_enabled'] ?? false) !== true) throw new RuntimeException('S3 desactivado');
    if (!preg_match('~^Data(?:[2-9]|[1-9][0-9]+)/$~D', (string)($config['s3_prefix'] ?? ''))) {
        throw new RuntimeException('Raíz Drive no verificada');
    }
    if (empty($config['s3_bucket'])) throw new RuntimeException('Bucket no configurado');
    $options = campusAwsOptions($config, (string)($config['s3_region'] ?? ''));
    return new Aws\S3\S3Client($options);
}
