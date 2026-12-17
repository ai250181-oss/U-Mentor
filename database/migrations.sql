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

-- 3. Seed demonstration accounts (safe INSERT IGNORE so existing accounts are untouched)
INSERT IGNORE INTO `users` (`full_name`, `email`, `password`, `role`, `chronotype`) VALUES
('Demo Student', 'student.demo@u-mentor.edu.my', '$2y$10$U5x4.F1EXAHOXKjsOaRgfu/lXWuDf1tN3ztvjZx3EQ8JOzWsEIibu', 'student', 'Standard Day'),
('Dr. Farah Nordin (Lecturer)', 'lecturer.demo@u-mentor.edu.my', '$2y$10$T8aKh3UBMGPvzjJaB7pY2uAl/FSBRBmnDuXoIXvLoaucvrFXcNjM6', 'lecturer', 'Early Bird'),
('Assoc. Prof. Hafiz (Lecturer)', 'lecturer2.demo@u-mentor.edu.my', '$2y$10$T8aKh3UBMGPvzjJaB7pY2uAl/FSBRBmnDuXoIXvLoaucvrFXcNjM6', 'lecturer', 'Standard Day');

-- 4. Seed courses owned by lecturers
INSERT IGNORE INTO `courses` (`course_code`, `course_name`, `description`, `lecturer_id`)
SELECT 'BIC21203', 'Web Development', 'Core web technologies including HTML5, CSS3, JavaScript, PHP, MySQL, and secure application design.', u.user_id
FROM `users` u WHERE u.email = 'lecturer.demo@u-mentor.edu.my' LIMIT 1;

INSERT IGNORE INTO `courses` (`course_code`, `course_name`, `description`, `lecturer_id`)
SELECT 'BIC20904', 'Database Systems & SQL', 'Relational database modelling, normalisation, indexing, foreign keys, and SQL querying.', u.user_id
FROM `users` u WHERE u.email = 'lecturer.demo@u-mentor.edu.my' LIMIT 1;

INSERT IGNORE INTO `courses` (`course_code`, `course_name`, `description`, `lecturer_id`)
SELECT 'BIC10403', 'Discrete Structures & Algorithms', 'Graph theory, trees, logic, and discrete problem solving for computer science students.', u.user_id
FROM `users` u WHERE u.email = 'lecturer2.demo@u-mentor.edu.my' LIMIT 1;

-- 5. Enroll existing & demo students into lecturer.demo's BIC21203 & BIC20904 classes
-- Notice lecturer2.demo's BIC10403 only enrolls student.demo, demonstrating strict class isolation.
INSERT IGNORE INTO `course_enrollments` (`course_id`, `student_id`)
SELECT c.course_id, u.user_id
FROM `courses` c
CROSS JOIN `users` u
WHERE c.course_code IN ('BIC21203', 'BIC20904') AND u.role = 'student';

INSERT IGNORE INTO `course_enrollments` (`course_id`, `student_id`)
SELECT c.course_id, u.user_id
FROM `courses` c
JOIN `users` u ON u.email = 'student.demo@u-mentor.edu.my'
WHERE c.course_code = 'BIC10403';

-- 6. Mark existing Basic Web Development Quiz (quiz_id = 1) as a system diagnostic quiz linked to BIC21203
UPDATE `quizzes` q
JOIN `courses` c ON c.course_code = 'BIC21203'
SET q.course_id = c.course_id,
    q.description = 'Diagnostic assessment covering foundational HTML, CSS, JavaScript, PHP, and MySQL concepts.',
    q.total_questions = 5,
    q.is_system = 1
WHERE q.quiz_id = 1;

-- Add two more system diagnostic quizzes if they don't already exist
INSERT INTO `quizzes` (`user_id`, `course_id`, `title`, `topic`, `description`, `total_questions`, `is_system`, `created_at`)
SELECT u.user_id, c.course_id, 'Database & SQL Diagnostic Quiz', 'SQL Queries, Keys, Normalisation',
       'Evaluate your understanding of relational schemas, primary/foreign keys, joins, and SQL security.', 5, 1, NOW()
FROM `users` u
JOIN `courses` c ON c.course_code = 'BIC20904'
WHERE u.email = 'lecturer.demo@u-mentor.edu.my'
  AND NOT EXISTS (SELECT 1 FROM `quizzes` WHERE `title` = 'Database & SQL Diagnostic Quiz' AND `is_system` = 1)
LIMIT 1;

INSERT INTO `quizzes` (`user_id`, `course_id`, `title`, `topic`, `description`, `total_questions`, `is_system`, `created_at`)
SELECT u.user_id, c.course_id, 'PHP Security & Session Management Quiz', 'PHP Sessions, Hashing, SQLi & XSS',
       'Assess your readiness in secure PHP coding: password hashing, prepared statements, CSRF, and XSS escaping.', 5, 1, NOW()
