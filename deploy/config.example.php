<?php
declare(strict_types=1);

return [
    'db_dsn' => 'mysql:host=127.0.0.1;port=3306;dbname=adbbmis1_edu;charset=utf8mb4',
    'db_user' => 'campus_app',
    'db_password' => '',
    'db_ca' => null, // Ruta al certificado CA si MySQL usa TLS.
    'school_id' => 0, // Sustituir por el ID de Schools del Campus.
    'smtp_host' => '',
    'smtp_port' => 587,
    'smtp_tls' => 'starttls', // 'smtps' para TLS implícito (usualmente 465).
    'smtp_user' => '',
    'smtp_password' => '',
    'smtp_from' => '',
];
