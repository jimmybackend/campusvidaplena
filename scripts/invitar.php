<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/accounts.php';

if (PHP_SAPI !== 'cli') {
    exit;
}
if ($argc !== 3 || !in_array($argv[2], ['Docente', 'Administración'], true)) {
    fwrite(STDERR, "Uso: php scripts/invitar.php correo@dominio 'Docente|Administración'\n");
    exit(1);
}
try {
    $email = campusEmail($argv[1]);
    if (campusEmailInUse($email)) {
        throw new CampusError('La cuenta ya existe. Revisa su rol y su vínculo con la escuela en el sistema EDU.');
    }
    if (!campusQuery("SELECT 1 FROM Schools WHERE id = ? AND school_status = 'Activo'", [campusSchool()])->fetchColumn()) {
        throw new CampusError('El ID configurado no corresponde a una escuela activa.');
    }
    $token = bin2hex(random_bytes(24));
    campusQuery(
        'INSERT INTO CampusAuthInvitations (token_hash, school_id, email, role, expires_at) VALUES (?, ?, ?, ?, ?)',
        [hash('sha256', $token), campusSchool(), $email, $argv[2], time() + 172800]
    );
    fwrite(STDOUT, "Invitación para $email ($argv[2]), válida por 48 horas.\n$token\n");
} catch (Throwable $exception) {
    fwrite(STDERR, ($exception instanceof CampusError ? $exception->getMessage() : 'Revisa la configuración y los permisos de la base EDU.') . "\n");
    exit(1);
}
