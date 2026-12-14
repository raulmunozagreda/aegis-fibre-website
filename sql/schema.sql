-- Creates the database of the site and its user. Run it once in MySQL Workbench,
-- connected as root: File > Open SQL Script, and the lightning button.
--
-- It deletes nothing: if the database already exists, it stops with an error.

CREATE DATABASE aegis_web CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE aegis_web.quote_requests (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name                VARCHAR(100) NOT NULL,
    phone               VARCHAR(20)  NOT NULL, -- text: it holds + and leading zeros
    email               VARCHAR(255) NULL,
    service             ENUM('home', 'business', 'street') NOT NULL,
    location            VARCHAR(100) NOT NULL,
    message             TEXT NULL,
    language            ENUM('en', 'es') NOT NULL,
    status              ENUM('new', 'contacted', 'closed') NOT NULL DEFAULT 'new',
    privacy_accepted_at DATETIME NOT NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- The user of the site. It can read and add requests, but not change or delete them.
CREATE USER 'aegis_web'@'localhost' IDENTIFIED BY RANDOM PASSWORD;
GRANT SELECT, INSERT ON aegis_web.quote_requests TO 'aegis_web'@'localhost';

-- The result of CREATE USER shows a "generated password" column. It is shown only once:
-- copy it to config/config.php. If it gets lost, this makes a new one:
--   ALTER USER 'aegis_web'@'localhost' IDENTIFIED BY RANDOM PASSWORD;
