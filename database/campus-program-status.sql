-- Ejecutar sobre vidaplena como administrador, antes de aplicar los permisos locales.
ALTER TABLE Programs
    ADD COLUMN IF NOT EXISTS program_status ENUM('Activo', 'Inactivo') NOT NULL DEFAULT 'Activo';
