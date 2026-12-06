-- Crea ProgramsOfStudy en instalaciones locales anteriores que aún no tienen la tabla.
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
