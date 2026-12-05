<?php
declare(strict_types=1);

final class CampusError extends RuntimeException {}

function campusConfig(): array
{
    static $config;
    if ($config === null) {
        $path = getenv('CAMPUS_CONFIG');
        if ($path === false || $path === '') {
            $path = '/etc/campusvidaplena/dbcvp.php';
            if (!is_file($path)) {
                $path = '/etc/campusvidaplena/config.php';
            }
        }
        if (!is_readable($path)) {
            throw new RuntimeException('Falta el archivo local de conexión del Campus.');
        }
        $settings = require $path;
        if (!is_array($settings)) {
            throw new RuntimeException('Revisa el archivo local de conexión del Campus.');
        }
        $config = $settings;
    }
    return $config;
}

function campusDb(?int $connectionTimeout = null): PDO
{
    static $db;
    if ($db === null) {
        $config = campusConfig();
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if ($connectionTimeout !== null) {
            $options[PDO::ATTR_TIMEOUT] = $connectionTimeout;
        }
        if (!empty($config['db_ca'])) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $config['db_ca'];
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
        $db = new PDO($config['db_dsn'], $config['db_user'], $config['db_password'], $options);
    }
    return $db;
}

function campusQuery(string $sql, array $parameters = []): PDOStatement
{
    $statement = campusDb()->prepare($sql);
    $statement->execute($parameters);
    return $statement;
}

function campusSchool(): int
{
    return max(0, (int) (campusConfig()['school_id'] ?? 0));
}

function campusSession(): void
{
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', '7200');
    session_name('__Host-campus');
    session_cache_limiter('');
    session_set_cookie_params([
        'path' => '/',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    if (isset($_SESSION['user_id']) && ($_SESSION['seen'] ?? 0) < time() - 7200) {
        unset($_SESSION['user_id'], $_SESSION['seen']);
    }
}

function campusPost(string $key): string
{
    return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
}

function campusEmail(string $input): string
{
    $email = strtolower(trim($input));
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new CampusError('Escribe un correo electrónico válido.');
    }
    return $email;
}

function campusEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function campusRateLimit(string $purpose, string $subject, int $limit, int $seconds): void
{
    $window = intdiv(time(), $seconds);
    $bucket = hash('sha256', campusSchool() . ':' . $purpose . ':' . $window . ':' . $subject);
    campusQuery(
        'INSERT INTO CampusAuthRateLimits (bucket, attempts, expires_at) VALUES (?, 1, ?)
         ON DUPLICATE KEY UPDATE attempts = attempts + 1',
        [$bucket, ($window + 1) * $seconds]
    );
    if (random_int(1, 100) === 1) {
        campusQuery('DELETE FROM CampusAuthRateLimits WHERE expires_at < ? LIMIT 1000', [time()]);
    }
    if ((int) campusQuery('SELECT attempts FROM CampusAuthRateLimits WHERE bucket = ?', [$bucket])->fetchColumn() > $limit) {
        throw new CampusError('Hay demasiados intentos. Espera un poco y vuelve a intentarlo.', 429);
    }
}

function campusClient(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $packed = inet_pton($ip);
    return $packed !== false && strlen($packed) === 16 ? bin2hex(substr($packed, 0, 8)) : $ip;
}
