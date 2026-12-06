-- Estructura EDU original adaptada a MariaDB. Elige la base vidaplena al importar.
-- Solo crea tablas que falten. Conserva los datos y las tablas ya existentes.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `Academies` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `program_id` int NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `status` enum('Activo','Inactivo') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `creation_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `AssignClassroomSchedules` (
  `id` int NOT NULL AUTO_INCREMENT,
  `hours_Amount` int NOT NULL,
  `class_Day` varchar(10) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `user_id` int DEFAULT NULL,
  `classroom_id` int DEFAULT NULL,
  `assignsubjecttoteachers_id` int DEFAULT NULL,
  `schedule_status` enum('En Uso','Libre','Ocupada') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `creation_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `AssignSubjectToTeachers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `assigned_hours` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `user_teacher_id` int DEFAULT NULL,
  `cycle_id` int DEFAULT NULL,
  `program_id` int NOT NULL,
  `course_id` int DEFAULT NULL,
  `classroom_id` int NOT NULL,
  `creation_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `Classrooms` (
  `id` int NOT NULL AUTO_INCREMENT,
  `shift` enum('Matutino','Vespertino','Nocturno','Mixto','Libre') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `grade` enum('Primero','Segundo','Tercero','Cuarto','Quinto','Sexto') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `group_abc` enum('A','B','C','D','E','F','G','H','I','J') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `monthly_Tuition_Cost` decimal(10,2) DEFAULT NULL,
  `location` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `status` enum('Activo','Inactivo') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `user_id` int DEFAULT NULL,
  `cycle_Id` int DEFAULT NULL,
  `creation_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `ClassSchedulesTeacher` (
  `id` int NOT NULL AUTO_INCREMENT,
  `day_name` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `schedule_status` enum('Libre','Ocupada','En Uso') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `schedule_status_change` enum('Libre','Ocupada','En Uso') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `user_teacher_id` int DEFAULT NULL,
  `cycle_id` int DEFAULT NULL,
  `course_id` int DEFAULT NULL,
  `school_id` int NOT NULL,
  `creation_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `CourseContents` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `indexes` float NOT NULL,
  `course_id` int NOT NULL,
  `topic_type` enum('Introduccion','Tema','Subtema','Contenido','Ejercicios','Evaluaciones','Casos de Estudio','Recursos Adicionales','Practicas Recomendadas','Referencias','Bibliografias') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `approaches` enum('Diseño de Actividades Significativas','Preguntas Reflexivas','Discusiones en Grupo','Evaluación Formativa','Feedback Constructivo','Variedad de Recursos') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `learning_objective` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `competencies` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `skills` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `teaching_methodology` enum('Aprendizaje Activo','Aprendizaje Basado en Competencias','Aprendizaje Basado en Proyectos','Aprendizaje Basado en Problemas','Aprendizaje Cooperativo','Aprendizaje en Línea','Aprendizaje Experiencial','Aprendizaje Híbrido','Aprendizaje Invertido','Clases Magistrales','Evaluación Formativa','Flipped Classroom','Gamificación','Metodología Científica','Metodología del Caso','Metodología Inductiva','Metodología Deductiva','Peer Teaching','Socrática','Simulaciones Educativas','Tutoría Personalizada','Tutoría entre Pares','Tutoría en Grupo','Tutoría en Línea','Tutoría Tradicional','Uso de Laboratorios Virtuales','Uso de Recursos Audiovisuales','Uso de Recursos Multimedia','Uso de TIC en el Aula') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `activities` enum('Análisis de Casos','Aplicación Práctica','Aprendizaje Colaborativo','Aprendizaje Individual','Debate','Demostración','Ejercicios de Práctica','Ejercicios Escritos','Evaluación Continua','Evaluación de Desempeño','Evaluación Formativa','Investigación Independiente','Juegos Educativos','Lectura y Resumen','Mentoría','Presentaciones','Proyectos Grupales','Proyectos Individuales','Pruebas y Exámenes','Revisión de Literatura','Sesiones de Discusión','Simulaciones','Tareas Escritas','Trabajo de Campo','Trabajo en Laboratorio','Tutoría Personalizada','Tutoría en Grupo','Tutoría en Línea','Uso de Herramientas Digitales','Uso de Recursos Multimedia','Visitas Educativas') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `additional_resources` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `evaluation_and_feedback` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `tools_and_technology` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `hours` int NOT NULL,
  `status` enum('Activo','Inactivo') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `stage` enum('Mensual','Bimestre 1','Bimestre 2','Trimestre 1','Trimestre 2','Trimestre 3','Cuatrimestre 1','Cuatrimestre 2','Cuatrimestre 3','Cuatrimestre 4','Semestre 1','Semestre 2','Módulo 1','Módulo 2','Módulo 3','Módulo 4','Módulo 5','Módulo 6','Subcompetencia 1','Subcompetencia 2','Subcompetencia 3','Subcompetencia 4','Producto Final','Evidencia') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `creation_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `CourseSubjects` (
  `id` int NOT NULL AUTO_INCREMENT,
  `program_id` int NOT NULL,
  `academy_id` int NOT NULL,
  `user_id` int NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `general_objective` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `specific_objective` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `credits` int NOT NULL,
  `course_type` enum('Gratuito','Pagado') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `cost` decimal(10,2) DEFAULT NULL,
  `paypal` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `hours` int NOT NULL,
  `status` enum('Activo','Inactivo') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `creation_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cost_of_material_per_hour` decimal(10,2) DEFAULT NULL,
  `hours_per_week` int NOT NULL,
  `grade` enum('Primero','Segundo','Tercero','Cuarto','Quinto','Sexto') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `program_id` (`program_id`,`academy_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `EducationalMaterialPayments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `material_id` int NOT NULL,
  `payment_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `amount` decimal(10,2) NOT NULL,
  `payment_status` enum('Pendiente','Aprobado','Rechazado') DEFAULT 'Pendiente',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `material_id` (`material_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `EducationalMaterials` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `course_id` int DEFAULT NULL,
  `file_name` varchar(255) NOT NULL,
  `encrypted_file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `externallink` varchar(255) DEFAULT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `file_size` int DEFAULT NULL,
  `mime_type` varchar(50) DEFAULT NULL,
  `author` varchar(100) DEFAULT NULL,
  `keywords` varchar(255) DEFAULT NULL,
  `download_count` int DEFAULT '0',
  `upload_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` enum('Pendiente','Aprobado','Rechazado') DEFAULT 'Pendiente',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`,`course_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `Email` (
  `id` int NOT NULL AUTO_INCREMENT,
  `sender_id` int NOT NULL,
  `receiver_id` int NOT NULL,
  `subject` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `message` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `has_attachment` tinyint(1) NOT NULL DEFAULT '0',
  `is_sent` tinyint(1) NOT NULL DEFAULT '0',
  `is_sent_date` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `is_read_date` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `is_saved` tinyint(1) NOT NULL DEFAULT '0',
  `is_saved_date` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `is_draft` tinyint(1) NOT NULL DEFAULT '0',
  `is_draft_date` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `is_deleted` tinyint(1) NOT NULL DEFAULT '0',
  `is_deleted_date` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `is_spam` tinyint(1) NOT NULL DEFAULT '0',
  `is_spam_date` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `is_forwarded` tinyint(1) NOT NULL DEFAULT '0',
  `is_forwarded_date` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `is_tagged` tinyint(1) NOT NULL DEFAULT '0',
  `is_tagged_date` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `is_printed` tinyint(1) NOT NULL DEFAULT '0',
  `is_printed_date` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `is_ignored` tinyint(1) NOT NULL DEFAULT '0',
  `is_ignored_date` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `is_destroyed` tinyint(1) NOT NULL DEFAULT '0',
  `is_destroyed_date` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `tagged` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `type_email` enum('Común','Personal','Trabajo','Invitación','Publicidad','Boletín','Promoción','Suscripción','Confirmación','Notificación','Recordatorio','Recuperación','Respuesta','Repuesta Automática','No Deseado') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sender_id` (`sender_id`),
  KEY `receiver_id` (`receiver_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `EmailDetails` (
  `Id` int NOT NULL AUTO_INCREMENT,
  `EmailsRealId` int DEFAULT NULL,
  `Uid` varchar(255) NOT NULL,
  `SendDate` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Viewed` tinyint(1) DEFAULT '0',
  `ViewedDate` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `Responded` tinyint(1) DEFAULT '0',
  `RespondedDate` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `Campaign` varchar(255) DEFAULT NULL,
  `ContactMethod` varchar(100) DEFAULT NULL,
  `FormPath` varchar(100) DEFAULT NULL,
  `IpAddress` varchar(20) DEFAULT NULL,
  `Latitude` decimal(9,6) DEFAULT NULL,
  `Longitude` decimal(9,6) DEFAULT NULL,
  `OperatingSystem` varchar(100) DEFAULT NULL,
  `Browser` varchar(255) DEFAULT NULL,
  `Timezone` varchar(100) NOT NULL,
  `City` varchar(100) NOT NULL,
  `Region` varchar(100) NOT NULL,
  `Country` varchar(100) NOT NULL,
  `Languages` varchar(100) NOT NULL,
  `Currency` varchar(100) NOT NULL,
  `Postal_code` varchar(100) NOT NULL,
  PRIMARY KEY (`Id`),
  KEY `EmailsRealId` (`EmailsRealId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `EmailsReal` (
  `Id` int NOT NULL AUTO_INCREMENT,
  `UserId` int DEFAULT NULL,
  `Email` varchar(100) NOT NULL,
  `FirstName` varchar(100) DEFAULT NULL,
  `LastName` varchar(100) DEFAULT NULL,
  `Title` varchar(100) DEFAULT NULL,
  `BirthDate` date DEFAULT NULL,
  `Gender` enum('Masculino','Femenino') DEFAULT NULL,
  `EmailType` enum('Entrada','Salida') NOT NULL,
  `Subscription` tinyint(1) DEFAULT '0',
  `SubscriptionDate` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `Cancellation` tinyint(1) DEFAULT '0',
  `CancellationDate` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `IsBusiness` tinyint(1) DEFAULT '0',
  `DomainValid` tinyint(1) DEFAULT '0',
  `EmailValid` tinyint(1) DEFAULT '0',
  `RegistrationDate` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`Id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `Files` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `unique_name` varchar(255) NOT NULL,
  `size` int NOT NULL,
  `file_type` varchar(100) NOT NULL,
  `file_path` varchar(256) NOT NULL,
  `qr_code_url` text NOT NULL,
  `encryption_key` text NOT NULL,
  `active` tinyint NOT NULL,
  `status` enum('Procesando','Error','Completo') NOT NULL DEFAULT 'Procesando',
  `status_upload` varchar(50) NOT NULL,
  `user_id` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `download_count` int NOT NULL DEFAULT '0',
  `last_downloaded_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `FileS3` (
  `id_` int NOT NULL AUTO_INCREMENT,
  `Nombre` varchar(255) NOT NULL,
  `Encriptado` varchar(255) NOT NULL,
  `Tamano` bigint NOT NULL,
  `Metadatos` text,
  `Ruta` varchar(256) NOT NULL,
  `Found` tinyint(1) NOT NULL DEFAULT '0',
  `AccessType` enum('normal','secure','unlocked') NOT NULL DEFAULT 'normal',
  `PasswordHash` varchar(255) DEFAULT NULL,
  `SecureHint` varchar(255) DEFAULT NULL,
  `SecureUpdatedAt` timestamp NULL DEFAULT NULL,
  `Fecha` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `user_id_` int NOT NULL,
  PRIMARY KEY (`id_`),
  UNIQUE KEY `Encriptado` (`Encriptado`),
  UNIQUE KEY `uq_files3_user_key` (`user_id_`,`Encriptado`),
  KEY `user_id_` (`user_id_`),
  KEY `idx_FileS3_Ruta` (`Ruta`(191)),
  KEY `idx_FileS3_Found` (`Found`),
  KEY `idx_FileS3_Access` (`AccessType`),
  KEY `idx_FileS3_RutaFoundAccess` (`Ruta`(191),`Found`,`AccessType`),
  KEY `idx_FileS3_UserRuta` (`user_id_`,`Ruta`(191),`Found`),
  KEY `idx_files_user_found` (`user_id_`,`Found`),
  KEY `idx_files_user_ruta` (`user_id_`,`Ruta`(191)),
  KEY `idx_files_user_access_found` (`user_id_`,`AccessType`,`Found`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `FileS3_bak` (
  `id_` int NOT NULL AUTO_INCREMENT,
  `Nombre` varchar(255) NOT NULL,
  `Encriptado` varchar(255) NOT NULL,
  `Tamano` bigint NOT NULL,
  `Metadatos` text,
  `Ruta` varchar(256) NOT NULL,
  `Found` tinyint(1) NOT NULL DEFAULT '0',
  `AccessType` enum('normal','secure') NOT NULL DEFAULT 'normal',
  `PasswordHash` varchar(255) DEFAULT NULL,
  `SecureHint` varchar(255) DEFAULT NULL,
  `SecureUpdatedAt` timestamp NULL DEFAULT NULL,
  `Fecha` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `user_id_` int NOT NULL,
  PRIMARY KEY (`id_`),
  UNIQUE KEY `Encriptado` (`Encriptado`),
  UNIQUE KEY `uq_files3_user_key` (`user_id_`,`Encriptado`),
  KEY `user_id_` (`user_id_`),
  KEY `idx_FileS3_Ruta` (`Ruta`(191)),
  KEY `idx_FileS3_Found` (`Found`),
  KEY `idx_FileS3_Access` (`AccessType`),
  KEY `idx_FileS3_RutaFoundAccess` (`Ruta`(191),`Found`,`AccessType`),
  KEY `idx_FileS3_UserRuta` (`user_id_`,`Ruta`(191),`Found`),
  KEY `idx_files_user_found` (`user_id_`,`Found`),
  KEY `idx_files_user_ruta` (`user_id_`,`Ruta`(191))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `FileS3_old` (
  `id_` int NOT NULL AUTO_INCREMENT,
  `Nombre` varchar(255) NOT NULL,
  `Encriptado` varchar(255) NOT NULL,
  `Tamano` bigint NOT NULL,
  `Metadatos` text,
  `Ruta` varchar(256) NOT NULL,
  `Found` tinyint(1) NOT NULL DEFAULT '0',
  `AccessType` enum('normal','secure') NOT NULL DEFAULT 'normal',
  `PasswordHash` varchar(255) DEFAULT NULL,
  `SecureHint` varchar(255) DEFAULT NULL,
  `SecureUpdatedAt` timestamp NULL DEFAULT NULL,
  `Fecha` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `user_id_` int NOT NULL,
  PRIMARY KEY (`id_`),
  UNIQUE KEY `Encriptado` (`Encriptado`),
  KEY `user_id_` (`user_id_`),
  KEY `idx_FileS3_old_Ruta` (`Ruta`(191)),
  KEY `idx_FileS3_old_Found` (`Found`),
  KEY `idx_FileS3_old_Access` (`AccessType`),
  KEY `idx_FileS3_old_RutaFoundAccess` (`Ruta`(191),`Found`,`AccessType`),
  KEY `idx_FileS3_old_UserRuta` (`user_id_`,`Ruta`(191),`Found`),
  KEY `idx_files_user_found` (`user_id_`,`Found`),
  KEY `idx_files_user_ruta` (`user_id_`,`Ruta`(191))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `FileS3_RepairControl` (
  `id_` int NOT NULL AUTO_INCREMENT,
  `Prefix` varchar(512) NOT NULL,
  `Estado` enum('pendiente','procesando','revisado','error') NOT NULL DEFAULT 'pendiente',
  `UltimoMensaje` text,
  `TotalS3` int NOT NULL DEFAULT '0',
  `TotalBD` int NOT NULL DEFAULT '0',
  `TotalAcciones` int NOT NULL DEFAULT '0',
  `LastProcessedAt` timestamp NULL DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_`),
  UNIQUE KEY `uq_prefix` (`Prefix`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `FileS3_RepairLog` (
  `id_` bigint NOT NULL AUTO_INCREMENT,
  `Prefix` varchar(512) NOT NULL,
  `FileS3_id` int DEFAULT NULL,
  `Accion` enum('keep','update_encriptado','delete_duplicate','missing_in_s3','warning') NOT NULL,
  `Nombre` varchar(255) DEFAULT NULL,
  `EncriptadoAntes` varchar(255) DEFAULT NULL,
  `EncriptadoDespues` varchar(255) DEFAULT NULL,
  `S3Key` varchar(1024) DEFAULT NULL,
  `Detalle` text,
  `CreatedAt` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_`),
  KEY `idx_prefix` (`Prefix`(191)),
  KEY `idx_file` (`FileS3_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ip_1` (
  `idip_1` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_1` varchar(30) DEFAULT NULL,
  `visit_number_1` int DEFAULT NULL,
  `Status_ip_1` int NOT NULL,
  `Date_registration_1` datetime NOT NULL,
  `iduser_1` int UNSIGNED NOT NULL,
  PRIMARY KEY (`idip_1`),
  KEY `ip_1_FKIndex1` (`iduser_1`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Landing` (
  `Id` int NOT NULL AUTO_INCREMENT,
  `Name` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `Email` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `Phone` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `Message` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `Ip` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `Country` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `dateofregistration` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`Id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `Leads` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email` varchar(100) DEFAULT NULL,
  `Domain_` varchar(255) NOT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `country` varchar(50) DEFAULT NULL,
  `state` varchar(50) DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `language_user` varchar(50) DEFAULT NULL,
  `currency_type` varchar(20) DEFAULT NULL,
  `lead_type` enum('Caliente','Frio','Tibio') DEFAULT NULL,
  `status` enum('Activo','Inactivo') DEFAULT NULL,
  `subscribed` tinyint(1) DEFAULT '1',
  `subscription_cancel_date` date DEFAULT NULL,
  `send_time_start` time DEFAULT NULL,
  `send_time_end` time DEFAULT NULL,
  `preferred_send_days` set('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') DEFAULT NULL,
  `Campaigns_Id_` int NOT NULL,
  `registration_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `Campaigns_Id_` (`Campaigns_Id_`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `Messages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `sender_id` int NOT NULL,
  `receiver_id` int NOT NULL,
  `subject` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `message` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `attachment` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `sent_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `read_date` timestamp NOT NULL DEFAULT '2025-01-01 18:12:12',
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `type` enum('Mensaje','Anuncio','Notificación','Correo','Red Social') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `status_message` tinyint NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `sender_id` (`sender_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `Payments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `folio_number` int NOT NULL,
  `month` enum('Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `assigned` float NOT NULL,
  `amount` int NOT NULL,
  `subject` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `cost` decimal(10,2) DEFAULT NULL,
  `amountDue` decimal(10,2) DEFAULT NULL,
  `discount` decimal(10,2) DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT NULL,
  `total` decimal(10,2) DEFAULT NULL,
  `amountInWords` varchar(250) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `status` int NOT NULL,
  `schools_id` int DEFAULT NULL,
  `carreras_id` int DEFAULT NULL,
  `cycle_id` int DEFAULT NULL,
  `course_id` int DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `user_teacher_id` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `ProgramsOfStudy` (
  `id` int NOT NULL AUTO_INCREMENT,
  `school_id` int NOT NULL,
  `user_id` int NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `graduate_profile` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `level` enum('Preescolar','Primaria','Secundaria','Bachillerato','Licenciatura','Posgrado','Doctorado') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `status` enum('Activo','Inactivo') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `creation_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `Ratings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `partial` enum('Diagnóstico','Primero','Segundo','Tercero','Cuarto','Final','Extraordinario') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `assignment` decimal(10,2) DEFAULT NULL,
  `homework` decimal(10,2) DEFAULT NULL,
  `activity` decimal(10,2) DEFAULT NULL,
  `exam` decimal(10,2) DEFAULT NULL,
  `total` decimal(10,2) DEFAULT NULL,
  `absences` int NOT NULL,
  `note` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `cycle_id` int DEFAULT NULL,
  `course_id` int DEFAULT NULL,
  `user_teacher_id` int DEFAULT NULL,
  `user_student_id` int DEFAULT NULL,
  `creation_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `ReceivedDocumentation` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `document_type` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `file_path` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `upload_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` enum('Pendiente','Aprobado','Rechazado') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `details` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `S3Folders` (
  `id_` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id_` int NOT NULL DEFAULT '0',
  `Prefix` varchar(1024) NOT NULL,
  `Nombre` varchar(255) NOT NULL,
  `ParentPrefix` varchar(1024) DEFAULT NULL,
  `Found` tinyint(1) NOT NULL DEFAULT '0',
  `AccessType` enum('normal','secure') NOT NULL DEFAULT 'normal',
  `PasswordHash` varchar(255) DEFAULT NULL,
  `SecureHint` varchar(255) DEFAULT NULL,
  `SecureUpdatedAt` timestamp NULL DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `PrefixHash` binary(32) GENERATED ALWAYS AS (unhex(sha2(`Prefix`,256))) STORED,
  PRIMARY KEY (`id_`),
  UNIQUE KEY `uniq_user_prefix` (`user_id_`,`Prefix`(191)),
  UNIQUE KEY `uq_s3folders_user_prefixhash` (`user_id_`,`PrefixHash`),
  KEY `idx_user_parent` (`user_id_`,`ParentPrefix`(191)),
  KEY `idx_user_found` (`user_id_`,`Found`),
  KEY `idx_user_access` (`user_id_`,`AccessType`),
  KEY `idx_user_parent_found_access` (`user_id_`,`ParentPrefix`(191),`Found`,`AccessType`),
  KEY `idx_folders_user_found` (`user_id_`,`Found`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `Schools` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `address` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `city` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `state` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `country` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `postalcode` varchar(10) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `phone` varchar(15) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `website` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `email` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `foundation_date` date DEFAULT NULL,
  `accreditation_status` enum('Acreditada','No Acreditada','En Proceso de Acreditación') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `school_type` enum('Preescolar','Primaria','Secundaria','Preparatoria','Universidad','Posgrado','Doctorado') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `curriculum_type` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `principal_name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `contact_name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `contact_phone` varchar(15) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `contact_email` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `enrollment_capacity` int DEFAULT NULL,
  `students_enrolled` int DEFAULT NULL,
  `annual_tuition` decimal(10,2) DEFAULT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `logo_path` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `school_status` enum('Activo','Inactivo') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `Smtp_1` (
  `IdSmtp` int NOT NULL AUTO_INCREMENT,
  `Name` varchar(100) NOT NULL,
  `Email1` varchar(100) NOT NULL,
  `Email2` varchar(100) NOT NULL,
  `Available_to_everyone` int NOT NULL,
  `Hostin` varchar(100) NOT NULL,
  `Host` varchar(100) DEFAULT NULL,
  `Hostout` varchar(100) NOT NULL,
  `Portin` int NOT NULL,
  `Portout` int NOT NULL,
  `SSLin` varchar(10) NOT NULL,
  `SSLout` varchar(10) NOT NULL,
  `User_1` varchar(100) NOT NULL,
  `Password_1` varchar(100) NOT NULL,
  `Max_daily_email` int NOT NULL,
  `Enable_limit` int NOT NULL,
  `IdUser` int NOT NULL,
  PRIMARY KEY (`IdSmtp`),
  KEY `IdUser` (`IdUser`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `StudentAnswers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `partial` enum('Diagnóstico','Primero','Segundo','Tercero','Cuarto','Final','Extraordinario') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `answer_text` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `viewed_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `answer_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `response_time` int NOT NULL,
  `is_correct` tinyint(1) NOT NULL,
  `score` decimal(10,2) NOT NULL,
  `user_id` int NOT NULL,
  `student_id` int NOT NULL,
  `question_id` int NOT NULL,
  `course_id` int NOT NULL,
  `exam_id` int NOT NULL,
  `stastus_answers` enum('Pendiente','Aceptada','Cancelada','Actualizada','Verificada') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `verification_date` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `question_id` (`question_id`),
  KEY `partial` (`partial`,`course_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `StudyPayments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `folio_number` int NOT NULL,
  `amount` int NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `grade` enum('Primero','Segundo','Tercero','Cuarto','Quinto','Sexto') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `month` enum('Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `cost` decimal(10,2) DEFAULT NULL,
  `discount` decimal(10,2) DEFAULT NULL,
  `surcharge` decimal(10,2) DEFAULT NULL,
  `amountDue` decimal(10,2) DEFAULT NULL,
  `tax` decimal(10,2) DEFAULT NULL,
  `total` decimal(10,2) DEFAULT NULL,
  `amountInWords` varchar(250) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `status` int NOT NULL,
  `course_id` int DEFAULT NULL,
  `cycle_id` int DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `user_student_id` int DEFAULT NULL,
  `creation_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `url_1` (
  `Id_` int NOT NULL AUTO_INCREMENT,
  `Url_` varchar(255) NOT NULL,
  `Search_Url_` varchar(255) NOT NULL,
  `Status_Url_` int NOT NULL,
  `Campaigns_Id_` int NOT NULL,
  `Fecha_` datetime NOT NULL,
  PRIMARY KEY (`Id_`),
  KEY `Campaigns_Id_` (`Campaigns_Id_`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `Users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `firstname` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `lastname` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `curp` varchar(18) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `gender` enum('Masculino','Femenino','Otro') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `birthdate` date DEFAULT NULL,
  `email` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `address` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `neighborhood` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `postalcode` varchar(10) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `state` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `country` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `homephone` varchar(15) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `mobilephone` varchar(15) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `role` enum('Alumno','Docente','Administración','Finanzas','Recursos Humanos','Ventas','Marketing','Soporte','Servicio Social','Otros') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `registrationdate` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `profilepicture` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `chat` tinyint NOT NULL,
  `userstatus` enum('Activo','Inactivo') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `visit_1` (
  `idvisit_1` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `Latitude_1` varchar(20) DEFAULT NULL,
  `Longitude_1` varchar(20) DEFAULT NULL,
  `Browser_1` varchar(250) NOT NULL,
  `Platform_1` varchar(100) NOT NULL,
  `Timepage_1` time NOT NULL,
  `Organization_1` varchar(100) NOT NULL,
  `Reverse_DNS_1` varchar(100) NOT NULL,
  `Timezone_1` varchar(100) NOT NULL,
  `Calling_code_1` varchar(100) NOT NULL,
  `Region_1` varchar(100) NOT NULL,
  `Postal_code_1` varchar(20) DEFAULT NULL,
  `City_1` varchar(100) DEFAULT NULL,
  `Country_1` varchar(100) DEFAULT NULL,
  `Domain_1` varchar(100) DEFAULT NULL,
  `Landing_1` varchar(250) DEFAULT NULL,
  `Currency` varchar(100) NOT NULL,
  `Languages` varchar(100) NOT NULL,
  `ASN` varchar(100) NOT NULL,
  `Idcampaign` int NOT NULL,
  `From_1` varchar(50) DEFAULT NULL,
  `Date_registration` datetime DEFAULT NULL,
  `Variable` int DEFAULT NULL,
  `Type_visit` int DEFAULT NULL,
  `Status_visit` int DEFAULT NULL,
  `IdIp` int UNSIGNED NOT NULL,
  `user_id_` int DEFAULT '1',
  `short_id_` int DEFAULT '1',
  PRIMARY KEY (`idvisit_1`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `AccessControl` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `date_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `action` enum('Inicio de Sesión','Cierre de Sesión','Cambio de Contraseña','Otro') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `action_details` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `AccessControl_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `Users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `Activities` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `title` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `type_event` enum('Cita','Consulta','Evento','Reunión','Clase','Sesión','Importante','Conferencia','Capacitación','Exposición','Tarea','Proyecto','Competencia','Examen','Examen Final','Seminario','Taller','Mensaje','Anuncio','Notificación','Correo','Red Social','Deporte','Viaje','Voluntariado','Feria','Examen Médico','Concierto','Graduación','Vacaciones','Fiesta','Campamento') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `participants` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `Activities_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `Users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `BillingInfo` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `billing_address` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `BillingInfo_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `Users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `calls` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id_` int NOT NULL,
  `from_user_id` int DEFAULT NULL,
  `from` varchar(191) DEFAULT NULL,
  `to` varchar(191) DEFAULT NULL,
  `status` enum('ringing','accepted','rejected','ended') NOT NULL DEFAULT 'ringing',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `accepted_at` datetime DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `ended_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_status_created` (`user_id_`,`status`,`created_at`),
  KEY `idx_status_created` (`status`,`created_at`),
  KEY `fk_calls_user_caller` (`from_user_id`),
  CONSTRAINT `fk_calls_user_caller` FOREIGN KEY (`from_user_id`) REFERENCES `Users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_calls_user_receiver` FOREIGN KEY (`user_id_`) REFERENCES `Users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Campaigns` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  `description` text,
  `Subject` varchar(255) NOT NULL,
  `Body` text NOT NULL,
  `start_datetime` datetime DEFAULT NULL,
  `end_datetime` datetime DEFAULT NULL,
  `status` enum('Activo','En proceso','Cancelado','Inactivo') DEFAULT 'Activo',
  `user_id` int DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `Campaigns_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `Users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `Campaign_Lead_Status` (
  `id` int NOT NULL AUTO_INCREMENT,
  `campaign_id` int DEFAULT NULL,
  `lead_id` int DEFAULT NULL,
  `email_sent` tinyint(1) DEFAULT '0',
  `email_read` tinyint(1) DEFAULT '0',
  `last_sent_date` datetime NOT NULL,
  `last_read_date` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY (`id`),
  KEY `lead_id` (`lead_id`),
  CONSTRAINT `Campaign_Lead_Status_ibfk_1` FOREIGN KEY (`lead_id`) REFERENCES `Leads` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `ChatSessions` (
  `id_` int NOT NULL AUTO_INCREMENT,
  `user_id_` int NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `model_id` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `provider` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `status` enum('open','archived','closed') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'open',
  `meta` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_`),
  KEY `idx_chats_user` (`user_id_`),
  KEY `idx_chats_updated` (`updated_at`),
  CONSTRAINT `fk_chats_user` FOREIGN KEY (`user_id_`) REFERENCES `Users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `Class_schedules` (
  `id` int NOT NULL AUTO_INCREMENT,
  `day_name` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `schedule_status` enum('Libre','Ocupada','En Uso') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `school_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `school_id` (`school_id`),
  CONSTRAINT `Class_schedules_ibfk_1` FOREIGN KEY (`school_id`) REFERENCES `Schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `CommunicationPreferences` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `preferred_contact_method` varchar(20) DEFAULT NULL,
  `email_frequency` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `CommunicationPreferences_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `Users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `ContactInfo` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `fax_number` varchar(20) DEFAULT NULL,
  `social_media` varchar(255) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `ContactInfo_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `Users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `ContentResources` (
  `id` int NOT NULL AUTO_INCREMENT,
  `content_id` int NOT NULL,
  `user_id` int NOT NULL,
  `indexes` double DEFAULT NULL,
  `resource_type` enum('Enlace','Archivo','Otro','Contenido en Línea','Videos y Multimedia','Imágenes y Gráficos','Simulaciones y Juegos Educativos','Plataformas de Aprendizaje en Línea','Bases de Datos y Recursos de Investigación','Herramientas de Productividad','Plataformas de Colaboración','Contenido Generado por el Usuario','Realidad Virtual','Realidad Aumentada','Contenido Abierto','Aplicaciones Móviles Educativas','Podcasts y Audiolibros','Cursos en Línea Masivos','Recursos de Programación y Desarrollo Web','Plataformas de Evaluación y Retroalimentación','Recursos de Ciencias y Matemáticas Interactivas','Diccionarios y Traductores en Línea','Recursos de Arte y Creatividad','Bibliotecas Digitales y Archivos Históricos') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `resource_name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `resource_url` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `status` enum('Activo','Inactivo') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `creation_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `content_id` (`content_id`),
  CONSTRAINT `ContentResources_ibfk_1` FOREIGN KEY (`content_id`) REFERENCES `CourseContents` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `CourseFees` (
  `payment_id` int NOT NULL AUTO_INCREMENT,
  `payer_user_id` int DEFAULT NULL,
  `payee_user_id` int DEFAULT NULL,
  `course_subject_id` int DEFAULT NULL,
  `payment_concept` varchar(255) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `payment_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `payment_method` enum('Efectivo','PayPal','Tarjeta de crédito','Transferencia bancaria','Bitcoin','Otro') DEFAULT 'Efectivo',
  `payment_status` enum('Pendiente','Aceptado','Cancelado','Reembolso') DEFAULT 'Pendiente',
  PRIMARY KEY (`payment_id`),
  KEY `payer_user_id` (`payer_user_id`),
  KEY `payee_user_id` (`payee_user_id`),
  KEY `course_subject_id` (`course_subject_id`),
  CONSTRAINT `CourseFees_ibfk_1` FOREIGN KEY (`payer_user_id`) REFERENCES `Users` (`id`),
  CONSTRAINT `CourseFees_ibfk_2` FOREIGN KEY (`payee_user_id`) REFERENCES `Users` (`id`),
  CONSTRAINT `CourseFees_ibfk_3` FOREIGN KEY (`course_subject_id`) REFERENCES `CourseSubjects` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `Demographics` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `city` varchar(255) DEFAULT NULL,
  `province` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `Demographics_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `Users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `EducationalMaterialAccessHistory` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `material_id` int NOT NULL,
  `access_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `payment_id` int DEFAULT NULL,
  `download_count` int DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `material_id` (`material_id`),
  KEY `payment_id` (`payment_id`),
  CONSTRAINT `EducationalMaterialAccessHistory_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `Users` (`id`),
  CONSTRAINT `EducationalMaterialAccessHistory_ibfk_2` FOREIGN KEY (`material_id`) REFERENCES `EducationalMaterials` (`id`),
  CONSTRAINT `EducationalMaterialAccessHistory_ibfk_3` FOREIGN KEY (`payment_id`) REFERENCES `EducationalMaterialPayments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `EmailAttachments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email_id` int NOT NULL,
  `filename` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `fileencryptedname` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `filetype` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `filepath` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `filesize` bigint NOT NULL,
  `is_downloaded` tinyint(1) NOT NULL DEFAULT '0',
  `is_downloaded_date` timestamp NULL DEFAULT NULL,
  `number_downloads` int NOT NULL,
  `is_shared` tinyint(1) NOT NULL DEFAULT '0',
  `is_shared_date` timestamp NULL DEFAULT NULL,
  `number_shared` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `email_id` (`email_id`),
  CONSTRAINT `EmailAttachments_ibfk_1` FOREIGN KEY (`email_id`) REFERENCES `Email` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `EnrollmentPayments` (
  `payment_id` int NOT NULL AUTO_INCREMENT,
  `payer_user_id` int DEFAULT NULL,
  `payee_user_id` int DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `payment_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `payment_method` enum('Efectivo','PayPal','Tarjeta de crédito','Transferencia bancaria','Bitcoin','Otro') DEFAULT 'Efectivo',
  `payment_status` enum('Pendiente','Cancelado','Reembolso','Aceptado') DEFAULT 'Pendiente',
  PRIMARY KEY (`payment_id`),
  KEY `payer_user_id` (`payer_user_id`),
  KEY `payee_user_id` (`payee_user_id`),
  CONSTRAINT `EnrollmentPayments_ibfk_1` FOREIGN KEY (`payer_user_id`) REFERENCES `Users` (`id`),
  CONSTRAINT `EnrollmentPayments_ibfk_2` FOREIGN KEY (`payee_user_id`) REFERENCES `Users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `Exams` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `partial` enum('Diagnóstico','Primero','Segundo','Tercero','Cuarto','Final','Extraordinario') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `difficulty` enum('Fácil','Moderada','Difícil') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `type` enum('Selección Múltiple','Verdadero/Falso','Respuesta Corta','Ensayo','Emparejamiento','Rellenar los Espacios en Blanco','Emparejamiento de Texto','Ordenamiento','Comparación','Matemáticas','Asociación','Definición','Identificación') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `score` decimal(10,2) NOT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `user_id` int NOT NULL,
  `course_id` int NOT NULL,
  `creation_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `course_id` (`course_id`),
  KEY `partial` (`partial`,`course_id`),
  CONSTRAINT `Exams_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `CourseSubjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `Files_Shared` (
  `shared_id` int NOT NULL AUTO_INCREMENT,
  `file_id` int DEFAULT NULL,
  `shared_with_user_id` int DEFAULT NULL,
  `shared_with_group` varchar(50) DEFAULT NULL,
  `shared_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `access_type` enum('Una Vez','Temporal','Permanente') NOT NULL,
  `expiration_datetime` datetime DEFAULT NULL,
  `download_count` int DEFAULT '0',
  `active` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`shared_id`),
  KEY `file_id` (`file_id`),
  KEY `shared_with_user_id` (`shared_with_user_id`),
  CONSTRAINT `Files_Shared_ibfk_1` FOREIGN KEY (`file_id`) REFERENCES `Files` (`id`),
  CONSTRAINT `Files_Shared_ibfk_2` FOREIGN KEY (`shared_with_user_id`) REFERENCES `Users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `Files_Views` (
  `view_id` int NOT NULL AUTO_INCREMENT,
  `file_id` int DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `viewed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`view_id`),
  KEY `file_id` (`file_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `Files_Views_ibfk_1` FOREIGN KEY (`file_id`) REFERENCES `Files` (`id`),
  CONSTRAINT `Files_Views_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `Users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `InteractionHistory` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `campaign_participation` varchar(255) DEFAULT NULL,
  `event_attendance` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `InteractionHistory_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `Users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `LearningProgress` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `study_plan_id` int DEFAULT NULL,
  `unit` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `score` decimal(5,2) DEFAULT NULL,
  `completed_date` date DEFAULT NULL,
  `time_spent_minutes` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `LearningProgress_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `Users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `LinksLibrary` (
  `id` int NOT NULL AUTO_INCREMENT,
  `document_name` varchar(255) NOT NULL,
  `link` text NOT NULL,
  `educational_level` enum('Preescolar','Primaria','Secundaria','Preparatoria','Universidad','Posgrado','Doctorado') NOT NULL,
  `click_count` int DEFAULT '0',
  `correct_count` int DEFAULT '0',
  `incorrect_count` int DEFAULT '0',
  `status` enum('Pendiente','Activo','Inactivo') NOT NULL,
  `link_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_seen_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `user_id` int NOT NULL,
  `school_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `school_id` (`school_id`),
  CONSTRAINT `LinksLibrary_ibfk_1` FOREIGN KEY (`school_id`) REFERENCES `Schools` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `MessageAttachments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `message_id` int NOT NULL,
  `file_name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `file_type` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `file_size` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `file_path` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `message_id` (`message_id`),
  CONSTRAINT `MessageAttachments_ibfk_1` FOREIGN KEY (`message_id`) REFERENCES `Messages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `Programs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(150) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `revoe` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `duration` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `education_level` enum('Preescolar','Primaria','Secundaria','Preparatoria','Licenciatura','Maestría','Doctorado') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `school_id` int DEFAULT NULL,
  `programsofstudy_id` int DEFAULT NULL,
  `program_status` enum('Activo','Inactivo') NOT NULL DEFAULT 'Activo',
  PRIMARY KEY (`id`),
  KEY `school_id` (`school_id`),
  CONSTRAINT `Programs_ibfk_1` FOREIGN KEY (`school_id`) REFERENCES `Schools` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `SalaryPayments` (
  `payment_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `employee_id` int DEFAULT NULL,
  `payment_date` date DEFAULT NULL,
  `basic_salary` decimal(10,2) DEFAULT NULL,
  `bonuses` decimal(10,2) DEFAULT NULL,
  `deductions` decimal(10,2) DEFAULT NULL,
  `net_salary` decimal(10,2) DEFAULT NULL,
  `payment_method` enum('Transferencia bancaria','Efectivo','PayPal','Tarjeta de crédito','Bitcoin','Otro') DEFAULT 'Transferencia bancaria',
  `payment_status` enum('Realizado','Pendiente','Cancelado','Reembolso') DEFAULT 'Realizado',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`payment_id`),
  KEY `employee_id` (`employee_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `SalaryPayments_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `Users` (`id`),
  CONSTRAINT `SalaryPayments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `Users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `ServiceProjects` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('En Curso','Completado','Cancelado') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `ServiceProjects_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `Users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `SupportTickets` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `department` enum('Soporte','Administración','Finanzas','Recursos Humanos','Ventas','Marketing','Servicio Social','Otros') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `subject` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `message` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `status` enum('Abierto','En Progreso','Cerrado') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `SupportTickets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `Users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `TasksActivities` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `study_plan_id` int DEFAULT NULL,
  `plan_record_id` int DEFAULT NULL,
  `activity_id` int DEFAULT NULL,
  `score` decimal(5,2) DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `status` enum('Pendiente','Completada') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `TasksActivities_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `Users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `TuitionFees` (
  `payment_id` int NOT NULL AUTO_INCREMENT,
  `payer_user_id` int DEFAULT NULL,
  `payee_user_id` int DEFAULT NULL,
  `payment_concept` varchar(255) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `payment_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `payment_method` enum('Efectivo','PayPal','Tarjeta de crédito','Transferencia bancaria','Bitcoin','Otro') DEFAULT 'Efectivo',
  `payment_status` enum('Pendiente','Aceptado','Cancelado','Reembolso') DEFAULT 'Pendiente',
  PRIMARY KEY (`payment_id`),
  KEY `payer_user_id` (`payer_user_id`),
  KEY `payee_user_id` (`payee_user_id`),
  CONSTRAINT `TuitionFees_ibfk_1` FOREIGN KEY (`payer_user_id`) REFERENCES `Users` (`id`),
  CONSTRAINT `TuitionFees_ibfk_2` FOREIGN KEY (`payee_user_id`) REFERENCES `Users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `UserAIInteractions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `question` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `answer` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `interaction_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ai_model_used` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `feedback` enum('Positivo','Negativo','Neutral') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `UserAIInteractions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `Users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `UserSchools` (
  `UserId` int NOT NULL,
  `SchoolId` int NOT NULL,
  PRIMARY KEY (`UserId`,`SchoolId`),
  KEY `SchoolId` (`SchoolId`),
  CONSTRAINT `UserSchools_ibfk_1` FOREIGN KEY (`UserId`) REFERENCES `Users` (`id`),
  CONSTRAINT `UserSchools_ibfk_2` FOREIGN KEY (`SchoolId`) REFERENCES `Schools` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE IF NOT EXISTS `ChatMessages` (
  `id_` int NOT NULL AUTO_INCREMENT,
  `session_id_` int NOT NULL,
  `user_id_` int NOT NULL,
  `role` enum('system','user','assistant','tool') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `content_type` enum('text','image','video','audio','file') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'text',
  `content` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `s3_key` varchar(1024) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `mime_type` varchar(128) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `size_bytes` bigint DEFAULT NULL,
  `thumb_s3_key` varchar(1024) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `duration_ms` int DEFAULT NULL,
  `model_id` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `stop_reason` varchar(32) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `prompt_tokens` int DEFAULT NULL,
  `completion_tokens` int DEFAULT NULL,
  `latency_ms` int DEFAULT NULL,
  `meta` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_`),
  KEY `idx_msgs_session` (`session_id_`),
  KEY `idx_msgs_user` (`user_id_`),
  CONSTRAINT `fk_msgs_session` FOREIGN KEY (`session_id_`) REFERENCES `ChatSessions` (`id_`) ON DELETE CASCADE,
  CONSTRAINT `fk_msgs_user` FOREIGN KEY (`user_id_`) REFERENCES `Users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `Cycles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cycle` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `school_system` enum('Presencial','No presencial','Semi presencial','En línea') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `cycle_status` enum('Activo','Inactivo') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `program_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `program_id` (`program_id`),
  CONSTRAINT `Cycles_ibfk_1` FOREIGN KEY (`program_id`) REFERENCES `Programs` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `Questions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `question` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `correct_answer` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `choice_1` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `choice_2` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `choice_3` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `choice_4` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `linkurl` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `score` decimal(10,2) NOT NULL,
  `user_id` int NOT NULL,
  `exam_id` int NOT NULL,
  `creation_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `exam_id` (`exam_id`),
  CONSTRAINT `Questions_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `Exams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `TicketAttachments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ticket_id` int NOT NULL,
  `filename` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `filepath` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `ticket_id` (`ticket_id`),
  CONSTRAINT `TicketAttachments_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `SupportTickets` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `TicketResponses` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ticket_id` int NOT NULL,
  `user_id` int NOT NULL,
  `response_message` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `response_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ticket_id` (`ticket_id`),
  CONSTRAINT `TicketResponses_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `SupportTickets` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `AssignStudentsToClassroom` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `classroom_id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `cycle_id` int DEFAULT NULL,
  `program_id` int DEFAULT NULL,
  `nota` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `estado` enum('Activo','Inactivo') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `creation_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_student_id` (`student_id`),
  KEY `idx_classroom_id` (`classroom_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_cycle_id` (`cycle_id`),
  KEY `idx_program_id` (`program_id`),
  CONSTRAINT `AssignStudentsToClassroom_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `Users` (`id`),
  CONSTRAINT `AssignStudentsToClassroom_ibfk_2` FOREIGN KEY (`classroom_id`) REFERENCES `Classrooms` (`id`),
  CONSTRAINT `AssignStudentsToClassroom_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `Users` (`id`),
  CONSTRAINT `AssignStudentsToClassroom_ibfk_4` FOREIGN KEY (`cycle_id`) REFERENCES `Cycles` (`id`),
  CONSTRAINT `AssignStudentsToClassroom_ibfk_5` FOREIGN KEY (`program_id`) REFERENCES `Programs` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;
