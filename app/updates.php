<?php
declare(strict_types=1);

function campusRequireUpdateAdmin(?array $user): array
{
    if ($user === null || $user['role'] !== 'Administración') {
        throw new CampusError('Las actualizaciones están disponibles para Administración.', 403);
    }
    return $user;
}

function campusCheckUpdatePassword(array $user): void
{
    campusRateLimit('actualizar-cuenta', (string) $user['id'], 5, 900);
    campusRateLimit('actualizar-ip', campusClient(), 10, 900);
    $password = campusPost('password');
    if ($password === '' || strlen($password) > 1024 || !password_verify($password, $user['password'])) {
        throw new CampusError('La contraseña del Campus es incorrecta.', 422);
    }
}

function campusRunUpdate(bool $apply): array
{
    if (!is_executable('/usr/local/libexec/campus-update') || !function_exists('proc_open')) {
        return ['state' => 'disabled'];
    }

    $process = proc_open(
        ['/usr/bin/sudo', '-n', '-u', 'ec2-user', '--', '/usr/local/libexec/campus-update', $apply ? 'apply' : 'check'],
        [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']],
        $pipes
    );
    if (!is_resource($process)) {
        return ['state' => 'disabled'];
    }

    $output = trim(stream_get_contents($pipes[1]));
    fclose($pipes[1]);
    $exitCode = proc_close($process);

    if ($exitCode === 0 && preg_match('/^(current|available|updated|restored|health|diverged|dirty|maintenance) ([a-f0-9]{40}) ([a-f0-9]{40})$/D', $output, $parts)) {
        return ['state' => $parts[1], 'installed' => $parts[2], 'available' => $parts[3]];
    }

    $failures = ['busy', 'checkout', 'branch', 'remote', 'fetch', 'lint', 'merge'];
    return ['state' => in_array($output, $failures, true) ? $output : 'disabled'];
}
