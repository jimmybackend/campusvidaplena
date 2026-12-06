CREATE TABLE IF NOT EXISTS CampusAccountReviews (
    user_id INT NOT NULL PRIMARY KEY,
    school_id INT NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    verified_at BIGINT UNSIGNED DEFAULT NULL,
    verified_by INT DEFAULT NULL,
    INDEX CampusAccountReviews_queue (school_id, verified_at, expires_at),
    CONSTRAINT CampusAccountReviews_user_fk FOREIGN KEY (user_id) REFERENCES Users(id) ON DELETE CASCADE,
    CONSTRAINT CampusAccountReviews_school_fk FOREIGN KEY (school_id) REFERENCES Schools(id) ON DELETE CASCADE,
    CONSTRAINT CampusAccountReviews_reviewer_fk FOREIGN KEY (verified_by) REFERENCES Users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