FROM `users` u
JOIN `courses` c ON c.course_code = 'BIC21203'
WHERE u.email = 'lecturer.demo@u-mentor.edu.my'
  AND NOT EXISTS (SELECT 1 FROM `quizzes` WHERE `title` = 'PHP Security & Session Management Quiz' AND `is_system` = 1)
LIMIT 1;

-- 7. Seed diagnostic questions (idempotent: only inserts when quiz has 0 questions)
-- Quiz 1: Basic Web Development Quiz
INSERT INTO `questions` (`quiz_id`, `topic`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `explanation`)
SELECT 1, 'HTML', 'What does HTML stand for?', 'HyperText Markup Language', 'HighText Machine Language', 'Hyper Transfer Main Language', 'Home Tool Markup Language', 'A',
       'HTML stands for HyperText Markup Language. It defines the semantic structure of web pages using elements such as headings, paragraphs, forms, and links.'
FROM DUAL WHERE EXISTS (SELECT 1 FROM `quizzes` WHERE `quiz_id` = 1)
  AND NOT EXISTS (SELECT 1 FROM `questions` WHERE `quiz_id` = 1);

INSERT INTO `questions` (`quiz_id`, `topic`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `explanation`)
SELECT 1, 'CSS', 'Which language is used to style web pages?', 'PHP', 'CSS', 'SQL', 'Java', 'B',
       'CSS (Cascading Style Sheets) controls presentation aspects like colours, typography, spacing, Flexbox/Grid layout, and responsive media queries.'
FROM DUAL WHERE EXISTS (SELECT 1 FROM `quizzes` WHERE `quiz_id` = 1)
  AND (SELECT COUNT(*) FROM `questions` WHERE `quiz_id` = 1) < 2;

INSERT INTO `questions` (`quiz_id`, `topic`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `explanation`)
SELECT 1, 'JavaScript', 'Which language makes web pages interactive in the browser?', 'HTML', 'CSS', 'JavaScript', 'MySQL', 'C',
       'JavaScript executes in the browser to handle user events, validate form input dynamically, and manipulate the DOM without reloading the page.'
FROM DUAL WHERE EXISTS (SELECT 1 FROM `quizzes` WHERE `quiz_id` = 1)
  AND (SELECT COUNT(*) FROM `questions` WHERE `quiz_id` = 1) < 3;

INSERT INTO `questions` (`quiz_id`, `topic`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `explanation`)
SELECT 1, 'MySQL', 'Which of the following is a relational database management system?', 'MySQL', 'HTML', 'CSS', 'Photoshop', 'A',
       'MySQL is a relational database management system (RDBMS) that stores structured data in tables connected via primary and foreign keys.'
FROM DUAL WHERE EXISTS (SELECT 1 FROM `quizzes` WHERE `quiz_id` = 1)
  AND (SELECT COUNT(*) FROM `questions` WHERE `quiz_id` = 1) < 4;

INSERT INTO `questions` (`quiz_id`, `topic`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `explanation`)
SELECT 1, 'PHP', 'What is PHP mainly used for in web development?', 'Designing raster images', 'Server-side programming', 'Editing videos', 'Creating hardware drivers', 'B',
       'PHP is a server-side scripting language used to process HTTP requests, authenticate sessions, enforce access control, and query MySQL databases.'
FROM DUAL WHERE EXISTS (SELECT 1 FROM `quizzes` WHERE `quiz_id` = 1)
  AND (SELECT COUNT(*) FROM `questions` WHERE `quiz_id` = 1) < 5;

-- Quiz: Database & SQL Diagnostic Quiz
INSERT INTO `questions` (`quiz_id`, `topic`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `explanation`)
SELECT q.quiz_id, 'Database Keys', 'Which key uniquely identifies each record in a relational database table?', 'Foreign Key', 'Primary Key', 'Composite Index', 'Candidate Attribute', 'B',
       'A Primary Key uniquely identifies every row in a table and cannot contain NULL values.'
FROM `quizzes` q WHERE q.title = 'Database & SQL Diagnostic Quiz' AND q.is_system = 1
  AND NOT EXISTS (SELECT 1 FROM `questions` qs WHERE qs.quiz_id = q.quiz_id);

INSERT INTO `questions` (`quiz_id`, `topic`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `explanation`)
SELECT q.quiz_id, 'Database Relationships', 'What is the main purpose of a Foreign Key in MySQL?', 'To encrypt column values', 'To enforce referential integrity between related tables', 'To duplicate records automatically', 'To replace the SELECT statement', 'B',
       'A Foreign Key links a column in one table to a Primary Key in another table, ensuring referential integrity.'
