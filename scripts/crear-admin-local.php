<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once __DIR__ . '/../app/accounts.php';

function readAdminField(string $label): string
{
    fwrite(STDERR, $label . ': ');
    $input = fgets(STDIN);
    if ($input === false) {
        throw new CampusError('Entrada incompleta.');
    }
    return rtrim($input, "\r\n");
}

try {
    if (!preg_match('~^mysql:(?:unix_socket=/[^;]+|host=(?:localhost|127\.0\.0\.1)(?:;port=[0-9]+)?);dbname=vidaplena;charset=utf8mb4$~D', campusConfig()['db_dsn'])) {
        throw new CampusError('Este comando requiere la conexión local a vidaplena.');
    }
    $school = campusSchool();
    if ($school < 1) {
        throw new CampusError('Configura primero el school_id.');
    }
    $email = campusEmail(readAdminField('Correo'));
    $first = trim(readAdminField('Nombre'));
    $last = trim(readAdminField('Apellidos'));
    $curp = strtoupper(trim(readAdminField('CURP')));
    $gender = trim(readAdminField('Género (Masculino, Femenino u Otro)'));
    if (!preg_match('/^[^\p{Cc}\p{Cs}\x{10000}-\x{10FFFF}]{1,120}$/u', $first)
        || !preg_match('/^[^\p{Cc}\p{Cs}\x{10000}-\x{10FFFF}]{1,120}$/u', $last)
        || !preg_match('/^[A-Z0-9]{18}$/D', $curp)
        || !in_array($gender, ['Masculino', 'Femenino', 'Otro'], true)) {
        throw new CampusError('Revisa el nombre, los apellidos, la CURP y el género.');
    }

    if (stream_isatty(STDIN)) {
        exec('stty -echo < /dev/tty', $unused, $result);
        if ($result !== 0) {
            throw new CampusError('No se pudo ocultar la contraseña en la terminal.');
        }
        try {
            $password = readAdminField('Nueva contraseña (no se muestra)');
            fwrite(STDERR, PHP_EOL);
            $confirmation = readAdminField('Confirma la contraseña');
        } finally {
            exec('stty echo < /dev/tty');
            fwrite(STDERR, PHP_EOL);
        }
    } else {
        $password = readAdminField('Nueva contraseña');
        $confirmation = readAdminField('Confirma la contraseña');
    }
    if ($password !== $confirmation || !mb_check_encoding($password, 'UTF-8')
        || mb_strlen($password, 'UTF-8') < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new CampusError('Las contraseñas deben coincidir y tener al menos 12 caracteres y como máximo 72 bytes.');
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    unset($password, $confirmation);

    $db = campusDb(5);
    if ((int) campusQuery("SELECT GET_LOCK('campus-primer-admin', 5)")->fetchColumn() !== 1) {
        throw new CampusError('Ya hay otro proceso preparando la cuenta administrativa.');
    }
    try {
        $db->beginTransaction();
        if (!campusQuery("SELECT 1 FROM Schools WHERE id = ? AND school_status = 'Activo' LOCK IN SHARE MODE", [$school])->fetchColumn()) {
            throw new CampusError('La escuela no existe o está inactiva.');
        }
        if (campusQuery("SELECT 1 FROM Users WHERE role = 'Administración' LIMIT 1")->fetchColumn() || campusEmailInUse($email)) {
            throw new CampusError('Ya existe una cuenta administrativa o el correo ya está registrado.');
        }
        campusQuery(
            "INSERT INTO Users (firstname, lastname, curp, gender, email, password, role, chat, userstatus)
             VALUES (?, ?, ?, ?, ?, ?, 'Administración', 0, 'Activo')",
            [$first, $last, $curp, $gender, $email, $hash]
        );
        campusQuery('INSERT INTO UserSchools (UserId, SchoolId) VALUES (?, ?)', [(int) $db->lastInsertId(), $school]);
        $db->commit();
    } finally {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        campusQuery("SELECT RELEASE_LOCK('campus-primer-admin')");
    }
    fwrite(STDOUT, "Administrador creado. Ya puedes iniciar sesión en el Campus.\n");
} catch (Throwable $error) {
    fwrite(STDERR, ($error instanceof CampusError ? $error->getMessage() : 'Revisa la conexión local y los permisos de la base.') . PHP_EOL);
    exit(1);
}
