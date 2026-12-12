-- Contrato F2. Cada edición referencia un borrador F1 de la misma materia.
CREATE TABLE IF NOT EXISTS TutorPlans (
    plan_id CHAR(64) PRIMARY KEY,
    draft_id CHAR(64) NOT NULL,
    course_id INT NOT NULL,
    cycle_id INT NOT NULL,
    version_no INT NOT NULL,
    timezone_name VARCHAR(64) NOT NULL,
    policy_json MEDIUMTEXT NOT NULL,
    steps_json MEDIUMTEXT NOT NULL,
    issues_json MEDIUMTEXT NOT NULL,
    approved_by INT NULL,
    approved_at DATETIME NULL,
    UNIQUE (course_id,cycle_id,version_no),
    FOREIGN KEY (draft_id) REFERENCES TutorDrafts(draft_id),
    FOREIGN KEY (course_id) REFERENCES CourseSubjects(id),
    FOREIGN KEY (cycle_id) REFERENCES Cycles(id),
    FOREIGN KEY (approved_by) REFERENCES Users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS TutorEnrollments (
    enrollment_id CHAR(64) PRIMARY KEY,
    assignment_id INT NOT NULL,
    student_id INT NOT NULL,
    plan_id CHAR(64) NOT NULL,
    active TINYINT NOT NULL DEFAULT 0,
    authorized_by INT NOT NULL,
    UNIQUE (student_id,plan_id),
    FOREIGN KEY (assignment_id) REFERENCES AssignStudentsToClassroom(id),
    FOREIGN KEY (student_id) REFERENCES Users(id),
    FOREIGN KEY (plan_id) REFERENCES TutorPlans(plan_id),
    FOREIGN KEY (authorized_by) REFERENCES Users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS TutorStepEvents (
    enrollment_id CHAR(64) NOT NULL,
    step_key VARCHAR(64) NOT NULL,
    sequence_no INT NOT NULL,
    state VARCHAR(32) NOT NULL,
    score_bp INT NULL,
    recorded_by INT NOT NULL,
    recorded_at DATETIME NOT NULL,
    PRIMARY KEY (enrollment_id,step_key,sequence_no),
    FOREIGN KEY (enrollment_id) REFERENCES TutorEnrollments(enrollment_id),
    FOREIGN KEY (recorded_by) REFERENCES Users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
