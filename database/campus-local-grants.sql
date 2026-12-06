-- MariaDB: ejecuta como administrador local tras cargar los esquemas del Campus.
CREATE USER IF NOT EXISTS 'campusphp'@'localhost' IDENTIFIED VIA unix_socket;
GRANT SELECT, INSERT ON vidaplena.Users TO 'campusphp'@'localhost';
GRANT SELECT, INSERT ON vidaplena.UserSchools TO 'campusphp'@'localhost';
GRANT SELECT, INSERT (name, school_type, address, city, state, country, postalcode, phone, email, website, school_status),
    UPDATE (name, school_type, address, city, state, country, postalcode, phone, email, website, school_status)
ON vidaplena.Schools TO 'campusphp'@'localhost';
GRANT SELECT, INSERT (name, revoe, duration, description, education_level, program_status, school_id),
    UPDATE (name, revoe, duration, description, education_level, program_status, school_id)
ON vidaplena.Programs TO 'campusphp'@'localhost';
GRANT SELECT, INSERT (name, level, status, description, graduate_profile, user_id, school_id),
    UPDATE (name, level, status, description, graduate_profile)
ON vidaplena.ProgramsOfStudy TO 'campusphp'@'localhost';
GRANT SELECT, INSERT (cycle, school_system, cycle_status, program_id),
    UPDATE (cycle, school_system, cycle_status, program_id)
ON vidaplena.Cycles TO 'campusphp'@'localhost';
GRANT SELECT, INSERT (shift, grade, group_abc, monthly_Tuition_Cost, location, status, cycle_Id),
    UPDATE (shift, grade, group_abc, monthly_Tuition_Cost, location, status, cycle_Id)
ON vidaplena.Classrooms TO 'campusphp'@'localhost';
GRANT SELECT ON vidaplena.CourseSubjects TO 'campusphp'@'localhost';
GRANT SELECT ON vidaplena.AssignStudentsToClassroom TO 'campusphp'@'localhost';
GRANT SELECT ON vidaplena.AssignSubjectToTeachers TO 'campusphp'@'localhost';
GRANT SELECT, INSERT, UPDATE ON vidaplena.CampusAuthInvitations TO 'campusphp'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON vidaplena.CampusAuthRateLimits TO 'campusphp'@'localhost';
GRANT SELECT, INSERT, UPDATE (verified_at, verified_by) ON vidaplena.CampusAccountReviews TO 'campusphp'@'localhost';
