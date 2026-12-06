-- Base local del Campus. Estructura tomada del dump de EDU, sin registros de usuarios.
CREATE DATABASE IF NOT EXISTS `vidaplena` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `vidaplena`;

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

CREATE TABLE IF NOT EXISTS `UserSchools` (
  `UserId` int NOT NULL,
  `SchoolId` int NOT NULL,
  PRIMARY KEY (`UserId`,`SchoolId`),
  KEY `SchoolId` (`SchoolId`),
  CONSTRAINT `UserSchools_ibfk_1` FOREIGN KEY (`UserId`) REFERENCES `Users` (`id`),
  CONSTRAINT `UserSchools_ibfk_2` FOREIGN KEY (`SchoolId`) REFERENCES `Schools` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

INSERT INTO `Schools` (`id`, `name`, `website`, `school_status`)
SELECT 1000, 'Campus Móvil Vida Plena', 'https://campusvidaplena.com.mx/', 'Activo'
WHERE NOT EXISTS (
    SELECT 1 FROM `Schools` WHERE `id` = 1000 OR `website` = 'https://campusvidaplena.com.mx/'
);
