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
GRANT SELECT, INSERT (name, description, status, user_id, program_id),
    UPDATE (name, description, status)
ON vidaplena.Academies TO 'campusphp'@'localhost';
GRANT SELECT, INSERT (name, grade, start_date, end_date, credits, hours, hours_per_week, course_type,
        cost, cost_of_material_per_hour, paypal, description, general_objective, specific_objective, status, user_id, academy_id, program_id),
    UPDATE (name, grade, start_date, end_date, credits, hours, hours_per_week, course_type,
        cost, cost_of_material_per_hour, paypal, description, general_objective, specific_objective, status)
ON vidaplena.CourseSubjects TO 'campusphp'@'localhost';
GRANT SELECT, INSERT (document_name, link, educational_level, status, user_id, school_id),
    UPDATE (document_name, link, educational_level, status)
ON vidaplena.LinksLibrary TO 'campusphp'@'localhost';
GRANT SELECT ON vidaplena.AssignStudentsToClassroom TO 'campusphp'@'localhost';
GRANT SELECT ON vidaplena.AssignSubjectToTeachers TO 'campusphp'@'localhost';
GRANT SELECT, INSERT, UPDATE ON vidaplena.CampusAuthInvitations TO 'campusphp'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON vidaplena.CampusAuthRateLimits TO 'campusphp'@'localhost';
GRANT SELECT, INSERT, UPDATE (verified_at, verified_by) ON vidaplena.CampusAccountReviews TO 'campusphp'@'localhost';

GRANT SELECT, INSERT (course_id, user_id, `indexes`, topic_type, approaches, name, description, learning_objective,
    competencies, skills, teaching_methodology, activities, additional_resources, evaluation_and_feedback,
    tools_and_technology, start_date, end_date, hours, status, stage)
ON vidaplena.CourseContents TO 'campusphp'@'localhost';
GRANT SELECT, INSERT (content_id, user_id, `indexes`, resource_type, resource_name, resource_url, status), UPDATE (`indexes`)
ON vidaplena.ContentResources TO 'campusphp'@'localhost';
