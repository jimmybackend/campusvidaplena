<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/bootstrap.php';

const CAMPUS_ROLES = [
    'Alumno' => 'Panel de alumnos',
    'Docente' => 'Panel de docentes',
    'Administración' => 'Panel administrativo',
];

function campusFindUser(string $column, int|string $value): ?array
{
    $filter = $column === 'id' ? 'u.id = ?' : 'u.email = ?';
    $users = campusQuery(
        "SELECT u.id, u.firstname, u.lastname, u.email, u.password, u.role
         FROM Users u
         WHERE u.userstatus = 'Activo' AND $filter
           AND (
               u.role = 'Administración'
               OR (
                   u.role IN ('Alumno', 'Docente')
                   AND EXISTS (
                       SELECT 1 FROM UserSchools us JOIN Schools s ON s.id = us.SchoolId
                       WHERE us.UserId = u.id AND us.SchoolId = ? AND s.id > 0 AND s.school_status = 'Activo'
                   )
               )
           )
         LIMIT 2",
        [$value, campusSchool()]
    )->fetchAll(PDO::FETCH_ASSOC);
    return count($users) === 1 ? $users[0] : null;
}

function campusSignIn(int $id): void
{
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    $_SESSION['user_id'] = $id;
    $_SESSION['seen'] = time();
}

function campusLogin(): void
{
    campusRateLimit('login-ip', campusClient(), 25, 900);
    $email = campusEmail(campusPost('email'));
    campusRateLimit('login-email', $email, 12, 900);
    $password = campusPost('password');
    if ($password === '' || strlen($password) > 1024) {
        throw new CampusError('Correo o contraseña incorrectos.');
    }
    $user = campusFindUser('email', $email);
    $hash = $user['password'] ?? '$2y$12$EYdz.B5HZoH3z72W693V4.kVjD3dybQX/Uj/138a6Z5oXL/A8I7se';
    if (!password_verify($password, $hash) || $user === null) {
        throw new CampusError('Correo o contraseña incorrectos.');
    }
    campusSignIn((int) $user['id']);
}

function campusEmailInUse(string $email): bool
{
    return (bool) campusQuery('SELECT 1 FROM Users WHERE email = ? LIMIT 1', [$email])->fetchColumn();
}

function campusInvitation(string $hash, string $email, string $role, bool $lock = false): bool
{
    $suffix = $lock ? ' FOR UPDATE' : '';
    return (bool) campusQuery(
        'SELECT 1 FROM CampusAuthInvitations
         WHERE token_hash = ? AND school_id = ? AND email = ? AND role = ?
           AND used_at IS NULL AND expires_at > ?' . $suffix,
        [$hash, campusSchool(), $email, $role, time()]
    )->fetchColumn();
}

function campusRegister(): void
{
    if (campusSchool() === 0) {
        throw new CampusError('El registro estará disponible cuando el Campus configure su escuela.', 503);
    }
    campusRateLimit('register-ip', campusClient(), 20, 3600);
    $email = campusEmail(campusPost('email'));
    $first = trim(campusPost('firstname'));
    $last = trim(campusPost('lastname'));
    $curp = strtoupper(trim(campusPost('curp')));
    $gender = campusPost('gender');
    $role = campusPost('role');
    $password = campusPost('password');

    if (!mb_check_encoding($first . $last, 'UTF-8') || !preg_match('/^[^\p{Cc}\p{Cs}\x{10000}-\x{10FFFF}]{1,120}$/u', $first)
        || !preg_match('/^[^\p{Cc}\p{Cs}\x{10000}-\x{10FFFF}]{1,120}$/u', $last)) {
        throw new CampusError('Escribe tu nombre y apellidos con hasta 120 caracteres en cada campo.');
    }
    if (!preg_match('/^[A-Z0-9]{18}$/D', $curp) || !in_array($gender, ['Masculino', 'Femenino', 'Otro'], true)) {
        throw new CampusError('Completa tu CURP de 18 caracteres y selecciona tu género.');
    }
    if (!mb_check_encoding($password, 'UTF-8') || mb_strlen($password, 'UTF-8') < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new CampusError('Usa al menos 12 caracteres. La contraseña admite hasta 72 bytes.');
    }
    if (!array_key_exists($role, CAMPUS_ROLES)) {
        throw new CampusError('Selecciona un tipo de cuenta válido.');
    }
    if (campusEmailInUse($email)) {
        throw new CampusError('Si ya tienes una cuenta con este correo, usa Iniciar sesión o consulta con el Campus.');
    }

    $invitation = null;
    if ($role !== 'Alumno') {
        $token = strtolower(trim(campusPost('invitation')));
        if (!preg_match('/^[a-f0-9]{48}$/D', $token)) {
            throw new CampusError('Para esta cuenta necesitas una invitación vigente del Campus.');
        }
        $invitation = hash('sha256', $token);
        if (!campusInvitation($invitation, $email, $role)) {
            throw new CampusError('Para esta cuenta necesitas una invitación vigente del Campus.');
        }
    }
    if (!campusQuery("SELECT 1 FROM Schools WHERE id = ? AND school_status = 'Activo'", [campusSchool()])->fetchColumn()) {
        throw new RuntimeException('La escuela configurada no está activa.');
    }
    $pending = [
        'firstname' => $first, 'lastname' => $last, 'curp' => $curp, 'gender' => $gender,
        'email' => $email, 'role' => $role, 'invitation' => $invitation,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'until' => time() + 3600,
    ];
    $_SESSION['pending'] = campusSendCode($pending);
}

