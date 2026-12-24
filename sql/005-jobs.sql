-- Adds jobs and clients to a database that already exists (24/12/2026).
-- A new database only needs schema.sql.
--
-- Run it once in Workbench, as root. It deletes nothing and the password does not change.

CREATE TABLE aegis_web.clients (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company      VARCHAR(100) NOT NULL,
    contact_name VARCHAR(100) NULL,
    phone        VARCHAR(20)  NULL,
    email        VARCHAR(255) NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (company)
) ENGINE=InnoDB;

CREATE TABLE aegis_web.jobs (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    client_id  INT UNSIGNED NOT NULL,
    message_id INT UNSIGNED NULL,
    title      VARCHAR(150) NOT NULL,
    service    ENUM('ducts', 'cabling', 'installs', 'several') NOT NULL,
    area       VARCHAR(100) NULL,
    starts_on  DATE NULL,
    ends_on    DATE NULL,
    status     ENUM('planned', 'in_progress', 'on_hold', 'done', 'cancelled') NOT NULL DEFAULT 'planned',
    phase      ENUM('survey', 'trr', 'a55', 'cabling', 'splicing', 'installation') NULL, -- the current one
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (message_id), -- a message becomes one job at most
    INDEX (client_id),
    INDEX (status),
    INDEX (phase),
    INDEX (service),
    INDEX (starts_on),
    INDEX (created_at),
    FOREIGN KEY (client_id) REFERENCES aegis_web.clients (id) ON DELETE RESTRICT,
    FOREIGN KEY (message_id) REFERENCES aegis_web.contact_requests (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- The phases ticked for each job.
CREATE TABLE aegis_web.job_phases (
    job_id INT UNSIGNED NOT NULL,
    phase  ENUM('survey', 'trr', 'a55', 'cabling', 'splicing', 'installation') NOT NULL,
    PRIMARY KEY (job_id, phase),
    FOREIGN KEY (job_id) REFERENCES aegis_web.jobs (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE aegis_web.job_notes (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    job_id     INT UNSIGNED NOT NULL,
    body       TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (job_id, created_at),
    FOREIGN KEY (job_id) REFERENCES aegis_web.jobs (id) ON DELETE CASCADE
) ENGINE=InnoDB;

GRANT SELECT, INSERT, UPDATE, DELETE ON aegis_web.clients TO 'aegis_web'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON aegis_web.jobs TO 'aegis_web'@'localhost';
GRANT SELECT, INSERT, DELETE ON aegis_web.job_phases TO 'aegis_web'@'localhost';
GRANT SELECT, INSERT, DELETE ON aegis_web.job_notes TO 'aegis_web'@'localhost';
