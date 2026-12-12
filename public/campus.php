<?php
declare(strict_types=1);

// Public chat is independent from the MySQL-backed Campus modules.
if (($_GET['vista'] ?? null) === 'chat-publico') {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
    require_once __DIR__ . '/../app/bedrock-chat.php';
    campusPublicChat();
}

require_once __DIR__ . '/../app/accounts.php';
require_once __DIR__ . '/../app/screens.php';
require_once __DIR__ . '/../app/schools.php';
require_once __DIR__ . '/../app/programs.php';
require_once __DIR__ . '/../app/study-programs.php';
require_once __DIR__ . '/../app/education-catalogs.php';
require_once __DIR__ . '/../app/course-content.php';
require_once __DIR__ . '/../app/anthology-import.php';
require_once __DIR__ . '/../app/cycles.php';
require_once __DIR__ . '/../app/classrooms.php';
require_once __DIR__ . '/../app/updates.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");

$view = is_string($_GET['vista'] ?? null) ? $_GET['vista'] : 'panel';
$method = $_SERVER['REQUEST_METHOD'];
$json = in_array($view, ['token', 'ingresar', 'registro', 'materias-alumno', 'actividad-disponible'], true);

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

function campusCatalogAjax(): bool
{
    return ($_SERVER['HTTP_X_CAMPUS_CATALOG'] ?? '') === '1';
}

function campusIsCatalogWrite(string $view): bool
{
    return in_array($view, ['guardar-escuela', 'guardar-carrera', 'guardar-ciclo', 'guardar-salon', 'guardar-programa-estudio'], true)
        || campusEducationSection($view) !== null;
}

