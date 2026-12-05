-- Ejecutar sobre la base EDU. Las tablas Users, Schools y UserSchools
-- conservan el esquema del sistema escolar.
CREATE TABLE IF NOT EXISTS CampusAuthInvitations (
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    school_id INT NOT NULL,
    email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
    role ENUM('Docente','Administración') NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    used_at BIGINT UNSIGNED DEFAULT NULL,
    CONSTRAINT CampusAuthInvitations_school_fk FOREIGN KEY (school_id) REFERENCES Schools(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS CampusAuthRateLimits (
    bucket CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    attempts INT UNSIGNED NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    INDEX CampusAuthRateLimits_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
