-- CampusPulse schema for MySQL / MariaDB (XAMPP)
-- Run setup.php once to create the database, tables, and demo data.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS admins (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(40) NOT NULL UNIQUE,
    email         VARCHAR(120) NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('super_admin', 'admin') NOT NULL DEFAULT 'admin',
    status        ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'approved',
    request_note  TEXT NULL,
    reviewed_by   INT UNSIGNED NULL,
    reviewed_at   TIMESTAMP NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS events (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(120) NOT NULL,
    description TEXT NOT NULL,
    event_date  DATE NOT NULL,
    start_time  TIME NOT NULL,
    end_time    TIME NULL,
    location    VARCHAR(160) NOT NULL,
    category    VARCHAR(40) NOT NULL DEFAULT 'Campus',
    capacity    INT UNSIGNED NOT NULL,
    cover_image VARCHAR(255) NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_events_date (event_date, start_time),
    CONSTRAINT chk_events_capacity CHECK (capacity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS registrations (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id      INT UNSIGNED NOT NULL,
    name          VARCHAR(80) NOT NULL,
    email         VARCHAR(120) NOT NULL,
    phone         VARCHAR(24) NOT NULL,
    ticket_code   VARCHAR(24) NOT NULL UNIQUE,
    status        ENUM('registered', 'cancelled') NOT NULL DEFAULT 'registered',
    registered_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cancelled_at  TIMESTAMP NULL,
    active_email  VARCHAR(120) GENERATED ALWAYS AS (
        CASE WHEN status = 'registered' THEN email ELSE NULL END
    ) STORED,
    CONSTRAINT fk_registrations_event
        FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    UNIQUE KEY uq_active_registration (event_id, active_email),
    INDEX idx_registrations_event (event_id, status),
    INDEX idx_registrations_email (email, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
