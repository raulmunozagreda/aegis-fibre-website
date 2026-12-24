-- Creates the database of the site and its user, from scratch. Run it once in MySQL
-- Workbench, connected as root: File > Open SQL Script, and the lightning button.
--
-- It deletes nothing: if the database already exists, it stops with an error.

CREATE DATABASE aegis_web CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE aegis_web.contact_requests (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company             VARCHAR(100) NOT NULL,
    name                VARCHAR(100) NOT NULL,
    phone               VARCHAR(20)  NOT NULL, -- text: it holds + and leading zeros
    email               VARCHAR(255) NOT NULL,
    service             ENUM('ducts', 'cabling', 'installs', 'several') NOT NULL,
    message             TEXT NULL,
    language            ENUM('en', 'es') NOT NULL,
    status              ENUM('new', 'contacted', 'closed') NOT NULL DEFAULT 'new',
    privacy_accepted_at DATETIME NOT NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Wrong passwords of the panel, to block whoever keeps trying.
CREATE TABLE aegis_web.login_attempts (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ip         VARCHAR(45) NOT NULL, -- 45: the longest IPv6 address
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (ip, created_at)
);

-- Messages sent through the form, to limit how many one connection can send.
CREATE TABLE aegis_web.form_attempts (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ip         VARCHAR(45) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (ip, created_at)
);

CREATE TABLE aegis_web.clients (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company      VARCHAR(100) NOT NULL,
    contact_name VARCHAR(100) NULL,
    phone        VARCHAR(20)  NULL,
    email        VARCHAR(255) NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (company)
);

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
);

-- The phases ticked for each job.
CREATE TABLE aegis_web.job_phases (
    job_id INT UNSIGNED NOT NULL,
    phase  ENUM('survey', 'trr', 'a55', 'cabling', 'splicing', 'installation') NOT NULL,
    PRIMARY KEY (job_id, phase),
    FOREIGN KEY (job_id) REFERENCES aegis_web.jobs (id) ON DELETE CASCADE
);

CREATE TABLE aegis_web.job_notes (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    job_id     INT UNSIGNED NOT NULL,
    body       TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (job_id, created_at),
    FOREIGN KEY (job_id) REFERENCES aegis_web.jobs (id) ON DELETE CASCADE
);

-- The user of the site. It can only do what the form and the panel need: in a message it can
-- change the status and nothing else.
CREATE USER 'aegis_web'@'localhost' IDENTIFIED BY RANDOM PASSWORD;
GRANT SELECT, INSERT, UPDATE (status), DELETE ON aegis_web.contact_requests TO 'aegis_web'@'localhost';
GRANT SELECT, INSERT, DELETE ON aegis_web.login_attempts TO 'aegis_web'@'localhost';
GRANT SELECT, INSERT, DELETE ON aegis_web.form_attempts TO 'aegis_web'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON aegis_web.clients TO 'aegis_web'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON aegis_web.jobs TO 'aegis_web'@'localhost';
GRANT SELECT, INSERT, DELETE ON aegis_web.job_phases TO 'aegis_web'@'localhost';
GRANT SELECT, INSERT, DELETE ON aegis_web.job_notes TO 'aegis_web'@'localhost';

-- The result of CREATE USER shows a "generated password" column. It is shown only once:
-- copy it to config/config.php. If it gets lost, this makes a new one:
--   ALTER USER 'aegis_web'@'localhost' IDENTIFIED BY RANDOM PASSWORD;
