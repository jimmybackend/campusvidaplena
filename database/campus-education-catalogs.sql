-- Crea las tablas del catálogo educativo en instalaciones locales anteriores.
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