function campusSaveCatalog(string $view): never
{
    $user = campusSessionUser();
    $education = campusEducationSection($view);
    if ($education !== null) {
        [, , $parent, , $educationFields] = CAMPUS_EDUCATION_CATALOGS[$education];
        $section = $education;
        $url = campusEducationUrl($section);
        $idKey = 'record_id';
        $parseId = campusEducationId(...);
        $fields = [...array_keys($educationFields), $parent];
        $save = static fn (?int $id, array $form) => campusSaveEducationRecord($education, $id, $form, (int) $user['id']);
        $render = static fn (...$args) => campusEducationScreen($education, ...$args);
        $notice = $section . '_notice';
    } else {
        [$section, $url, $idKey, $parseId, $fields, $save, $render, $notice] = match ($view) {
            'guardar-escuela' => ['escuelas', CAMPUS_SCHOOLS_URL, 'school_id', campusSchoolRecordId(...),
                array_keys(CAMPUS_SCHOOL_FIELDS), campusSaveSchool(...), campusSchoolsScreen(...), 'school_notice'],
            'guardar-carrera' => ['carreras', CAMPUS_PROGRAMS_URL, 'program_id', campusProgramId(...),
                array_merge(array_keys(CAMPUS_PROGRAM_FIELDS), ['description', 'education_level', 'program_status', 'school_id']),
                campusSaveProgram(...), campusProgramsScreen(...), 'program_notice'],
            'guardar-ciclo' => ['ciclos', CAMPUS_CYCLES_URL, 'cycle_id', campusCycleId(...),
                CAMPUS_CYCLE_FIELDS, campusSaveCycle(...), campusCyclesScreen(...), 'cycle_notice'],
            'guardar-salon' => ['salones', CAMPUS_CLASSROOMS_URL, 'classroom_id', campusClassroomId(...),
                CAMPUS_CLASSROOM_FIELDS, campusSaveClassroom(...), campusClassroomsScreen(...), 'classroom_notice'],
            'guardar-programa-estudio' => ['programas', CAMPUS_STUDY_PROGRAMS_URL, 'study_program_id', campusStudyProgramId(...),
                CAMPUS_STUDY_FIELDS, static fn (?int $id, array $form) => campusSaveStudyProgram($id, $form, (int) $user['id']),
                campusStudyProgramsScreen(...), 'study_program_notice'],
        };
    }
    $title = campusAdminModule($section);
    if ($user === null && campusCatalogAjax()) {
        throw new CampusError('Tu sesión terminó. Vuelve a iniciar sesión antes de guardar.', 403);
    }
    if ($user === null) {
        http_response_code(403);
        campusScreen($title, static function (): void {
            ?>
  <p role="alert">Tu sesión terminó. Inicia sesión de nuevo antes de guardar.</p>
  <a href="./#acceso">Iniciar sesión</a>
            <?php
        });
        exit;
    }
    $admin = campusRequireAdmin($user);
    $_SESSION['seen'] = time();

    $id = array_key_exists($idKey, $_POST) ? $parseId($_POST[$idKey]) : null;
    $form = [];
    foreach ($fields as $field) {
        $form[$field] = campusPost($field);
    }

    $delete = campusPost('catalog_action') === 'delete';
    try {
        if (!hash_equals($_SESSION['csrf'], campusPost('csrf'))) {
            $message = 'El formulario anterior caducó. Revisa los datos y vuelve a confirmar.';
            if (campusCatalogAjax()) {
                http_response_code(403);
                campusJson(['error' => $message, 'csrf' => $_SESSION['csrf']]);
            }
            throw new CampusError($message, 403);
        }
        if ($delete) {
            campusDeactivateCatalogRecord($section, $id, campusPost('confirmation'));
            $message = 'Registro eliminado del catálogo activo.';
        } else {
            $save($id, $form);
            $message = $id === null ? 'Registro agregado correctamente.' : 'Registro editado correctamente.';
        }
        if (campusCatalogAjax()) {
            campusJson(['message' => $message]);
        }
        $_SESSION[$notice] = $message;
        campusRedirect($url);
    } catch (CampusError $exception) {
        $message = $exception->getMessage();
        http_response_code($exception->getCode() ?: 422);
    } catch (PDOException $exception) {
        $databaseCode = (int) ($exception->errorInfo[1] ?? 0);
        error_log('Campus catálogo ' . $view . ': SQLSTATE ' . $exception->getCode() . ', MariaDB ' . $databaseCode);
        $message = match ($databaseCode) {
            1044, 1142, 1143 => 'La base de datos rechazó el guardado por falta de permisos de escritura.',
            1054, 1146 => 'La base de datos necesita la actualización de este módulo antes de guardar.',
            1205, 1213 => 'Otra operación bloqueó el guardado. Vuelve a intentarlo.',
            default => 'La base de datos no confirmó el guardado. Revisa el registro antes de volver a intentarlo.',
        };
        http_response_code(503);
    }

    if (campusCatalogAjax()) {
        campusJson(['error' => $message]);
    }

    try {
        $render($admin, $delete ? null : $id, $form, $message, true, !$delete);
    } catch (PDOException | CampusError $exception) {
        error_log('Campus catálogo ' . $view . ' al cargar el formulario: ' . $exception::class . ' ' . $exception->getCode());
        campusScreen($title, static function () use ($message, $url): void {
            ?>
  <p role="alert"><?= campusEscape($message) ?></p>
  <a href="<?= campusEscape($url) ?>">Volver al catálogo</a>
            <?php
        }, $admin, $section);
    }
    exit;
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
        if (campusIsCatalogWrite($view)) {
            campusSaveCatalog($view);
        }
        if (!hash_equals($_SESSION['csrf'], campusPost('csrf'))) {
            throw new CampusError('La sesión del formulario caducó. Actualiza la página y vuelve a intentarlo.', 403);
        }
        switch ($view) {
            case 'importar-antologia':
                campusRequireAdmin(campusSessionUser());
                $_SESSION['seen'] = time();
                $course = campusEducationId($_POST['course_id'] ?? null);
                if (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/x-ndjson') {
                    session_write_close();
                    header('Content-Type: application/x-ndjson; charset=UTF-8');
                    header('X-Accel-Buffering: no');
                    ini_set('zlib.output_compression', '0');
                    while (ob_get_level() > 0) { ob_end_clean(); }
                    $emit = static function (array $event): void {
                        echo json_encode($event, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) . "\n";
                        flush();
                    };
                    try {
                        $message = campusImportAnthology($course, $emit);
                        $emit(['phase'=>'done','message'=>$message]);
                    } catch (Throwable $error) {
                        error_log('Campus importación: ' . $error::class . ' ' . $error->getCode());
                        $emit(['phase'=>'error','message'=>$error instanceof CampusError ? $error->getMessage() : 'No se confirmó la importación. Revisa los permisos y consulta el contenido antes de reintentar.']);
                    }
                    exit;
                }
                try {
                    $_SESSION['content_notice'] = campusImportAnthology($course);
                } catch (CampusError $error) {
                    $_SESSION['content_notice'] = $error->getMessage();
                } catch (PDOException $error) {
                    error_log('Campus importación de antología: SQLSTATE ' . $error->getCode());
                    $_SESSION['content_notice'] = 'No se completó la importación. Verifica los permisos de la base de datos.';
                }
                campusRedirect(campusContentUrl($course));
            case 'agregar-contenido':
            case 'agregar-recurso-contenido':
            case 'ordenar-recurso-contenido':
                $admin = campusRequireAdmin(campusSessionUser());
                $_SESSION['seen'] = time();
                $course = campusEducationId($_POST['course_id'] ?? null);
                $content = array_key_exists('content_id', $_POST) ? campusEducationId($_POST['content_id']) : null;
                $message = campusSaveCourseContent($view, $course, $content, (int) $admin['id']);
                if (campusCatalogAjax()) {
                    campusJson(['message' => $message]);
                }
                $_SESSION['content_notice'] = $message;
                campusRedirect(campusContentUrl($course, $content) . ($content === null ? '' : '#recursos-contenido'));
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
        $admin = campusRequireAdmin(campusSessionUser());
        $_SESSION['seen'] = time();
        $section = is_string($_GET['seccion'] ?? null) ? $_GET['seccion'] : '';
        if ($view === 'modulo' && $section === 'contenido') {
            $course = isset($_GET['curso']) ? campusEducationId($_GET['curso']) : null;
            $content = $course !== null && isset($_GET['contenido']) ? campusEducationId($_GET['contenido']) : null;
            $notice = $_SESSION['content_notice'] ?? '';
            unset($_SESSION['content_notice']);
            header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'; frame-src https://www.youtube-nocookie.com https://player.vimeo.com; media-src 'self' https:");
            campusCourseContentScreen($admin, $course, $content, $notice);
            exit;
        }
        if ($view === 'modulo' && $section === 'escuelas') {
            $id = array_key_exists('id', $_GET) ? campusSchoolRecordId($_GET['id']) : null;
            $form = $id === null ? ['school_status' => 'Activo'] : campusSchoolRecord($id);
            $notice = $_SESSION['school_notice'] ?? '';
            unset($_SESSION['school_notice']);
            campusSchoolsScreen($admin, $id, $form, $notice, false, $id !== null || ($_GET['nuevo'] ?? null) === '1');
            exit;
        }
        if ($view === 'modulo' && $section === 'carreras') {
            $id = array_key_exists('id', $_GET) ? campusProgramId($_GET['id']) : null;
            $form = $id === null ? ['program_status' => 'Activo'] : campusProgramRecord($id);
            $notice = $_SESSION['program_notice'] ?? '';
            unset($_SESSION['program_notice']);
            campusProgramsScreen($admin, $id, $form, $notice, false, $id !== null || ($_GET['nuevo'] ?? null) === '1');
            exit;
        }
        if ($view === 'modulo' && $section === 'ciclos') {
            $id = array_key_exists('id', $_GET) ? campusCycleId($_GET['id']) : null;
            $form = $id === null ? ['cycle_status' => 'Activo'] : campusCycleRecord($id);
            $notice = $_SESSION['cycle_notice'] ?? '';
            unset($_SESSION['cycle_notice']);
            campusCyclesScreen($admin, $id, $form, $notice, false, $id !== null || ($_GET['nuevo'] ?? null) === '1');
            exit;
        }
        if ($view === 'modulo' && $section === 'salones') {
            $id = array_key_exists('id', $_GET) ? campusClassroomId($_GET['id']) : null;
            $form = $id === null ? ['status' => 'Activo'] : campusClassroomRecord($id);
            $notice = $_SESSION['classroom_notice'] ?? '';
            unset($_SESSION['classroom_notice']);
            campusClassroomsScreen($admin, $id, $form, $notice, false, $id !== null || ($_GET['nuevo'] ?? null) === '1');
            exit;
        }
        if ($view === 'modulo' && $section === 'programas') {
            $id = array_key_exists('id', $_GET) ? campusStudyProgramId($_GET['id']) : null;
            $form = $id === null ? ['status' => 'Activo'] : campusStudyProgramRecord($id);
            $notice = $_SESSION['study_program_notice'] ?? '';
            unset($_SESSION['study_program_notice']);
            campusStudyProgramsScreen($admin, $id, $form, $notice, false, $id !== null || ($_GET['nuevo'] ?? null) === '1');
            exit;
        }
        if ($view === 'modulo' && isset(CAMPUS_EDUCATION_CATALOGS[$section])) {
            $id = array_key_exists('id', $_GET) ? campusEducationId($_GET['id']) : null;
            $noticeKey = $section . '_notice';
            $notice = $_SESSION[$noticeKey] ?? '';
            unset($_SESSION[$noticeKey]);
            campusEducationScreen($section, $admin, $id, [], $notice, false, $id !== null || ($_GET['nuevo'] ?? null) === '1');
            exit;
        }
        match ($view) {
            'perfil' => campusAdminProfileScreen($admin),
            'notificaciones' => campusAdminNotificationsScreen($admin),
            'modulo' => campusAdminModuleScreen($admin, $section),
        };
        exit;
    }
    if ($method === 'GET' && in_array($view, ['calendario-alumno','materias-alumno','actividad-disponible'],true)) {
        require_once __DIR__.'/../app/tutor-calendar.php';
        $data = campusStudentCalendar(campusSessionUser(), $view, $_GET);
        if ($json) campusJson($data);
        campusCalendarScreen($data['courses']);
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
    if ($method === 'POST' && campusCatalogAjax()
        && (campusIsCatalogWrite($view) || in_array($view, CAMPUS_CONTENT_WRITES, true))) {
        campusJson(['error' => $message]);
    }
    if ($json && (in_array($view, ['materias-alumno','actividad-disponible'],true) || ($_SERVER['HTTP_SEC_FETCH_MODE'] ?? '') !== 'navigate')) {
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