function campusSendCode(array $pending): array
{
    if (time() < ($pending['sent_at'] ?? 0) + 60) {
        throw new CampusError('Espera un minuto para solicitar otro código.');
    }
    campusRateLimit('code-ip', campusClient(), 20, 3600);
    campusRateLimit('code-email', $pending['email'], 5, 3600);
    $code = sprintf('%06d', random_int(0, 999999));
    $config = campusConfig();
    require_once __DIR__ . '/../vendor/autoload.php';

    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $config['smtp_host'];
        $mail->Port = (int) $config['smtp_port'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['smtp_user'];
        $mail->Password = $config['smtp_password'];
        $mail->SMTPSecure = match ($config['smtp_tls']) {
            'starttls' => PHPMailer::ENCRYPTION_STARTTLS,
            'smtps' => PHPMailer::ENCRYPTION_SMTPS,
            default => throw new RuntimeException('Modo TLS de SMTP inválido.'),
        };
        $mail->Timeout = 10;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom($config['smtp_from'], 'Campus Móvil Vida Plena');
        $mail->addAddress($pending['email']);
        $mail->Subject = 'Confirma tu correo en Campus Vida Plena';
        $mail->Body = "Tu código de verificación es $code.\n\n"
            . "Caduca en 15 minutos. Escríbelo en la ventana donde comenzaste tu registro.";
        $mail->send();
    } catch (\PHPMailer\PHPMailer\Exception $exception) {
        error_log('Campus: falló el envío SMTP del código de verificación.');
        throw new CampusError('Por el momento no pudimos enviar el código. Inténtalo nuevamente.', 503);
    }
    $pending['code_key'] = bin2hex(random_bytes(32));
    $pending['code_hash'] = hash_hmac('sha256', $code, $pending['code_key']);
    $pending['sent_at'] = time();
    $pending['expires'] = min($pending['until'], time() + 900);
    $pending['attempts'] = 5;
    return $pending;
}

function campusPending(): array
{
    $pending = $_SESSION['pending'] ?? [];
    if (($pending['until'] ?? 0) <= time()) {
        unset($_SESSION['pending']);
        throw new CampusError('Tu registro caducó. Comienza de nuevo desde la portada.');
    }
    return $pending;
}

function campusVerify(): void
{
    campusRateLimit('verify-ip', campusClient(), 40, 900);
    $pending = campusPending();
    if ($pending['expires'] <= time() || $pending['attempts'] < 1) {
        throw new CampusError('Solicita un nuevo código para continuar.');
    }
    $_SESSION['pending']['attempts']--;
    $code = campusPost('code');
    if (!preg_match('/^[0-9]{6}$/D', $code)
        || !hash_equals($pending['code_hash'], hash_hmac('sha256', $code, $pending['code_key']))) {
        throw new CampusError('El código es incorrecto.');
    }

    $db = campusDb();
    $lock = hash('sha256', 'campus-register:' . $pending['email']);
    if ((int) campusQuery('SELECT GET_LOCK(?, 5)', [$lock])->fetchColumn() !== 1) {
        throw new CampusError('Inténtalo nuevamente en unos segundos.');
    }
    try {
        $db->beginTransaction();
        if (campusEmailInUse($pending['email'])) {
            unset($_SESSION['pending']);
            throw new CampusError('Ya existe una cuenta para ese correo. Regresa a la portada para ingresar.');
        }
        if ($pending['role'] !== 'Alumno' && !campusInvitation($pending['invitation'], $pending['email'], $pending['role'], true)) {
            unset($_SESSION['pending']);
            throw new CampusError('Tu invitación venció o ya fue utilizada. Solicita otra al Campus.');
        }
        if (campusSchool() === 0
            || !campusQuery("SELECT 1 FROM Schools WHERE id = ? AND school_status = 'Activo' LOCK IN SHARE MODE", [campusSchool()])->fetchColumn()) {
            throw new RuntimeException('La escuela configurada no está activa.');
        }
        campusQuery(
            "INSERT INTO Users (firstname, lastname, curp, gender, email, password, role, chat, userstatus)
             VALUES (?, ?, ?, ?, ?, ?, ?, 0, 'Activo')",
            [$pending['firstname'], $pending['lastname'], $pending['curp'], $pending['gender'],
             $pending['email'], $pending['password'], $pending['role']]
        );
        $id = (int) $db->lastInsertId();
        campusQuery('INSERT INTO UserSchools (UserId, SchoolId) VALUES (?, ?)', [$id, campusSchool()]);
        if ($pending['invitation'] !== null) {
            campusQuery('UPDATE CampusAuthInvitations SET used_at = ? WHERE token_hash = ?', [time(), $pending['invitation']]);
        }
        $db->commit();
    } finally {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        campusQuery('SELECT RELEASE_LOCK(?)', [$lock]);
    }
    campusSignIn($id);
}
