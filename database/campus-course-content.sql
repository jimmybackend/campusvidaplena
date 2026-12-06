-- Tablas de contenido del esquema EDU y orden opcional para recursos existentes.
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

ALTER TABLE `ContentResources` ADD COLUMN IF NOT EXISTS `indexes` double DEFAULT NULL;
