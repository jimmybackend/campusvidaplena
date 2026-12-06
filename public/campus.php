<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/accounts.php';
require_once __DIR__ . '/../app/screens.php';
require_once __DIR__ . '/../app/updates.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");

$view = is_string($_GET['vista'] ?? null) ? $_GET['vista'] : 'panel';
$method = $_SERVER['REQUEST_METHOD'];
$json = in_array($view, ['token', 'ingresar', 'registro'], true);

function campusJson(array $data): never
{
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

function campusRedirect(string $target): never
{
    header('Location: ' . $target, true, 303);
    exit;
}

function campusSessionUser(): ?array
{
    return isset($_SESSION['user_id']) ? campusFindUser('id', (int) $_SESSION['user_id']) : null;
}

try {
    if ($method === 'GET' && $view === 'estado') {
        campusStatusScreen();
        exit;
    }
    campusSession();
    if ($method === 'GET' && $view === 'token') {
        campusJson(['csrf' => $_SESSION['csrf'], 'signedIn' => isset($_SESSION['user_id'])]);
    }
    if ($method === 'POST') {
        if (!hash_equals($_SESSION['csrf'], campusPost('csrf'))) {
            throw new CampusError('La sesión del formulario caducó. Actualiza la página y vuelve a intentarlo.', 403);
        }
        switch ($view) {
            case 'ingresar':
                campusLogin();
                campusJson(['next' => 'panel']);
            case 'registro':
                if (isset($_SESSION['user_id'])) {
                    campusJson(['next' => 'panel']);
                }
                campusRegister();
                campusJson(['next' => 'panel']);
            case 'comprobar-actualizacion':
            case 'aplicar-actualizacion':
                $admin = campusRequireUpdateAdmin(campusSessionUser());
                $apply = $view === 'aplicar-actualizacion';
                if ($apply && ($_SESSION['update_result']['state'] ?? null) !== 'available') {
                    $_SESSION['update_notice'] = 'Busca actualizaciones antes de aplicar una versión.';
                    campusRedirect('campus.php?vista=actualizaciones');
                }
                try {
                    if ($apply) {
                        campusCheckUpdatePassword($admin);
                    } else {
                        campusRateLimit('consultar-actualizacion', (string) $admin['id'], 12, 900);
                    }
                    $_SESSION['update_result'] = campusRunUpdate($apply);
                    $_SESSION['update_feedback'] = true;
                } catch (CampusError $error) {
                    $_SESSION['update_notice'] = $error->getMessage();
                }
                campusRedirect('campus.php?vista=actualizaciones');
            case 'aprobar-verificacion':
                $admin = campusRequireReviewAdmin(campusSessionUser());
                campusApproveReview((int) $admin['id']);
                $_SESSION['review_notice'] = 'Cuenta verificada.';
                campusRedirect('campus.php?vista=verificaciones');
            case 'confirmar':
                campusVerify();
                campusRedirect('campus.php?vista=panel');
            case 'reenviar':
                $_SESSION['pending'] = campusSendCode(campusPending());
                $_SESSION['notice'] = 'Enviamos un nuevo código a tu correo.';
                campusRedirect('campus.php?vista=confirmar');
            case 'salir':
                $_SESSION = [];
                setcookie(session_name(), '', [
                    'expires' => 1, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax',
                ]);
                session_destroy();
                campusRedirect('./');
        }
    }
    if ($method === 'GET' && $view === 'confirmar') {
        campusPending();
        $notice = $_SESSION['notice'] ?? '';
        unset($_SESSION['notice']);
        campusConfirmScreen($notice);
        exit;
    }
    if ($method === 'GET' && $view === 'actualizaciones') {
        $admin = campusRequireUpdateAdmin(campusSessionUser());
        $_SESSION['seen'] = time();
        $notice = $_SESSION['update_notice'] ?? '';
        $feedback = $_SESSION['update_feedback'] ?? false;
        unset($_SESSION['update_notice'], $_SESSION['update_feedback']);
        campusUpdatesScreen($_SESSION['update_result'] ?? null, $notice, $admin, $feedback);
        exit;
    }
    if ($method === 'GET' && $view === 'verificaciones') {
        $admin = campusRequireReviewAdmin(campusSessionUser());
        $_SESSION['seen'] = time();
        $notice = $_SESSION['review_notice'] ?? '';
        unset($_SESSION['review_notice']);
        campusReviewsScreen(campusReviewQueue(), $notice, $admin);
        exit;
    }
    if ($method === 'GET' && in_array($view, ['modulo', 'perfil', 'notificaciones'], true)) {
        $admin = campusSessionUser();
        if ($admin === null || $admin['role'] !== 'Administración') {
            throw new CampusError('Esta sección está disponible para Administración.', 403);
        }
        $_SESSION['seen'] = time();
        match ($view) {
            'perfil' => campusAdminProfileScreen($admin),
            'notificaciones' => campusAdminNotificationsScreen($admin),
            'modulo' => campusAdminModuleScreen($admin, is_string($_GET['seccion'] ?? null) ? $_GET['seccion'] : ''),
        };
        exit;
    }
    if ($method === 'GET' && $view === 'panel') {
        $user = campusSessionUser();
        if ($user === null) {
            unset($_SESSION['user_id'], $_SESSION['seen']);
            campusRedirect('./#acceso');
        }
        $_SESSION['seen'] = time();
        campusPanelScreen($user);
        exit;
    }
    throw new CampusError('La página solicitada no está disponible.', 404);
} catch (Throwable $exception) {
    $expected = $exception instanceof CampusError;
    $status = $expected ? ($exception->getCode() ?: 422) : 503;
    $message = $expected ? $exception->getMessage() : 'El acceso al Campus no está disponible en este momento.';
    if (!$expected) {
        error_log('Campus: ' . $exception::class . ' (código ' . $exception->getCode() . ')');
    }
    http_response_code($status);
    if ($json && ($_SERVER['HTTP_SEC_FETCH_MODE'] ?? '') !== 'navigate') {
        campusJson(['error' => $message]);
    }
    if (in_array($view, ['confirmar', 'reenviar'], true)) {
        campusConfirmScreen($message, true);
        exit;
    }
    campusScreen('Acceso al Campus', static function () use ($message): void {
        ?><p role="alert"><?= campusEscape($message) ?></p><a href="./">Volver a la portada</a><?php
    });
}