FROM `quizzes` q WHERE q.title = 'Database & SQL Diagnostic Quiz' AND q.is_system = 1
  AND (SELECT COUNT(*) FROM `questions` qs WHERE qs.quiz_id = q.quiz_id) < 2;

INSERT INTO `questions` (`quiz_id`, `topic`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `explanation`)
SELECT q.quiz_id, 'SQL Joins', 'Which SQL clause combines rows from two tables based on a related column?', 'GROUP BY', 'INNER JOIN', 'ORDER BY', 'LIMIT', 'B',
       'INNER JOIN matches rows across two tables wherever the join condition on the related columns holds true.'
FROM `quizzes` q WHERE q.title = 'Database & SQL Diagnostic Quiz' AND q.is_system = 1
  AND (SELECT COUNT(*) FROM `questions` qs WHERE qs.quiz_id = q.quiz_id) < 3;

INSERT INTO `questions` (`quiz_id`, `topic`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `explanation`)
SELECT q.quiz_id, 'Normalisation', 'Why do we normalise database tables?', 'To increase redundant copies of data', 'To reduce data redundancy and prevent update anomalies', 'To remove all primary keys', 'To slow down queries intentionally', 'B',
       'Normalisation organises attributes into clean tables so facts are stored once, preventing insert, update, and delete anomalies.'
FROM `quizzes` q WHERE q.title = 'Database & SQL Diagnostic Quiz' AND q.is_system = 1
  AND (SELECT COUNT(*) FROM `questions` qs WHERE qs.quiz_id = q.quiz_id) < 4;

INSERT INTO `questions` (`quiz_id`, `topic`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `explanation`)
SELECT q.quiz_id, 'SQL Security', 'Which PDO feature prevents SQL injection attacks when executing user-supplied values?', 'String concatenation', 'Prepared statements with parameter binding', 'Disabling UTF-8', 'Using GET instead of POST', 'B',
       'Prepared statements separate SQL structure from bound parameter values so user input is never interpreted as SQL commands.'
FROM `quizzes` q WHERE q.title = 'Database & SQL Diagnostic Quiz' AND q.is_system = 1
  AND (SELECT COUNT(*) FROM `questions` qs WHERE qs.quiz_id = q.quiz_id) < 5;

-- Quiz: PHP Security & Session Management Quiz
INSERT INTO `questions` (`quiz_id`, `topic`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `explanation`)
SELECT q.quiz_id, 'Password Security', 'Which PHP function securely hashes a password using a strong one-way algorithm?', 'md5()', 'sha1()', 'password_hash()', 'base64_encode()', 'C',
       'password_hash() uses strong adaptive algorithms (bcrypt/Argon2) with automatic cryptographic salting, unlike fast hashes like md5 or sha1.'
FROM `quizzes` q WHERE q.title = 'PHP Security & Session Management Quiz' AND q.is_system = 1
  AND NOT EXISTS (SELECT 1 FROM `questions` qs WHERE qs.quiz_id = q.quiz_id);

INSERT INTO `questions` (`quiz_id`, `topic`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `explanation`)
SELECT q.quiz_id, 'XSS Protection', 'Which PHP function escapes dynamic text before outputting it into HTML?', 'htmlspecialchars()', 'trim()', 'explode()', 'var_dump()', 'A',
       'htmlspecialchars() converts special HTML characters like <, >, &, and quotes into safe HTML entities, preventing Cross-Site Scripting (XSS).'
FROM `quizzes` q WHERE q.title = 'PHP Security & Session Management Quiz' AND q.is_system = 1
  AND (SELECT COUNT(*) FROM `questions` qs WHERE qs.quiz_id = q.quiz_id) < 2;

INSERT INTO `questions` (`quiz_id`, `topic`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `explanation`)
SELECT q.quiz_id, 'Session Security', 'Why should session_regenerate_id(true) be called right after a user logs in?', 'To delete the user account', 'To prevent session fixation attacks', 'To clear browser CSS cache', 'To connect to MySQL faster', 'B',
       'Regenerating the session ID upon authentication prevents an attacker from hijacking a pre-set session identifier (session fixation).'
FROM `quizzes` q WHERE q.title = 'PHP Security & Session Management Quiz' AND q.is_system = 1
  AND (SELECT COUNT(*) FROM `questions` qs WHERE qs.quiz_id = q.quiz_id) < 3;

