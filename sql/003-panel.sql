-- Adds the private panel to a database that already exists (14/12/2026).
-- A new database only needs schema.sql.
--
-- Run it once in Workbench, as root. It deletes nothing and the password does not change.

CREATE TABLE aegis_web.login_attempts (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ip         VARCHAR(45) NOT NULL, -- 45: the longest IPv6 address
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (ip, created_at)
);

GRANT UPDATE (status), DELETE ON aegis_web.contact_requests TO 'aegis_web'@'localhost';
GRANT SELECT, INSERT, DELETE ON aegis_web.login_attempts TO 'aegis_web'@'localhost';
