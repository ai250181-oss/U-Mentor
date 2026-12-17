-- U-Mentor Incremental & Non-Destructive Migration Script
-- Compatible with MariaDB 10.4+ (XAMPP) and existing u_mentor schema
-- Preserves all existing tables, users, materials, quizzes, results, and study plans.

USE `u_mentor`;

-- 1. Extend existing tables safely without dropping data
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `chronotype` VARCHAR(30) NOT NULL DEFAULT 'Standard Day',
  ADD COLUMN IF NOT EXISTS `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE `learning_materials`
  ADD COLUMN IF NOT EXISTS `course_id` INT(11) NULL,
  ADD COLUMN IF NOT EXISTS `topic` VARCHAR(100) NOT NULL DEFAULT 'General',
  ADD COLUMN IF NOT EXISTS `file_size` INT(11) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `file_type` VARCHAR(20) NOT NULL DEFAULT '';

ALTER TABLE `quizzes`
  ADD COLUMN IF NOT EXISTS `course_id` INT(11) NULL,
  ADD COLUMN IF NOT EXISTS `description` VARCHAR(255) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `total_questions` INT(11) NOT NULL DEFAULT 5,
  ADD COLUMN IF NOT EXISTS `is_system` TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE `quiz_results`
  ADD COLUMN IF NOT EXISTS `total_questions` INT(11) NOT NULL DEFAULT 5,
  ADD COLUMN IF NOT EXISTS `weak_topics` TEXT NULL;

ALTER TABLE `study_plans`
  ADD COLUMN IF NOT EXISTS `topic` VARCHAR(100) NOT NULL DEFAULT 'General',
  ADD COLUMN IF NOT EXISTS `start_time` TIME NULL,
  ADD COLUMN IF NOT EXISTS `duration_minutes` INT(11) NOT NULL DEFAULT 45,
  ADD COLUMN IF NOT EXISTS `chronotype` VARCHAR(30) NOT NULL DEFAULT 'Standard Day',
  ADD COLUMN IF NOT EXISTS `priority` VARCHAR(20) NOT NULL DEFAULT 'Normal',
  ADD COLUMN IF NOT EXISTS `notes` TEXT NULL;

-- 2. Create supporting relational tables
CREATE TABLE IF NOT EXISTS `courses` (
  `course_id` INT(11) NOT NULL AUTO_INCREMENT,
  `course_code` VARCHAR(30) NOT NULL,
  `course_name` VARCHAR(150) NOT NULL,
  `description` TEXT NOT NULL,
  `lecturer_id` INT(11) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`course_id`),
  UNIQUE KEY `uq_course_code` (`course_code`),
  KEY `idx_courses_lecturer` (`lecturer_id`),
  CONSTRAINT `fk_courses_lecturer` FOREIGN KEY (`lecturer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `course_enrollments` (
  `enrollment_id` INT(11) NOT NULL AUTO_INCREMENT,
  `course_id` INT(11) NOT NULL,
  `student_id` INT(11) NOT NULL,
  `enrolled_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`enrollment_id`),
  UNIQUE KEY `uq_course_student` (`course_id`, `student_id`),
  KEY `idx_enrollments_student` (`student_id`),
  CONSTRAINT `fk_enrollments_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_enrollments_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `questions` (
  `question_id` INT(11) NOT NULL AUTO_INCREMENT,
  `quiz_id` INT(11) NOT NULL,
  `topic` VARCHAR(100) NOT NULL,
  `question_text` TEXT NOT NULL,
  `option_a` VARCHAR(255) NOT NULL,
  `option_b` VARCHAR(255) NOT NULL,
  `option_c` VARCHAR(255) NOT NULL,
  `option_d` VARCHAR(255) NOT NULL,
  `correct_option` CHAR(1) NOT NULL,
  `explanation` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`question_id`),
  KEY `idx_questions_quiz` (`quiz_id`),
  KEY `idx_questions_topic` (`topic`),
  CONSTRAINT `fk_questions_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`quiz_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `quiz_attempt_answers` (
  `attempt_answer_id` INT(11) NOT NULL AUTO_INCREMENT,
  `result_id` INT(11) NOT NULL,
  `question_id` INT(11) NOT NULL,
  `selected_option` CHAR(1) NOT NULL,
  `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`attempt_answer_id`),
  KEY `idx_attempt_result` (`result_id`),
  KEY `idx_attempt_question` (`question_id`),
  CONSTRAINT `fk_attempt_result` FOREIGN KEY (`result_id`) REFERENCES `quiz_results` (`result_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_attempt_question` FOREIGN KEY (`question_id`) REFERENCES `questions` (`question_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `feedback` (
  `feedback_id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `category` VARCHAR(50) NOT NULL,
  `page_affected` VARCHAR(100) NOT NULL DEFAULT 'General',
  `subject` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'New',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`feedback_id`),
  KEY `idx_feedback_user` (`user_id`),
  KEY `idx_feedback_category` (`category`),
  CONSTRAINT `fk_feedback_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add optional foreign keys on extended columns safely (idempotent)
ALTER TABLE `learning_materials`
  ADD KEY IF NOT EXISTS `idx_materials_course` (`course_id`);

ALTER TABLE `quizzes`
  ADD KEY IF NOT EXISTS `idx_quizzes_course` (`course_id`);

SET @fk_mat := (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = 'u_mentor' AND TABLE_NAME = 'learning_materials' AND CONSTRAINT_NAME = 'fk_materials_course'
);
SET @sql_mat := IF(@fk_mat = 0,
  'ALTER TABLE `learning_materials` ADD CONSTRAINT `fk_materials_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt_mat FROM @sql_mat;
EXECUTE stmt_mat;
DEALLOCATE PREPARE stmt_mat;

SET @fk_quiz := (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = 'u_mentor' AND TABLE_NAME = 'quizzes' AND CONSTRAINT_NAME = 'fk_quizzes_course'
);
SET @sql_quiz := IF(@fk_quiz = 0,
  'ALTER TABLE `quizzes` ADD CONSTRAINT `fk_quizzes_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt_quiz FROM @sql_quiz;
EXECUTE stmt_quiz;
DEALLOCATE PREPARE stmt_quiz;


-- No demo accounts or records inserted.
