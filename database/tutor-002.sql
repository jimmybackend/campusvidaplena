-- F1. Aplicar después de tutor-001.sql solo con autorización.
CREATE TABLE IF NOT EXISTS TutorPageMaps (
    map_id CHAR(64) PRIMARY KEY,
    attempt CHAR(64) NOT NULL UNIQUE,
    digest CHAR(64) NOT NULL,
    page_no INT NOT NULL,
    markers MEDIUMTEXT NOT NULL,
    FOREIGN KEY (attempt) REFERENCES TutorUsage(attempt),
    FOREIGN KEY (digest,page_no) REFERENCES TutorPages(digest,page_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS TutorDrafts (
    draft_id CHAR(64) PRIMARY KEY,
    course_id INT NOT NULL,
    source_order MEDIUMTEXT NOT NULL,
    outline_json MEDIUMTEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES CourseSubjects(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
