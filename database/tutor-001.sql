-- F1. Aplicación manual por DBA tras cotejar tipos, InnoDB y respaldo.
CREATE TABLE IF NOT EXISTS TutorSources (
    digest CHAR(64) PRIMARY KEY,
    course_id INT NOT NULL,
    catalog_id VARCHAR(190) NOT NULL,
    revision VARCHAR(190) NOT NULL,
    sha256 CHAR(64) NOT NULL,
    page_count INT NOT NULL,
    issues MEDIUMTEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES CourseSubjects(id),
    UNIQUE (course_id, digest)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS TutorPages (
    digest CHAR(64) NOT NULL,
    page_no INT NOT NULL,
    original_text MEDIUMTEXT NOT NULL,
    method VARCHAR(12) NOT NULL,
    fragments MEDIUMTEXT NOT NULL,
    content_id INT NULL,
    resource_id INT NULL,
    PRIMARY KEY (digest,page_no),
    FOREIGN KEY (digest) REFERENCES TutorSources(digest),
    FOREIGN KEY (content_id) REFERENCES CourseContents(id),
    FOREIGN KEY (resource_id) REFERENCES ContentResources(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- La última decisión por materia determina la versión activa.
CREATE TABLE IF NOT EXISTS TutorReviews (
    course_id INT NOT NULL,
    sequence_no INT NOT NULL,
    digest CHAR(64) NULL,
    reviewer_id INT NOT NULL,
    reason VARCHAR(500) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (course_id,sequence_no),
    FOREIGN KEY (course_id) REFERENCES CourseSubjects(id),
    FOREIGN KEY (course_id,digest) REFERENCES TutorSources(course_id,digest),
    FOREIGN KEY (reviewer_id) REFERENCES Users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS TutorRates (
    rate_id VARCHAR(64) PRIMARY KEY,
    model VARCHAR(190) NOT NULL,
    region VARCHAR(64) NOT NULL,
    input_usd_m DECIMAL(18,8) NOT NULL,
    output_usd_m DECIMAL(18,8) NOT NULL,
    usd_mxn DECIMAL(18,8) NOT NULL,
    valid_from TIMESTAMP NOT NULL,
    valid_until DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS TutorUsage (
    attempt CHAR(64) PRIMARY KEY,
    digest CHAR(64) NOT NULL,
    rate_id VARCHAR(64) NOT NULL,
    operation VARCHAR(64) NOT NULL,
    state VARCHAR(32) NOT NULL,
    request_id VARCHAR(160) NULL,
    tokens_in INT NULL,
    tokens_out INT NULL,
    usd DECIMAL(28,14) NULL,
    mxn DECIMAL(28,14) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (digest) REFERENCES TutorSources(digest),
    FOREIGN KEY (rate_id) REFERENCES TutorRates(rate_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
