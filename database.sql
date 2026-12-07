-- InaCare: Prenatal Checkup Scheduler
-- Database for Activity #3
-- Database name: it304_local

CREATE DATABASE IF NOT EXISTS it304_local;
USE it304_local;

-- Run these once when upgrading an existing database.
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS security_answer_1 VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS security_answer_2 VARCHAR(255) NULL;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS visits;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS midwife_schedules;
DROP TABLE IF EXISTS mothers;
DROP TABLE IF EXISTS midwives;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS barangays;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. BARANGAYS
CREATE TABLE barangays (
    barangay_id INT AUTO_INCREMENT PRIMARY KEY,
    barangay_name VARCHAR(100) NOT NULL UNIQUE
);

-- 2. USERS
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    security_answer_1 VARCHAR(255) NULL,
    security_answer_2 VARCHAR(255) NULL,
    role ENUM('mother','bhw','midwife','admin') NOT NULL,
    barangay_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (barangay_id)
        REFERENCES barangays(barangay_id)
        ON DELETE RESTRICT
);

-- 3. MOTHERS
CREATE TABLE mothers (
    mother_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    age INT NOT NULL,
    address VARCHAR(255) NOT NULL,
    barangay_id INT NOT NULL,
    contact_number VARCHAR(20) NOT NULL,
    expected_delivery_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE SET NULL,

    FOREIGN KEY (barangay_id)
        REFERENCES barangays(barangay_id)
        ON DELETE RESTRICT,

    CHECK (age BETWEEN 10 AND 60)
);

-- 4. MIDWIVES
CREATE TABLE midwives (
    midwife_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    barangay_id INT NOT NULL,

    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE,

    FOREIGN KEY (barangay_id)
        REFERENCES barangays(barangay_id)
        ON DELETE RESTRICT
);

-- 5. MIDWIFE SCHEDULES
CREATE TABLE midwife_schedules (
    schedule_id INT AUTO_INCREMENT PRIMARY KEY,
    midwife_id INT NOT NULL,
    barangay_id INT NOT NULL,
    schedule_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('available','unavailable')
        NOT NULL DEFAULT 'available',

    FOREIGN KEY (midwife_id)
        REFERENCES midwives(midwife_id)
        ON DELETE CASCADE,

    FOREIGN KEY (barangay_id)
        REFERENCES barangays(barangay_id)
        ON DELETE RESTRICT,

    UNIQUE (midwife_id, schedule_date, start_time),

    CHECK (end_time > start_time)
);

-- 6. APPOINTMENTS
CREATE TABLE appointments (
    appointment_id INT AUTO_INCREMENT PRIMARY KEY,
    mother_id INT NOT NULL,
    midwife_id INT NOT NULL,
    barangay_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    status ENUM(
        'pending',
        'confirmed',
        'completed',
        'cancelled',
        'missed'
    ) NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (mother_id)
        REFERENCES mothers(mother_id)
        ON DELETE RESTRICT,

    FOREIGN KEY (midwife_id)
        REFERENCES midwives(midwife_id)
        ON DELETE RESTRICT,

    FOREIGN KEY (barangay_id)
        REFERENCES barangays(barangay_id)
        ON DELETE RESTRICT,

    UNIQUE (midwife_id, appointment_date, appointment_time)
);

-- 7. VISITS
CREATE TABLE visits (
    visit_id INT AUTO_INCREMENT PRIMARY KEY,
    mother_id INT NOT NULL,
    appointment_id INT NULL,
    visit_date DATE NOT NULL,
    weight DECIMAL(5,2) NULL,
    blood_pressure VARCHAR(20) NULL,
    remarks TEXT NULL,
    status ENUM('completed','missed') NOT NULL DEFAULT 'completed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (mother_id)
        REFERENCES mothers(mother_id)
        ON DELETE RESTRICT,

    FOREIGN KEY (appointment_id)
        REFERENCES appointments(appointment_id)
        ON DELETE SET NULL,

    CHECK (weight IS NULL OR weight > 0)
);

-- SAMPLE DATA

-- Barangays
INSERT INTO barangays (barangay_id, barangay_name) VALUES
(1, 'Lanao'),
(2, 'Poblacion');

