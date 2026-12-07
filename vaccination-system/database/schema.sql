-- =============================================================
--  Vaccination Management System - MySQL / MariaDB Schema
--  Import via phpMyAdmin OR open /database/install.php once.
--  Every table keeps creation timestamps for audit reporting.
-- =============================================================

SET NAMES utf8mb4;

-- -------------------------------------------------------------
-- Users: single table for the three roles (admin / parent / hospital)
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    role        ENUM('admin','parent','hospital') NOT NULL,
    name        VARCHAR(120) NOT NULL,
    email       VARCHAR(160) NOT NULL,
    password    VARCHAR(255) NOT NULL,          -- bcrypt hash
    phone       VARCHAR(30)  DEFAULT NULL,
    address     VARCHAR(255) DEFAULT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------------
-- Hospitals: profile rows linked 1:1 to a hospital user account
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS hospitals (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED DEFAULT NULL,
    name        VARCHAR(140) NOT NULL,
    address     VARCHAR(255) NOT NULL,
    location    VARCHAR(140) NOT NULL,          -- city / area
    phone       VARCHAR(30)  NOT NULL,
    email       VARCHAR(160) DEFAULT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_hospitals_user (user_id),
    CONSTRAINT fk_hospitals_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------------
-- Children: registered by parents, holds the vaccination subject
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS children (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    parent_id    INT UNSIGNED NOT NULL,
    name         VARCHAR(120) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender       ENUM('Male','Female','Other') NOT NULL DEFAULT 'Male',
    birth_weight VARCHAR(20) DEFAULT NULL,
    address      VARCHAR(255) DEFAULT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_children_parent (parent_id),
    CONSTRAINT fk_children_parent FOREIGN KEY (parent_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------------
-- Vaccines: catalogue controlled by the admin (available / unavailable)
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS vaccines (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name           VARCHAR(120) NOT NULL,
    description    VARCHAR(255) DEFAULT NULL,
    min_age_months INT UNSIGNED NOT NULL DEFAULT 0,
    max_age_months INT UNSIGNED NOT NULL DEFAULT 120,
    doses_required TINYINT UNSIGNED NOT NULL DEFAULT 1,
    available      TINYINT(1) NOT NULL DEFAULT 1,   -- 1 = available, 0 = unavailable
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_vaccines_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------------
-- Vaccination records: one row per scheduled / given dose
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS vaccination_records (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    child_id       INT UNSIGNED NOT NULL,
    vaccine_id     INT UNSIGNED NOT NULL,
    hospital_id    INT UNSIGNED DEFAULT NULL,
    dose_no        TINYINT UNSIGNED NOT NULL DEFAULT 1,
    scheduled_date DATE NOT NULL,
    given_date     DATE DEFAULT NULL,
    status         ENUM('scheduled','vaccinated','missed','cancelled')
                   NOT NULL DEFAULT 'scheduled',
    notes          VARCHAR(255) DEFAULT NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_vr_child (child_id),
    KEY idx_vr_vaccine (vaccine_id),
    KEY idx_vr_schedule (scheduled_date),
    CONSTRAINT fk_vr_child   FOREIGN KEY (child_id)   REFERENCES children (id) ON DELETE CASCADE,
    CONSTRAINT fk_vr_vaccine FOREIGN KEY (vaccine_id) REFERENCES vaccines (id) ON DELETE CASCADE,
    CONSTRAINT fk_vr_hosp    FOREIGN KEY (hospital_id) REFERENCES hospitals (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------------
-- Appointment requests: parent books a hospital -> admin approves
--   pending  : waiting for admin decision
--   approved : confirmed, visible to the hospital
--   rejected / cancelled : closed without vaccination
--   completed : hospital marked the dose as vaccinated
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS appointment_requests (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    parent_id      INT UNSIGNED NOT NULL,
    child_id       INT UNSIGNED NOT NULL,
    vaccine_id     INT UNSIGNED NOT NULL,
    hospital_id    INT UNSIGNED NOT NULL,
    preferred_date DATE NOT NULL,
    message        VARCHAR(255) DEFAULT NULL,
    status         ENUM('pending','approved','rejected','cancelled','completed')
                   NOT NULL DEFAULT 'pending',
    admin_remark   VARCHAR(255) DEFAULT NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decided_at     TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_ar_parent (parent_id),
    KEY idx_ar_hospital (hospital_id),
    KEY idx_ar_status (status),
    CONSTRAINT fk_ar_parent   FOREIGN KEY (parent_id)   REFERENCES users (id)      ON DELETE CASCADE,
    CONSTRAINT fk_ar_child    FOREIGN KEY (child_id)    REFERENCES children (id)   ON DELETE CASCADE,
    CONSTRAINT fk_ar_vaccine  FOREIGN KEY (vaccine_id)  REFERENCES vaccines (id)   ON DELETE CASCADE,
    CONSTRAINT fk_ar_hospital FOREIGN KEY (hospital_id) REFERENCES hospitals (id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