INSERT INTO `questions` (`quiz_id`, `topic`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `explanation`)
SELECT q.quiz_id, 'CSRF Protection', 'What does a hidden CSRF token validate on state-changing POST forms?', 'That the user is using Chrome', 'That the form submission originated from the authenticated user on this site', 'That the database is online', 'That the file size is under 5MB', 'B',
       'A secret per-session CSRF token verified with hash_equals() ensures third-party sites cannot forge state-changing requests.'
FROM `quizzes` q WHERE q.title = 'PHP Security & Session Management Quiz' AND q.is_system = 1
  AND (SELECT COUNT(*) FROM `questions` qs WHERE qs.quiz_id = q.quiz_id) < 4;

INSERT INTO `questions` (`quiz_id`, `topic`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `explanation`)
SELECT q.quiz_id, 'Access Control', 'When a student edits or deletes a study plan, what must the SQL query verify?', 'Only the plan_id', 'Both plan_id AND the authenticated user_id', 'Only the browser user agent', 'Only the plan title', 'B',
       'Checking WHERE plan_id = ? AND user_id = ? enforces ownership and prevents Insecure Direct Object Reference (IDOR) vulnerabilities.'
FROM `quizzes` q WHERE q.title = 'PHP Security & Session Management Quiz' AND q.is_system = 1
  AND (SELECT COUNT(*) FROM `questions` qs WHERE qs.quiz_id = q.quiz_id) < 5;

-- 8. Seed sample analytics/attempt data for Demo Student so demo accounts showcase the full learning cycle immediately
INSERT INTO `quiz_results` (`user_id`, `quiz_id`, `score`, `total_questions`, `weak_topics`, `completed_at`)
SELECT u.user_id, 1, 3, 5, 'JavaScript, MySQL', DATE_SUB(NOW(), INTERVAL 2 DAY)
FROM `users` u
WHERE u.email = 'student.demo@u-mentor.edu.my'
  AND NOT EXISTS (SELECT 1 FROM `quiz_results` qr WHERE qr.user_id = u.user_id);

INSERT INTO `quiz_attempt_answers` (`result_id`, `question_id`, `selected_option`, `is_correct`)
SELECT qr.result_id, qs.question_id,
       CASE qs.topic
           WHEN 'JavaScript' THEN 'A'
           WHEN 'MySQL' THEN 'B'
           ELSE qs.correct_option
       END,
       CASE WHEN qs.topic IN ('JavaScript', 'MySQL') THEN 0 ELSE 1 END
FROM `quiz_results` qr
JOIN `users` u ON u.user_id = qr.user_id
JOIN `questions` qs ON qs.quiz_id = qr.quiz_id
WHERE u.email = 'student.demo@u-mentor.edu.my'
  AND qr.quiz_id = 1
  AND NOT EXISTS (SELECT 1 FROM `quiz_attempt_answers` qaa WHERE qaa.result_id = qr.result_id);

INSERT INTO `study_plans` (`user_id`, `title`, `topic`, `study_date`, `start_time`, `duration_minutes`, `chronotype`, `priority`, `status`, `notes`, `created_at`)
SELECT u.user_id, 'Review JavaScript DOM & Event Handling', 'JavaScript', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00', 45, 'Standard Day', 'High', 'Pending', 'Focus on weak topic flagged in Basic Web Development Quiz.', NOW()
FROM `users` u
WHERE u.email = 'student.demo@u-mentor.edu.my'
  AND NOT EXISTS (SELECT 1 FROM `study_plans` sp WHERE sp.user_id = u.user_id);

INSERT INTO `study_plans` (`user_id`, `title`, `topic`, `study_date`, `start_time`, `duration_minutes`, `chronotype`, `priority`, `status`, `notes`, `created_at`)
SELECT u.user_id, 'Practise MySQL Joins & Foreign Keys', 'MySQL', DATE_ADD(CURDATE(), INTERVAL 2 DAY), '14:00:00', 60, 'Standard Day', 'High', 'Pending', 'Practise INNER JOIN and foreign key constraints.', NOW()
FROM `users` u
WHERE u.email = 'student.demo@u-mentor.edu.my'
  AND (SELECT COUNT(*) FROM `study_plans` sp WHERE sp.user_id = u.user_id) < 2;

-- 9. Seed sample feedback entry for SDG 9 Accessible Learning & Feedback Centre
INSERT INTO `feedback` (`user_id`, `full_name`, `email`, `category`, `page_affected`, `subject`, `message`, `status`)
SELECT u.user_id, u.full_name, u.email, 'Accessibility', 'analytics.php', 'High contrast chart labels',
       'Thank you for including keyboard navigation and readable chart contrast in Learning Analytics.', 'Reviewed'
FROM `users` u
WHERE u.email = 'student.demo@u-mentor.edu.my'
  AND NOT EXISTS (SELECT 1 FROM `feedback`);
