-- Adds the limit of the contact form to a database that already exists (16/12/2026).
-- A new database only needs schema.sql.
--
-- Run it once in Workbench, as root. It deletes nothing and the password does not change.

-- Messages sent through the form, to limit how many one connection can send.
CREATE TABLE aegis_web.form_attempts (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ip         VARCHAR(45) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (ip, created_at)
);

GRANT SELECT, INSERT, DELETE ON aegis_web.form_attempts TO 'aegis_web'@'localhost';
