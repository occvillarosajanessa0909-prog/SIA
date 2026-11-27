-- ============================================================
-- BalikAral Cards: Spaced Repetition Flashcards   database.sql (Activity #3)
-- Developer: Janessa Villarosa (BSIT-3C)
-- Safe to import more than once in phpMyAdmin.
-- Use YOUR OWN database name and put the same name in api/_db.php
-- ============================================================

CREATE DATABASE IF NOT EXISTS balikaral_cards
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE balikaral_cards;

SET FOREIGN_KEY_CHECKS = 0;
-- tables of this version
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS cards;
DROP TABLE IF EXISTS sets;
-- tables of older versions (so versions never mix)
DROP TABLE IF EXISTS study_logs;
DROP TABLE IF EXISTS flashcards;
DROP TABLE IF EXISTS subjects;
DROP TABLE IF EXISTS deck_reports;
DROP TABLE IF EXISTS decks;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------- 1. users (login) ----------
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(40)  NOT NULL UNIQUE,
  full_name     VARCHAR(80)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('student','teacher') NOT NULL DEFAULT 'student',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- 2. sets (a lesson or exam reviewer) ----------
CREATE TABLE sets (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  owner_id       INT UNSIGNED NOT NULL,
  title          VARCHAR(100) NOT NULL,
  exam_date      DATE NULL,
  kind           ENUM('personal','class') NOT NULL DEFAULT 'personal',
  status         ENUM('active','archived') NOT NULL DEFAULT 'active',
  copied_from_id INT UNSIGNED NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_id)       REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (copied_from_id) REFERENCES sets(id)  ON DELETE SET NULL,
  INDEX idx_sets_owner (owner_id),
  INDEX idx_sets_kind (kind)
) ENGINE=InnoDB;

-- ---------- 3. cards (front and back, with stage 0 to 5) ----------
CREATE TABLE cards (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  set_id           INT UNSIGNED NOT NULL,
  front            VARCHAR(500)  NOT NULL,
  back             VARCHAR(1000) NOT NULL,
  stage            TINYINT UNSIGNED NOT NULL DEFAULT 0,
  times_reviewed   INT UNSIGNED NOT NULL DEFAULT 0,
  next_review_date DATE NOT NULL,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (set_id) REFERENCES sets(id) ON DELETE CASCADE,
  CHECK (stage BETWEEN 0 AND 5),
  INDEX idx_cards_due (set_id, next_review_date)
) ENGINE=InnoDB;

