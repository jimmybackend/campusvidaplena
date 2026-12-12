<?php
declare(strict_types=1);

// CLI independiente del checkout. No carga el SDK ni inicia sesión web.
if (PHP_SAPI !== 'cli') exit(1);
ini_set('display_errors', '0');
ini_set('log_errors', '0');
set_error_handler(static function (): never { throw new RuntimeException('diagnostic'); });
$report = [
    'php_83_plus'=>PHP_VERSION_ID >= 80300,
    'pdo_mysql'=>extension_loaded('pdo_mysql'),
    'mbstring'=>extension_loaded('mbstring'),
    'bcmath'=>extension_loaded('bcmath'),
    'aws_sdk_readable'=>is_readable('/opt/campusvidaplena-bedrock/vendor/autoload.php'),
    'aws_configuration'=>'unavailable',
    'database'=>'unavailable',
    'iam'=>'not_tested',
    'drive'=>'not_tested',
];
if ($argc !== 1) exit(2);
ob_start();
try {
    $path = '/etc/campusvidaplena/aws-bedrock.php';
    if (is_readable($path)) {
        $aws = require $path;
        if (!is_array($aws)) throw new RuntimeException();
        $report['aws_configuration'] = [
            'enabled'=>($aws['enabled'] ?? false) === true,
            's3_enabled'=>($aws['s3_enabled'] ?? false) === true,
            'bucket_set'=>!empty($aws['s3_bucket']),
            'prefix_matches_chat'=>($aws['s3_prefix'] ?? '') === 'Data7/',
            'model_matches_example'=>($aws['model_id'] ?? '') === 'amazon.nova-lite-v1:0',
            'region_matches_example'=>($aws['region'] ?? '') === 'us-east-1',
            's3_region_set'=>!empty($aws['s3_region']),
            'uses_role'=>($aws['auth_mode'] ?? '') === 'instance_role'
        ];
        unset($aws);
    }
} catch (Throwable) {
    $report['aws_configuration']='unreadable';
}
try {
    $base = '/var/www/campusvidaplena/app/bootstrap.php';
    if (is_readable($base)) {
        require_once $base;
        $pdo = campusDb(3);
        $pdo->exec('START TRANSACTION READ ONLY');
        try {
            $version = $pdo->query('SELECT VERSION()')->fetchColumn();
            $report['database'] = [
                'mariadb_10_11'=>preg_match('/^10\.11\..*MariaDB/i',$version)===1,
                'vidaplena'=>(bool)$pdo->query("SELECT DATABASE()='vidaplena'")->fetchColumn(),
                'columns'=>[],
            ];
            $tables = [
                'CourseSubjects'=>'id,program_id,name',
                'CourseContents'=>'id,course_id,`indexes`,description',
                'ContentResources'=>'id,content_id,`indexes`',
                'Users'=>'id,role,userstatus',
                'UserSchools'=>'UserId,SchoolId',
                'AssignStudentsToClassroom'=>'student_id,program_id,cycle_id,classroom_id,estado',
                'AssignSubjectToTeachers'=>'course_id,program_id,cycle_id,classroom_id,user_teacher_id',
                'TutorSources'=>'digest,course_id,revision,sha256',
                'TutorPages'=>'digest,page_no,method',
                'TutorReviews'=>'course_id,sequence_no,digest',
                'TutorUsage'=>'attempt,digest,rate_id,state',
                'TutorRates'=>'rate_id,model,region'
            ];
            foreach ($tables as $table=>$columns) {
                try {
                    // Solo identificadores literales de la lista anterior. Cero filas.
                    $pdo->query("SELECT $columns FROM `$table` WHERE 1=0")->closeCursor();
                    $status='readable';
                } catch (PDOException $e) {
                    $status=match ($e->errorInfo[1] ?? null) {
                        1146=>'table_missing', 1054=>'column_missing',
                        1142,1143=>'denied', default=>'unknown',
                    };
                }
                $report['database']['columns'][$table]=$status;
            }
        } finally {
            $pdo->exec('ROLLBACK');
        }
    }
} catch (Throwable) {
    $report['database']='check_failed';
}
ob_end_clean();
echo json_encode($report, JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),PHP_EOL;
exit(is_array($report['database']) && is_array($report['aws_configuration']) ? 0 : 2);
