-- =====================================================================
--  HEALTH ADMINISTRATION SYSTEM  -  database.sql   (the ONLY SQL file)
--  Course : CSE2301 Database Management Systems - Team Assignment
--  System : Hospital Management System (doctor appointments, prescriptions, billing)
--
--  HOW TO USE (XAMPP)
--    1. Start Apache + MySQL in the XAMPP Control Panel.
--    2. phpMyAdmin -> Import -> choose this file -> Go.
--       (creates database `health_admin`, 6 tables, sample data and one view)
--    3. config.php in the project folder already points to this database.
--    Importing this file again RESETS everything back to the original data.
--
--  FILE LAYOUT
--    PART 1  Database + tables (DDL, constraints)              -> Task 3
--    PART 2  Sample data (every table has 5+ rows)             -> Task 4
--    PART 3  Required SQL queries A-I                          -> Task 5 / 7
--    PART 4  Design notes: keys, relationships, 3NF check      -> Task 2 / 6
-- =====================================================================

SET NAMES utf8mb4;
DROP DATABASE IF EXISTS health_admin;
CREATE DATABASE health_admin CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE health_admin;

-- ============================ PART 1 : TABLES ========================

-- Login accounts for all three kinds of user
CREATE TABLE users (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    username  VARCHAR(50)  NOT NULL UNIQUE,                 -- candidate key
    password  VARCHAR(255) NOT NULL,                        -- bcrypt hash, never plain text
    role      ENUM('admin','doctor','patient') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE doctors (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    user_id        INT NOT NULL UNIQUE,                     -- 1 account <-> 1 doctor
    name           VARCHAR(100) NOT NULL,
    specialty      VARCHAR(100) NOT NULL,
    permanent_bill DECIMAL(10,2) NOT NULL DEFAULT 50.00 CHECK (permanent_bill > 0),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE patients (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    user_id  INT NOT NULL UNIQUE,                           -- 1 account <-> 1 patient
    name     VARCHAR(100) NOT NULL,
    dob      DATE NOT NULL,
    phone    VARCHAR(20) NULL UNIQUE,                       -- optional (NULL allowed), unique if given
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE appointments (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    patient_id        INT NOT NULL,
    doctor_id         INT NOT NULL,
    appointment_date  DATETIME NOT NULL,
    status            ENUM('pending','accepted','cancelled') NOT NULL DEFAULT 'pending',
    UNIQUE (doctor_id, appointment_date),                   -- a doctor cannot be double-booked
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id)  REFERENCES doctors(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE prescriptions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id  INT NOT NULL,
    medication      VARCHAR(255) NOT NULL,
    dosage          VARCHAR(255) NOT NULL,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE bills (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id  INT NOT NULL UNIQUE,                    -- at most one bill per appointment
    amount          DECIMAL(10,2) NOT NULL CHECK (amount > 0),
    status          ENUM('pending','paid') NOT NULL DEFAULT 'pending',
    paid_at         DATETIME NULL,                          -- NULL until the bill is paid
    CHECK ((status = 'paid') = (paid_at IS NOT NULL)),      -- paid <=> has a payment time
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ========================= PART 2 : SAMPLE DATA ======================
-- Logins: admin/admin123 ; every doctor and patient: pass123
INSERT INTO users (id,username,password,role) VALUES
(1,'admin','$2y$10$4T55u9aTd9OCVbkzFukEIeTpdu1EhYyxlLgi4VbatPTTwunqoxjky','admin'),
(2,'dr_rahman','$2y$10$lee6EzzoBhtGFjrWqqBuq.VrsmTfQHHZHliIi2LQhoLMAEy2OuYSW','doctor'),
(3,'dr_sultana','$2y$10$lee6EzzoBhtGFjrWqqBuq.VrsmTfQHHZHliIi2LQhoLMAEy2OuYSW','doctor'),
(4,'dr_karim','$2y$10$lee6EzzoBhtGFjrWqqBuq.VrsmTfQHHZHliIi2LQhoLMAEy2OuYSW','doctor'),
(5,'dr_ahmed','$2y$10$lee6EzzoBhtGFjrWqqBuq.VrsmTfQHHZHliIi2LQhoLMAEy2OuYSW','doctor'),
(6,'dr_nasrin','$2y$10$lee6EzzoBhtGFjrWqqBuq.VrsmTfQHHZHliIi2LQhoLMAEy2OuYSW','doctor'),
(7,'tanvir','$2y$10$lee6EzzoBhtGFjrWqqBuq.VrsmTfQHHZHliIi2LQhoLMAEy2OuYSW','patient'),
(8,'nusrat','$2y$10$lee6EzzoBhtGFjrWqqBuq.VrsmTfQHHZHliIi2LQhoLMAEy2OuYSW','patient'),
(9,'sabbir','$2y$10$lee6EzzoBhtGFjrWqqBuq.VrsmTfQHHZHliIi2LQhoLMAEy2OuYSW','patient'),
(10,'mim','$2y$10$lee6EzzoBhtGFjrWqqBuq.VrsmTfQHHZHliIi2LQhoLMAEy2OuYSW','patient'),
(11,'arif','$2y$10$lee6EzzoBhtGFjrWqqBuq.VrsmTfQHHZHliIi2LQhoLMAEy2OuYSW','patient'),
(12,'farhana','$2y$10$lee6EzzoBhtGFjrWqqBuq.VrsmTfQHHZHliIi2LQhoLMAEy2OuYSW','patient'),
(13,'rakib','$2y$10$lee6EzzoBhtGFjrWqqBuq.VrsmTfQHHZHliIi2LQhoLMAEy2OuYSW','patient');

INSERT INTO doctors (id,user_id,name,specialty,permanent_bill) VALUES
(1,2,'Dr. Anisur Rahman','Cardiology',1200),
(2,3,'Dr. Farzana Sultana','Dermatology',800),
(3,4,'Dr. Rezaul Karim','Medicine',600),
(4,5,'Dr. Sharmin Ahmed','Pediatrics',700),
(5,6,'Dr. Nasrin Akter','Cardiology',1000);

INSERT INTO patients (id,user_id,name,dob,phone) VALUES
(1,7,'Tanvir Hasan','1998-03-14','01710000001'),
(2,8,'Nusrat Jahan','2001-07-22','01810000002'),
(3,9,'Sabbir Hossain','1989-11-05',NULL),
(4,10,'Mim Chowdhury','2015-01-30','01910000004'),
(5,11,'Arif Mahmud','1975-09-18',NULL),
(6,12,'Farhana Islam','1995-05-09','01610000006'),
(7,13,'Rakib Uddin','1968-12-01','01510000007');

INSERT INTO appointments (id,patient_id,doctor_id,appointment_date,status) VALUES
(1,1,1,'2026-11-02 10:00','accepted'),
(2,2,2,'2026-11-05 11:30','accepted'),
(3,3,3,'2026-11-09 09:00','accepted'),
(4,5,1,'2026-11-12 16:00','accepted'),
(5,4,4,'2026-11-15 10:30','accepted'),
(6,1,3,'2026-11-20 12:00','accepted'),
(7,7,1,'2026-11-25 17:00','accepted'),
(8,6,2,'2026-12-01 15:00','accepted'),
(9,2,3,'2026-12-10 09:30','pending'),
(10,5,5,'2026-12-11 18:00','pending'),
(11,3,4,'2026-12-12 10:00','cancelled'),
(12,1,1,'2026-12-14 11:00','pending');

INSERT INTO prescriptions (appointment_id,medication,dosage) VALUES
(1,'Aspirin 75 mg','1 tablet daily'),
(1,'Atorvastatin 10 mg','1 tablet at night'),
(2,'Cetirizine 10 mg','1 tablet at night'),
(3,'Paracetamol 500 mg','1 tablet 3 times daily'),
(4,'Amlodipine 5 mg','1 tablet daily'),
(5,'Zinc syrup','5 ml twice daily'),
(6,'Omeprazole 20 mg','1 capsule before breakfast');

INSERT INTO bills (appointment_id,amount,status,paid_at) VALUES
(1,1200,'paid','2026-11-02 10:45'),
(2,800,'paid','2026-11-05 12:10'),
(3,600,'pending',NULL),
(4,1200,'paid','2026-11-12 16:40'),
(5,700,'pending',NULL),
(6,600,'paid','2026-11-20 12:30'),
(7,1200,'pending',NULL),
(8,800,'pending',NULL);


-- ====================== PART 3 : REQUIRED SQL TASKS ==================
-- Queries A-F and H are read-only, so they are LIVE (they run on import and
-- never change the data). Tasks G and I change data, so they are inside
-- /* ... */ comment blocks: copy ONE block at a time into the phpMyAdmin
-- SQL tab (without the /* and */ lines) and run it.
-- For every task, screenshot: (1) the query + result, (2) the tables listed
-- under "VERIFY WITH".
-- ---------------------------------------------------------------------

-- ---------- A. Basic Retrieval (SELECT-FROM-WHERE, 2 conditions, ORDER BY)
-- Question: which unpaid bills are 700 or more, largest first?
-- VERIFY WITH: SELECT * FROM bills;
SELECT id, appointment_id, amount, status
FROM bills
WHERE status = 'pending' AND amount >= 700
ORDER BY amount DESC, id;
-- Expected: bill 7 (1200), bill 8 (800), bill 5 (700)

-- ---------- B. JOIN (appointments + patients + doctors)
-- Question: list every accepted appointment with patient and doctor names.
-- VERIFY WITH: SELECT * FROM appointments; SELECT * FROM patients; SELECT * FROM doctors;
SELECT a.id, p.name AS patient, d.name AS doctor, d.specialty, a.appointment_date
FROM appointments a
JOIN patients p ON a.patient_id = p.id
JOIN doctors  d ON a.doctor_id  = d.id
WHERE a.status = 'accepted'
ORDER BY a.appointment_date;
-- Expected: 8 rows (appointments 1-8)

-- ---------- C. Aggregate (COUNT, SUM, AVG with GROUP BY)
-- Question: how many bills has each doctor issued, total and average amount?
-- VERIFY WITH: SELECT * FROM bills; SELECT * FROM appointments; SELECT * FROM doctors;
SELECT d.name AS doctor,
       COUNT(b.id)  AS total_bills,
       SUM(b.amount) AS total_billed,
       AVG(b.amount) AS average_bill
FROM doctors d
JOIN appointments a ON a.doctor_id = d.id
JOIN bills b        ON b.appointment_id = a.id
GROUP BY d.id, d.name
ORDER BY total_billed DESC;
-- Expected: Dr. Anisur Rahman 3 bills / 3600 ; Dr. Farzana Sultana 2 / 1600 ;
--           Dr. Rezaul Karim 2 / 1200 ; Dr. Sharmin Ahmed 1 / 700

-- ---------- D. GROUP BY + HAVING
-- Question: which patients have booked more than one appointment?
-- VERIFY WITH: SELECT * FROM appointments; SELECT * FROM patients;
SELECT p.name, COUNT(*) AS appointment_count
FROM patients p
JOIN appointments a ON a.patient_id = p.id
GROUP BY p.id, p.name
HAVING COUNT(*) > 1
ORDER BY appointment_count DESC, p.name;
-- Expected: Tanvir Hasan 3, then Arif Mahmud 2, Nusrat Jahan 2, Sabbir Hossain 2

-- ---------- E. Nested query / EXISTS
-- E1 (EXISTS): which patients still have at least one unpaid bill?
-- VERIFY WITH: SELECT * FROM patients; SELECT * FROM appointments; SELECT * FROM bills;
SELECT p.id, p.name, p.phone
FROM patients p
WHERE EXISTS (
    SELECT 1
    FROM appointments a
    JOIN bills b ON b.appointment_id = a.id
    WHERE a.patient_id = p.id AND b.status = 'pending'
)
ORDER BY p.id;
-- Expected: Sabbir (id 3), Mim (4), Farhana (6), Rakib (7)

-- E2 (scalar subquery): which bills are above the average bill amount?
-- VERIFY WITH: SELECT * FROM bills;
SELECT id, appointment_id, amount, status
FROM bills
WHERE amount > (SELECT AVG(amount) FROM bills)
ORDER BY amount DESC, id;
-- Expected: bills 7, 1, 4 (1200 each); the average bill is 887.50

-- ---------- F. NULL handling
-- F1: which patients have no phone number on record?
-- VERIFY WITH: SELECT * FROM patients;
SELECT id, name, dob, phone
FROM patients
WHERE phone IS NULL;
-- Expected: Sabbir Hossain, Arif Mahmud

-- F2: which bills have already been paid (payment time is NOT NULL)?
-- VERIFY WITH: SELECT * FROM bills;
SELECT id, appointment_id, amount, paid_at
FROM bills
WHERE paid_at IS NOT NULL
ORDER BY paid_at;
-- Expected: bills 1, 2, 4, 6

-- ---------- G. Data modification (UPDATE + DELETE)  -- run manually
/*
-- G1 UPDATE: patient pays bill 3 at the counter.
SELECT * FROM bills WHERE id = 3;                 -- BEFORE: pending, paid_at NULL
UPDATE bills
SET status = 'paid', paid_at = '2026-12-08 10:00:00'
WHERE id = 3 AND status = 'pending';
SELECT * FROM bills WHERE id = 3;                 -- AFTER : paid, paid_at set

-- G2 DELETE: remove the cancelled appointment 11 (it has no bill or prescription).
SELECT * FROM appointments;                       -- BEFORE: 12 rows
DELETE FROM appointments
WHERE id = 11 AND status = 'cancelled';
SELECT * FROM appointments;                       -- AFTER : 11 rows, id 11 gone
*/

-- ---------- H. View
-- A reusable bill report that hides the 4-table join.
-- VERIFY WITH: SELECT * FROM bills; SELECT * FROM appointments; SELECT * FROM patients; SELECT * FROM doctors;
CREATE OR REPLACE VIEW patient_bill_summary AS
SELECT b.id AS bill_id, p.name AS patient, d.name AS doctor, b.amount, b.status
FROM bills b
JOIN appointments a ON b.appointment_id = a.id
JOIN patients p     ON a.patient_id = p.id
JOIN doctors d      ON a.doctor_id  = d.id;

SELECT * FROM patient_bill_summary
WHERE status = 'pending'
ORDER BY bill_id;
-- Expected: bills 3, 5, 7, 8 with patient and doctor names

-- ---------- I. Transactions  -- run manually, each block as ONE batch
/*
-- I1 COMMIT: accept a pending appointment AND issue its bill together.
-- Both steps must succeed together, otherwise a patient could be accepted without a bill.
SELECT * FROM appointments WHERE id = 9;          -- BEFORE: pending
SELECT * FROM bills WHERE appointment_id = 9;     -- BEFORE: no row
START TRANSACTION;
UPDATE appointments SET status = 'accepted' WHERE id = 9 AND status = 'pending';
INSERT INTO bills (appointment_id, amount)
    SELECT a.id, d.permanent_bill
    FROM appointments a JOIN doctors d ON a.doctor_id = d.id
    WHERE a.id = 9;
COMMIT;
SELECT * FROM appointments WHERE id = 9;         -- AFTER: accepted
SELECT * FROM bills WHERE appointment_id = 9;    -- AFTER: new pending bill of 600

-- I2 ROLLBACK: a mistaken bulk update is undone.
-- The WHERE clause forgot "AND status = 'pending'", so it would cancel doctor 1's
-- accepted appointments too. ROLLBACK restores everything.
SELECT id, doctor_id, status FROM appointments WHERE doctor_id = 1;   -- BEFORE
START TRANSACTION;
UPDATE appointments SET status = 'cancelled' WHERE doctor_id = 1;
SELECT id, doctor_id, status FROM appointments WHERE doctor_id = 1;   -- all cancelled (temporary)
ROLLBACK;
SELECT id, doctor_id, status FROM appointments WHERE doctor_id = 1;   -- AFTER: back to original
*/

-- ===================== PART 4 : DESIGN NOTES (Tasks 2 & 6) ============
-- RELATIONSHIPS (cardinality)
--   users 1 --- 0..1 doctors          (doctors.user_id  UNIQUE FK -> users.id)
--   users 1 --- 0..1 patients         (patients.user_id UNIQUE FK -> users.id)
--   patients 1 --- 0..N appointments  (appointments.patient_id FK)
--   doctors  1 --- 0..N appointments  (appointments.doctor_id  FK)
--   appointments 1 --- 0..N prescriptions (prescriptions.appointment_id FK)
--   appointments 1 --- 0..1 bills     (bills.appointment_id UNIQUE FK)
--   patients and doctors are in a many-to-many relationship; the
--   `appointments` table is the junction (associative) table between them.
--
-- KEYS
--   Primary keys : id in every table.
--   Candidate keys (besides id): users.username ; doctors.user_id ; patients.user_id ;
--                  patients.phone (when not NULL) ; bills.appointment_id ;
--                  appointments (doctor_id, appointment_date) - composite.
--
-- FUNCTIONAL DEPENDENCIES  (relation chosen: appointments)
--   id -> patient_id, doctor_id, appointment_date, status
--   (doctor_id, appointment_date) -> id, patient_id, status
--   Every determinant is a candidate key and there are no non-key attributes that
--   depend on other non-key attributes, so there is no partial or transitive
--   dependency  =>  appointments is in 1NF, 2NF, 3NF (and BCNF).
--
--   bills: id -> appointment_id, amount, status, paid_at ; appointment_id -> id, ...
--   `amount` is a SNAPSHOT of doctors.permanent_bill taken when the bill is issued,
--   so old bills stay correct if a doctor's fee changes later. It depends on the bill,
--   not on the doctor alone, therefore bills is also in 3NF.
--
--   Example of what would break 3NF (and why the design avoids it):
--     appointments_bad(id, patient_id, patient_name, patient_dob, doctor_id, doctor_name, ...)
--     has patient_id -> patient_name, patient_dob and doctor_id -> doctor_name
--     (transitive dependencies). Decomposition = separate patients and doctors tables,
--     which is exactly what this schema does.
