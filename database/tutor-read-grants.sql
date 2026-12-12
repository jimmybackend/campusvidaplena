-- Solo lectura para el calendario. El proceso web no aprueba ni califica.
GRANT SELECT (draft_id,course_id,source_order) ON vidaplena.TutorDrafts TO 'campusphp'@'localhost';
GRANT SELECT ON vidaplena.TutorPlans TO 'campusphp'@'localhost';
GRANT SELECT ON vidaplena.TutorEnrollments TO 'campusphp'@'localhost';
GRANT SELECT ON vidaplena.TutorStepEvents TO 'campusphp'@'localhost';
GRANT SELECT (digest,course_id,page_count) ON vidaplena.TutorSources TO 'campusphp'@'localhost';