-- Demo user password hash:
-- This bcrypt hash is for the password "password"
-- Use password_verify() in PHP to check passwords.
INSERT INTO users
(user_id, full_name, username, password, security_answer_1, security_answer_2, role, barangay_id)
VALUES
(1, 'InaCare Administrator', 'admin',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 '$2y$12$RzJs9H3/VImVucOHP6IzrOjWk.PGSzr4JdGcJ5AGrQSqI/xQ6bPqq',
 '$2y$12$YzwUQl1ghX50w5Y4SbSu.Ofx14ebv1OvM.08o6v.Ec16Rg1Htd1vG',
 'admin', NULL),

(2, 'Maria Santos', 'maria',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 '$2y$12$RzJs9H3/VImVucOHP6IzrOjWk.PGSzr4JdGcJ5AGrQSqI/xQ6bPqq',
 '$2y$12$YzwUQl1ghX50w5Y4SbSu.Ofx14ebv1OvM.08o6v.Ec16Rg1Htd1vG',
 'mother', 1),

(3, 'Ana Reyes', 'ana',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 '$2y$12$RzJs9H3/VImVucOHP6IzrOjWk.PGSzr4JdGcJ5AGrQSqI/xQ6bPqq',
 '$2y$12$YzwUQl1ghX50w5Y4SbSu.Ofx14ebv1OvM.08o6v.Ec16Rg1Htd1vG',
 'mother', 1),

(4, 'Midwife Teresa', 'midwife1',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 '$2y$12$RzJs9H3/VImVucOHP6IzrOjWk.PGSzr4JdGcJ5AGrQSqI/xQ6bPqq',
 '$2y$12$YzwUQl1ghX50w5Y4SbSu.Ofx14ebv1OvM.08o6v.Ec16Rg1Htd1vG',
 'midwife', 1),

(5, 'BHW Linda', 'bhw1',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 '$2y$12$RzJs9H3/VImVucOHP6IzrOjWk.PGSzr4JdGcJ5AGrQSqI/xQ6bPqq',
 '$2y$12$YzwUQl1ghX50w5Y4SbSu.Ofx14ebv1OvM.08o6v.Ec16Rg1Htd1vG',
 'bhw', 1),

(6, 'Midwife Rosa', 'midwife2',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 '$2y$12$RzJs9H3/VImVucOHP6IzrOjWk.PGSzr4JdGcJ5AGrQSqI/xQ6bPqq',
 '$2y$12$YzwUQl1ghX50w5Y4SbSu.Ofx14ebv1OvM.08o6v.Ec16Rg1Htd1vG',
 'midwife', 2);

-- Mothers
INSERT INTO mothers
(mother_id, user_id, full_name, age, address, barangay_id,
 contact_number, expected_delivery_date)
VALUES
(1, 2, 'Maria Santos', 25, 'Zone 1, Lanao', 1,
 '09171234567', '2027-06-15'),

(2, 3, 'Ana Reyes', 22, 'Zone 2, Lanao', 1,
 '09181234567', '2027-07-20');

-- Midwives
INSERT INTO midwives
(midwife_id, user_id, full_name, barangay_id)
VALUES
(1, 4, 'Midwife Teresa', 1),
(2, 6, 'Midwife Rosa', 2);

-- Available schedules
INSERT INTO midwife_schedules
(schedule_id, midwife_id, barangay_id, schedule_date,
 start_time, end_time, status)
VALUES
(1, 1, 1, '2027-01-15', '08:00:00', '12:00:00', 'available'),
(2, 1, 1, '2027-01-16', '08:00:00', '12:00:00', 'available'),
(3, 2, 2, '2027-01-15', '08:00:00', '12:00:00', 'available');

-- PASS SAMPLE:
-- Mother 1 and Midwife 1 belong to Barangay 1.
-- Midwife 1 has an available schedule on this date.
INSERT INTO appointments
(appointment_id, mother_id, midwife_id, barangay_id,
 appointment_date, appointment_time, status)
VALUES
(1, 1, 1, 1, '2027-01-15', '08:30:00', 'confirmed');

-- FAIL TESTS TO PERFORM THROUGH PHP / POSTMAN:
-- 1. Mother 1 booking Midwife 2 (different barangay).
-- 2. Booking a date in the past.
-- 3. Booking a time outside the midwife's schedule.
-- 4. Booking Midwife 1 at 08:30 on 2027-01-15 again.
-- 5. Recording a prenatal visit with a future visit_date.

-- Sample completed visit
INSERT INTO visits
(visit_id, mother_id, appointment_id, visit_date,
 weight, blood_pressure, remarks, status)
VALUES
(1, 1, 1, '2027-01-15', 55.50, '110/70',
 'Sample prenatal checkup record', 'completed');