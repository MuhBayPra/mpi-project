-- ============================================================================
-- DATABASE MEDIA PEMBELAJARAN INTERAKTIF (MPI)
-- Mata Pelajaran : Koding dan Kecerdasan Artifisial
-- Materi Pokok   : Berpikir Komputasional (Fase E / Kelas X PPLG)
-- Satuan Pend.   : SMKS Bhakti Insani Bogor
-- Guru Pengampu  : Suseno Khaidir, S.Kom
-- Tahun Ajaran   : 2026/2027
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `mpi_berpikir_komputasional`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `mpi_berpikir_komputasional`;

-- 1. Tabel Sesi / Identitas Peserta Didik & Kelompok
CREATE TABLE IF NOT EXISTS `mpi_sessions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_uuid` VARCHAR(64) NOT NULL,
  `student_name` VARCHAR(150) NOT NULL,
  `class_name` VARCHAR(50) NOT NULL DEFAULT 'X PPLG 1',
  `group_name` VARCHAR(100) NULL DEFAULT NULL,
  `mode_type` ENUM('individu', 'kelompok') NOT NULL DEFAULT 'individu',
  `current_page` VARCHAR(60) NOT NULL DEFAULT 'beranda',
  `progress_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `total_xp` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_session_uuid` (`session_uuid`),
  KEY `idx_student_class` (`student_name`, `class_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Progres & Skor Per Misi (Misi 1 s.d. 7, Etika AI, dll.)
CREATE TABLE IF NOT EXISTS `mpi_mission_progress` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` BIGINT UNSIGNED NOT NULL,
  `mission_code` VARCHAR(40) NOT NULL,
  `is_completed` TINYINT(1) NOT NULL DEFAULT 0,
  `score` INT NOT NULL DEFAULT 0,
  `max_score` INT NOT NULL DEFAULT 0,
  `attempts` INT UNSIGNED NOT NULL DEFAULT 0,
  `payload_json` LONGTEXT NULL,
  `completed_at` DATETIME NULL DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_session_mission` (`session_id`, `mission_code`),
  CONSTRAINT `fk_mission_session`
    FOREIGN KEY (`session_id`) REFERENCES `mpi_sessions` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Lencana (5 Badges Pencapaian)
CREATE TABLE IF NOT EXISTS `mpi_badges` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` BIGINT UNSIGNED NOT NULL,
  `badge_code` VARCHAR(50) NOT NULL,
  `badge_name` VARCHAR(120) NOT NULL,
  `earned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_session_badge` (`session_id`, `badge_code`),
  CONSTRAINT `fk_badge_session`
    FOREIGN KEY (`session_id`) REFERENCES `mpi_sessions` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Proyek PjBL Misi 6 (4 Pilar, Peta Konsep, Diagram Alir & Trace Table)
CREATE TABLE IF NOT EXISTS `mpi_pjbl_projects` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` BIGINT UNSIGNED NOT NULL,
  `case_id` VARCHAR(60) NULL,
  `case_title` VARCHAR(200) NULL,
  `problem_statement` TEXT NULL,
  `decomposition` TEXT NULL,
  `pattern_recognition` TEXT NULL,
  `abstraction_important` TEXT NULL,
  `abstraction_ignored` TEXT NULL,
  `algorithm_steps` TEXT NULL,
  `main_technique` VARCHAR(100) NULL,
  `technique_reason` TEXT NULL,
  `concepts_json` LONGTEXT NULL,
  `propositions_json` LONGTEXT NULL,
  `flowchart_checklist_json` TEXT NULL,
  `trace_table_json` LONGTEXT NULL,
  `validation_passed` TINYINT(1) NOT NULL DEFAULT 0,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pjbl_session` (`session_id`),
  CONSTRAINT `fk_pjbl_session`
    FOREIGN KEY (`session_id`) REFERENCES `mpi_sessions` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Gallery Walk & Umpan Balik Santun (Misi 7 - KSE Kesadaran Sosial)
CREATE TABLE IF NOT EXISTS `mpi_gallery_feedback` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` BIGINT UNSIGNED NOT NULL,
  `target_group` VARCHAR(120) NULL,
  `strength_1` TEXT NULL,
  `strength_2` TEXT NULL,
  `constructive_question` TEXT NULL,
  `presenter_checklist_json` TEXT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_gallery_session` (`session_id`),
  CONSTRAINT `fk_gallery_session`
    FOREIGN KEY (`session_id`) REFERENCES `mpi_sessions` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Riwayat Kuis Akhir (15 Soal HOTS & Litnum)
CREATE TABLE IF NOT EXISTS `mpi_quiz_attempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` BIGINT UNSIGNED NOT NULL,
  `score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `correct_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `total_questions` TINYINT UNSIGNED NOT NULL DEFAULT 15,
  `predicate` VARCHAR(60) NOT NULL DEFAULT 'PEJUANG LOGIKA',
  `weak_indicators_json` TEXT NULL,
  `answers_json` LONGTEXT NULL,
  `submitted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_quiz_session` (`session_id`),
  CONSTRAINT `fk_quiz_session`
    FOREIGN KEY (`session_id`) REFERENCES `mpi_sessions` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel Detail Jawaban Per Butir Soal Kuis (Analisis Butir Soal Guru)
CREATE TABLE IF NOT EXISTS `mpi_quiz_item_answers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `attempt_id` BIGINT UNSIGNED NOT NULL,
  `question_number` TINYINT UNSIGNED NOT NULL,
  `indicator_code` VARCHAR(50) NOT NULL,
  `topic_name` VARCHAR(120) NOT NULL,
  `selected_option` CHAR(1) NULL,
  `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_attempt_q` (`attempt_id`, `question_number`),
  CONSTRAINT `fk_item_attempt`
    FOREIGN KEY (`attempt_id`) REFERENCES `mpi_quiz_attempts` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel Refleksi Pembelajaran, KSE Kesadaran Sosial & Refleksi 3-2-1
CREATE TABLE IF NOT EXISTS `mpi_reflections` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` BIGINT UNSIGNED NOT NULL,
  `understanding_level` VARCHAR(40) NULL,
  `self_checks_json` TEXT NULL,
  `learned_summary` TEXT NULL,
  `confusion_and_strategy` TEXT NULL,
  `difference_attitude` TEXT NULL,
  `appreciated_peer` TEXT NULL,
  `new_perspective` TEXT NULL,
  `reflection_3` TEXT NULL,
  `reflection_2` TEXT NULL,
  `reflection_1` TEXT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reflection_session` (`session_id`),
  CONSTRAINT `fk_reflection_session`
    FOREIGN KEY (`session_id`) REFERENCES `mpi_sessions` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. View Ringkasan Capaian Peserta Didik untuk Dashboard Guru
CREATE OR REPLACE VIEW `v_student_summary` AS
SELECT
  s.id AS session_id,
  s.session_uuid,
  s.student_name,
  s.class_name,
  s.group_name,
  s.mode_type,
  s.progress_percent,
  s.total_xp,
  (SELECT COUNT(*) FROM mpi_badges b WHERE b.session_id = s.id) AS total_badges,
  (SELECT COUNT(*) FROM mpi_mission_progress mp WHERE mp.session_id = s.id AND mp.is_completed = 1) AS completed_missions,
  (SELECT qa.score FROM mpi_quiz_attempts qa WHERE qa.session_id = s.id ORDER BY qa.submitted_at DESC, qa.id DESC LIMIT 1) AS latest_quiz_score,
  (SELECT qa.predicate FROM mpi_quiz_attempts qa WHERE qa.session_id = s.id ORDER BY qa.submitted_at DESC, qa.id DESC LIMIT 1) AS latest_predicate,
  (SELECT p.validation_passed FROM mpi_pjbl_projects p WHERE p.session_id = s.id LIMIT 1) AS pjbl_validated,
  (SELECT r.understanding_level FROM mpi_reflections r WHERE r.session_id = s.id LIMIT 1) AS reflection_mood,
  s.updated_at
FROM mpi_sessions s;