-- ---------- 4. reviews (one row per answered card) ----------
CREATE TABLE reviews (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  card_id           INT UNSIGNED NOT NULL,
  student_id        INT UNSIGNED NOT NULL,
  answer            ENUM('forgot','shaky','sure') NOT NULL,
  was_new           TINYINT(1) NOT NULL DEFAULT 0,
  from_stage        TINYINT UNSIGNED NOT NULL,
  to_stage          TINYINT UNSIGNED NOT NULL,
  previous_due_date DATE NOT NULL,
  next_review_date  DATE NOT NULL,
  reviewed_on       DATE NOT NULL,
  reviewed_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (card_id)    REFERENCES cards(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_reviews_student_day (student_id, reviewed_on),
  INDEX idx_reviews_card (card_id)
) ENGINE=InnoDB;

-- ============================================================
-- SAMPLE DATA (demo only; the live site is public)
-- Demo logins:  teacher1 / teacher@123
--               student1, student2, student3 / student@123
-- Passwords are bcrypt hashes made by PHP's password_hash().
-- Stage gaps: 0 = 1 day, 1 = 2, 2 = 4, 3 = 7, 4 = 14, 5 = 30 days
-- (never later than the set's exam date)
-- ============================================================
INSERT INTO users (id, username, full_name, password_hash, role) VALUES
 (1, 'teacher1', 'Prof. Liza Mendoza', '$2y$10$wQuE3g3BeivpcHHXqXXJ/ej7buA1vZRhIkKSczDTNGsWF5SdGmNk2', 'teacher'),
 (2, 'student1', 'Janessa Villarosa',  '$2y$10$wQuE3g3BeivpcHHXqXXJ/ej7buA1vZRhIkKSczDTNGsWF5SdGmNk2', 'student'),
 (3, 'student2', 'Mark Dela Cruz',     '$2y$10$wQuE3g3BeivpcHHXqXXJ/ej7buA1vZRhIkKSczDTNGsWF5SdGmNk2', 'student'),
 (4, 'student3', 'Ana Reyes',          '$2y$10$wQuE3g3BeivpcHHXqXXJ/ej7buA1vZRhIkKSczDTNGsWF5SdGmNk2', 'student');

-- Sets
-- 1,2 class sets (teacher)   PASS: a student may add a copy. FAIL: a student editing them gets 403
-- 3 student1, exam in 3 days PASS: schedule is CAPPED at the exam date
-- 4 student2, no exam date   FAIL for student1: viewing it gets 403
-- 5 student1, archived       its due card is NOT shown on the study page
-- 6 student3, 12 new cards   daily limit test: the 11th new card in one day gets 409
INSERT INTO sets (id, owner_id, title, exam_date, kind, status) VALUES
 (1, 1, 'Nursing Fundamentals (Class Set)',        CURDATE() + INTERVAL 30 DAY, 'class',    'active'),
 (2, 1, 'Professional Education (Class Set)',       CURDATE() + INTERVAL 7 DAY,  'class',    'active'),
 (3, 2, 'My Pharmacology Notes',                    CURDATE() + INTERVAL 3 DAY,  'personal', 'active'),
 (4, 3, 'My Criminology Terms',                     NULL,                        'personal', 'active'),
 (5, 2, 'Old Biology Notes',                        NULL,                        'personal', 'archived'),
 (6, 4, 'LET Vocabulary',                           CURDATE() + INTERVAL 14 DAY, 'personal', 'active');

-- Cards
-- next_review_date <= today => DUE (shown on the study page)
-- next_review_date  > today => NOT DUE (hidden; answering it gives 409)
-- times_reviewed = 0        => NEW card (counts toward the 10-new-cards-per-day limit)
INSERT INTO cards (id, set_id, front, back, stage, times_reviewed, next_review_date) VALUES
 (1, 1, 'Normal adult heart rate?',            '60 to 100 beats per minute',   0, 0, CURDATE()),
 (2, 1, 'Normal adult respiratory rate?',      '12 to 20 breaths per minute',  0, 0, CURDATE()),
 (3, 1, 'Normal blood pressure?',              '120/80 mmHg',                  0, 0, CURDATE()),
 (4, 2, 'What does LET stand for?',            'Licensure Examination for Teachers', 0, 0, CURDATE()),
 (5, 3, 'Antidote for paracetamol overdose?',  'Acetylcysteine',               0, 0, CURDATE()),
 (6, 3, 'Antidote for warfarin?',              'Vitamin K',                    3, 3, CURDATE() - INTERVAL 1 DAY),
 (7, 3, 'Antidote for opioid overdose?',       'Naloxone',                     2, 2, CURDATE() + INTERVAL 1 DAY),
 (8, 3, 'Antidote for heparin?',               'Protamine sulfate',            4, 4, CURDATE() + INTERVAL 3 DAY),
 (9, 4, 'What is "corpus delicti"?',           'The body of the crime',        0, 0, CURDATE()),
 (10,4, 'What is "mens rea"?',                 'The guilty mind',              0, 0, CURDATE()),
 (11,5, 'Powerhouse of the cell?',             'Mitochondria',                 0, 0, CURDATE()),
 (12,6, 'LET term 1?',  'Answer 1',  0, 0, CURDATE()),
 (13,6, 'LET term 2?',  'Answer 2',  0, 0, CURDATE()),
 (14,6, 'LET term 3?',  'Answer 3',  0, 0, CURDATE()),
 (15,6, 'LET term 4?',  'Answer 4',  0, 0, CURDATE()),
 (16,6, 'LET term 5?',  'Answer 5',  0, 0, CURDATE()),
 (17,6, 'LET term 6?',  'Answer 6',  0, 0, CURDATE()),
 (18,6, 'LET term 7?',  'Answer 7',  0, 0, CURDATE()),
 (19,6, 'LET term 8?',  'Answer 8',  0, 0, CURDATE()),
 (20,6, 'LET term 9?',  'Answer 9',  0, 0, CURDATE()),
 (21,6, 'LET term 10?', 'Answer 10', 0, 0, CURDATE()),
 (22,6, 'LET term 11?', 'Answer 11', 0, 0, CURDATE()),
 (23,6, 'LET term 12?', 'Answer 12', 0, 0, CURDATE());

-- Review history of student1 (older days, so they do not use up today's new-card limit)
INSERT INTO reviews (card_id, student_id, answer, was_new, from_stage, to_stage, previous_due_date, next_review_date, reviewed_on, reviewed_at) VALUES
 (6, 2, 'sure', 0, 2, 3, CURDATE() - INTERVAL 8 DAY, CURDATE() - INTERVAL 1 DAY, CURDATE() - INTERVAL 8 DAY, NOW() - INTERVAL 8 DAY),
 (7, 2, 'sure', 0, 1, 2, CURDATE() - INTERVAL 3 DAY, CURDATE() + INTERVAL 1 DAY, CURDATE() - INTERVAL 3 DAY, NOW() - INTERVAL 3 DAY),
 (8, 2, 'sure', 0, 3, 4, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 3 DAY, CURDATE() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY);