CREATE DATABASE IF NOT EXISTS `u_mentor` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `u_mentor`;

-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: u_mentor
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `course_enrollments`
--

DROP TABLE IF EXISTS `course_enrollments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `course_enrollments` (
  `enrollment_id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `enrolled_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`enrollment_id`),
  UNIQUE KEY `uq_course_student` (`course_id`,`student_id`),
  KEY `idx_enrollments_student` (`student_id`),
  CONSTRAINT `fk_enrollments_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_enrollments_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `course_enrollments`
--

LOCK TABLES `course_enrollments` WRITE;
/*!40000 ALTER TABLE `course_enrollments` DISABLE KEYS */;
INSERT INTO `course_enrollments` VALUES (1,2,1,'2026-12-17 00:45:40'),(2,1,1,'2026-12-17 00:45:40'),(3,2,2,'2026-12-17 00:45:40'),(4,1,2,'2026-12-17 00:45:40'),(5,2,3,'2026-12-17 00:45:40'),(6,1,3,'2026-12-17 00:45:40'),(7,2,4,'2026-12-17 00:45:40'),(8,1,4,'2026-12-17 00:45:40'),(9,2,5,'2026-12-17 00:45:40'),(10,1,5,'2026-12-17 00:45:40'),(16,3,5,'2026-12-17 00:45:40');
/*!40000 ALTER TABLE `course_enrollments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `courses`
--

DROP TABLE IF EXISTS `courses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `courses` (
  `course_id` int(11) NOT NULL AUTO_INCREMENT,
  `course_code` varchar(30) NOT NULL,
  `course_name` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `lecturer_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`course_id`),
  UNIQUE KEY `uq_course_code` (`course_code`),
  KEY `idx_courses_lecturer` (`lecturer_id`),
  CONSTRAINT `fk_courses_lecturer` FOREIGN KEY (`lecturer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `courses`
--

LOCK TABLES `courses` WRITE;
/*!40000 ALTER TABLE `courses` DISABLE KEYS */;
INSERT INTO `courses` VALUES (1,'BIC21203','Web Development','Core web technologies including HTML5, CSS3, JavaScript, PHP, MySQL, and secure application design.',6,'2026-12-17 00:45:40'),(2,'BIC20904','Database Systems & SQL','Relational database modelling, normalisation, indexing, foreign keys, and SQL querying.',6,'2026-12-17 00:45:40'),(3,'BIC10403','Discrete Structures & Algorithms','Graph theory, trees, logic, and discrete problem solving for computer science students.',7,'2026-12-17 00:45:40');
/*!40000 ALTER TABLE `courses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `feedback`
--

DROP TABLE IF EXISTS `feedback`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `feedback` (
  `feedback_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `category` varchar(50) NOT NULL,
  `page_affected` varchar(100) NOT NULL DEFAULT 'General',
  `subject` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'New',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`feedback_id`),
  KEY `idx_feedback_user` (`user_id`),
  KEY `idx_feedback_category` (`category`),
  CONSTRAINT `fk_feedback_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `feedback`
--

LOCK TABLES `feedback` WRITE;
/*!40000 ALTER TABLE `feedback` DISABLE KEYS */;
INSERT INTO `feedback` VALUES (1,5,'Demo Student','student.demo@u-mentor.edu.my','Accessibility','analytics.php','High contrast chart labels','Thank you for including keyboard navigation and readable chart contrast in Learning Analytics.','Reviewed','2026-12-17 00:45:40');
/*!40000 ALTER TABLE `feedback` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `learning_materials`
--

DROP TABLE IF EXISTS `learning_materials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `learning_materials` (
  `material_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `uploaded_at` datetime NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `topic` varchar(100) NOT NULL DEFAULT 'General',
  `file_size` int(11) NOT NULL DEFAULT 0,
  `file_type` varchar(20) NOT NULL DEFAULT '',
  PRIMARY KEY (`material_id`),
  KEY `user_id` (`user_id`),
  KEY `idx_materials_course` (`course_id`),
  CONSTRAINT `fk_materials_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_materials_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `learning_materials`
--

LOCK TABLES `learning_materials` WRITE;
/*!40000 ALTER TABLE `learning_materials` DISABLE KEYS */;
INSERT INTO `learning_materials` VALUES (2,3,'discrete lab6','lab graph','material_6b21317aa686d1.30878583.pdf','2026-12-15 20:24:26',NULL,'General',0,'');
/*!40000 ALTER TABLE `learning_materials` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `questions`
--

DROP TABLE IF EXISTS `questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `questions` (
  `question_id` int(11) NOT NULL AUTO_INCREMENT,
  `quiz_id` int(11) NOT NULL,
  `topic` varchar(100) NOT NULL,
  `question_text` text NOT NULL,
  `option_a` varchar(255) NOT NULL,
  `option_b` varchar(255) NOT NULL,
  `option_c` varchar(255) NOT NULL,
  `option_d` varchar(255) NOT NULL,
  `correct_option` char(1) NOT NULL,
  `explanation` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`question_id`),
  KEY `idx_questions_quiz` (`quiz_id`),
  KEY `idx_questions_topic` (`topic`),
  CONSTRAINT `fk_questions_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`quiz_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `questions`
--

LOCK TABLES `questions` WRITE;
/*!40000 ALTER TABLE `questions` DISABLE KEYS */;
INSERT INTO `questions` VALUES (1,1,'HTML','What does HTML stand for?','HyperText Markup Language','HighText Machine Language','Hyper Transfer Main Language','Home Tool Markup Language','A','HTML stands for HyperText Markup Language. It defines the semantic structure of web pages using elements such as headings, paragraphs, forms, and links.','2026-12-17 00:45:40'),(2,1,'CSS','Which language is used to style web pages?','PHP','CSS','SQL','Java','B','CSS (Cascading Style Sheets) controls presentation aspects like colours, typography, spacing, Flexbox/Grid layout, and responsive media queries.','2026-12-17 00:45:40'),(3,1,'JavaScript','Which language makes web pages interactive in the browser?','HTML','CSS','JavaScript','MySQL','C','JavaScript executes in the browser to handle user events, validate form input dynamically, and manipulate the DOM without reloading the page.','2026-12-17 00:45:40'),(4,1,'MySQL','Which of the following is a relational database management system?','MySQL','HTML','CSS','Photoshop','A','MySQL is a relational database management system (RDBMS) that stores structured data in tables connected via primary and foreign keys.','2026-12-17 00:45:40'),(5,1,'PHP','What is PHP mainly used for in web development?','Designing raster images','Server-side programming','Editing videos','Creating hardware drivers','B','PHP is a server-side scripting language used to process HTTP requests, authenticate sessions, enforce access control, and query MySQL databases.','2026-12-17 00:45:40'),(6,4,'Database Keys','Which key uniquely identifies each record in a relational database table?','Foreign Key','Primary Key','Composite Index','Candidate Attribute','B','A Primary Key uniquely identifies every row in a table and cannot contain NULL values.','2026-12-17 00:45:40'),(7,4,'Database Relationships','What is the main purpose of a Foreign Key in MySQL?','To encrypt column values','To enforce referential integrity between related tables','To duplicate records automatically','To replace the SELECT statement','B','A Foreign Key links a column in one table to a Primary Key in another table, ensuring referential integrity.','2026-12-17 00:45:40'),(8,4,'SQL Joins','Which SQL clause combines rows from two tables based on a related column?','GROUP BY','INNER JOIN','ORDER BY','LIMIT','B','INNER JOIN matches rows across two tables wherever the join condition on the related columns holds true.','2026-12-17 00:45:40'),(9,4,'Normalisation','Why do we normalise database tables?','To increase redundant copies of data','To reduce data redundancy and prevent update anomalies','To remove all primary keys','To slow down queries intentionally','B','Normalisation organises attributes into clean tables so facts are stored once, preventing insert, update, and delete anomalies.','2026-12-17 00:45:40'),(10,4,'SQL Security','Which PDO feature prevents SQL injection attacks when executing user-supplied values?','String concatenation','Prepared statements with parameter binding','Disabling UTF-8','Using GET instead of POST','B','Prepared statements separate SQL structure from bound parameter values so user input is never interpreted as SQL commands.','2026-12-17 00:45:40'),(11,5,'Password Security','Which PHP function securely hashes a password using a strong one-way algorithm?','md5()','sha1()','password_hash()','base64_encode()','C','password_hash() uses strong adaptive algorithms (bcrypt/Argon2) with automatic cryptographic salting, unlike fast hashes like md5 or sha1.','2026-12-17 00:45:40'),(12,5,'XSS Protection','Which PHP function escapes dynamic text before outputting it into HTML?','htmlspecialchars()','trim()','explode()','var_dump()','A','htmlspecialchars() converts special HTML characters like <, >, &, and quotes into safe HTML entities, preventing Cross-Site Scripting (XSS).','2026-12-17 00:45:40'),(13,5,'Session Security','Why should session_regenerate_id(true) be called right after a user logs in?','To delete the user account','To prevent session fixation attacks','To clear browser CSS cache','To connect to MySQL faster','B','Regenerating the session ID upon authentication prevents an attacker from hijacking a pre-set session identifier (session fixation).','2026-12-17 00:45:40'),(14,5,'CSRF Protection','What does a hidden CSRF token validate on state-changing POST forms?','That the user is using Chrome','That the form submission originated from the authenticated user on this site','That the database is online','That the file size is under 5MB','B','A secret per-session CSRF token verified with hash_equals() ensures third-party sites cannot forge state-changing requests.','2026-12-17 00:45:40'),(15,5,'Access Control','When a student edits or deletes a study plan, what must the SQL query verify?','Only the plan_id','Both plan_id AND the authenticated user_id','Only the browser user agent','Only the plan title','B','Checking WHERE plan_id = ? AND user_id = ? enforces ownership and prevents Insecure Direct Object Reference (IDOR) vulnerabilities.','2026-12-17 00:45:40');
/*!40000 ALTER TABLE `questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_attempt_answers`
--

DROP TABLE IF EXISTS `quiz_attempt_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_attempt_answers` (
  `attempt_answer_id` int(11) NOT NULL AUTO_INCREMENT,
  `result_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `selected_option` char(1) NOT NULL,
  `is_correct` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`attempt_answer_id`),
  KEY `idx_attempt_result` (`result_id`),
  KEY `idx_attempt_question` (`question_id`),
  CONSTRAINT `fk_attempt_question` FOREIGN KEY (`question_id`) REFERENCES `questions` (`question_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_attempt_result` FOREIGN KEY (`result_id`) REFERENCES `quiz_results` (`result_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_attempt_answers`
--

LOCK TABLES `quiz_attempt_answers` WRITE;
/*!40000 ALTER TABLE `quiz_attempt_answers` DISABLE KEYS */;
INSERT INTO `quiz_attempt_answers` VALUES (1,4,1,'A',1),(2,4,2,'B',1),(3,4,3,'A',0),(4,4,4,'B',0),(5,4,5,'B',1);
/*!40000 ALTER TABLE `quiz_attempt_answers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_results`
--

DROP TABLE IF EXISTS `quiz_results`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_results` (
  `result_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `score` int(11) NOT NULL,
  `completed_at` datetime NOT NULL,
  `total_questions` int(11) NOT NULL DEFAULT 5,
  `weak_topics` text DEFAULT NULL,
  PRIMARY KEY (`result_id`),
  KEY `user_id` (`user_id`),
  KEY `quiz_id` (`quiz_id`),
  CONSTRAINT `fk_results_quizzes` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`quiz_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_results_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_results`
--

LOCK TABLES `quiz_results` WRITE;
/*!40000 ALTER TABLE `quiz_results` DISABLE KEYS */;
INSERT INTO `quiz_results` VALUES (1,2,1,4,'2026-12-15 16:44:47',5,NULL),(2,3,2,5,'2026-12-15 20:25:14',5,NULL),(3,4,3,5,'2026-12-16 23:56:24',5,NULL),(4,5,1,3,'2026-12-15 00:45:40',5,'JavaScript, MySQL');
/*!40000 ALTER TABLE `quiz_results` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quizzes`
--

DROP TABLE IF EXISTS `quizzes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quizzes` (
  `quiz_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `topic` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `description` varchar(255) NOT NULL DEFAULT '',
  `total_questions` int(11) NOT NULL DEFAULT 5,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`quiz_id`),
  KEY `user_id` (`user_id`),
  KEY `idx_quizzes_course` (`course_id`),
  CONSTRAINT `fk_quizzes_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_quizzes_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quizzes`
--

LOCK TABLES `quizzes` WRITE;
/*!40000 ALTER TABLE `quizzes` DISABLE KEYS */;
INSERT INTO `quizzes` VALUES (1,2,'Basic Web Development Quiz','HTML, CSS, JavaScript, PHP and MySQL','2026-12-15 16:44:47',1,'Diagnostic assessment covering foundational HTML, CSS, JavaScript, PHP, and MySQL concepts.',5,1),(2,3,'Basic Web Development Quiz','HTML, CSS, JavaScript, PHP and MySQL','2026-12-15 20:25:14',NULL,'',5,0),(3,4,'Basic Web Development Quiz','HTML, CSS, JavaScript, PHP and MySQL','2026-12-16 23:56:24',NULL,'',5,0),(4,6,'Database & SQL Diagnostic Quiz','SQL Queries, Keys, Normalisation','2026-12-17 00:45:40',2,'Evaluate your understanding of relational schemas, primary/foreign keys, joins, and SQL security.',5,1),(5,6,'PHP Security & Session Management Quiz','PHP Sessions, Hashing, SQLi & XSS','2026-12-17 00:45:40',1,'Assess your readiness in secure PHP coding: password hashing, prepared statements, CSRF, and XSS escaping.',5,1);
/*!40000 ALTER TABLE `quizzes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `study_plans`
--

DROP TABLE IF EXISTS `study_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `study_plans` (
  `plan_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `study_date` date NOT NULL,
  `status` varchar(20) NOT NULL,
  `created_at` datetime NOT NULL,
  `topic` varchar(100) NOT NULL DEFAULT 'General',
  `start_time` time DEFAULT NULL,
  `duration_minutes` int(11) NOT NULL DEFAULT 45,
  `chronotype` varchar(30) NOT NULL DEFAULT 'Standard Day',
  `priority` varchar(20) NOT NULL DEFAULT 'Normal',
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`plan_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_plans_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `study_plans`
--

LOCK TABLES `study_plans` WRITE;
/*!40000 ALTER TABLE `study_plans` DISABLE KEYS */;
INSERT INTO `study_plans` VALUES (1,2,'Revise Chapter 1 - Web Development','2026-12-16','Pending','2026-12-15 16:49:31','General',NULL,45,'Standard Day','Normal',NULL),(2,5,'Review JavaScript DOM & Event Handling','2026-12-18','Pending','2026-12-17 00:45:40','JavaScript','10:00:00',45,'Standard Day','High','Focus on weak topic flagged in Basic Web Development Quiz.'),(3,5,'Practise MySQL Joins & Foreign Keys','2026-12-19','Pending','2026-12-17 00:45:40','MySQL','14:00:00',60,'Standard Day','High','Practise INNER JOIN and foreign key constraints.');
/*!40000 ALTER TABLE `study_plans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL,
  `chronotype` varchar(30) NOT NULL DEFAULT 'Standard Day',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Test Student','teststudent@gmail.com','$2y$10$ot03h10K5LemZCcAtBSTpOAtXM2yqryn4oDZt2ayAN8XNwYBvLFJC','student','Standard Day','2026-12-17 00:44:39'),(2,'Aina Student','aina.student@gmail.com','$2y$10$PGcdsnBMrEb4e5M/HUXh9O./Q794WNRnZFHH17vQnn6GAA/0qGWYC','student','Standard Day','2026-12-17 00:44:39'),(3,'ainul','ai250060@student.uthm.edu.my','$2y$10$h7SSe4LXavgbeGHzPpsrSON5kBVo.4yApPaPj7lgFMP9N/qOBuJs6','student','Standard Day','2026-12-17 00:44:39'),(4,'Dayana','dayana04@gmail.com','$2y$10$ef89u6PojoowePTZvSjEmeb4JtuFRZnZqahjGY3uwH2q/IoBsIXbO','student','Standard Day','2026-12-17 00:44:39'),(5,'Demo Student','student.demo@u-mentor.edu.my','$2y$10$U5x4.F1EXAHOXKjsOaRgfu/lXWuDf1tN3ztvjZx3EQ8JOzWsEIibu','student','Standard Day','2026-12-17 00:45:40'),(6,'Dr. Farah Nordin (Lecturer)','lecturer.demo@u-mentor.edu.my','$2y$10$T8aKh3UBMGPvzjJaB7pY2uAl/FSBRBmnDuXoIXvLoaucvrFXcNjM6','lecturer','Early Bird','2026-12-17 00:45:40'),(7,'Assoc. Prof. Hafiz (Lecturer)','lecturer2.demo@u-mentor.edu.my','$2y$10$T8aKh3UBMGPvzjJaB7pY2uAl/FSBRBmnDuXoIXvLoaucvrFXcNjM6','lecturer','Standard Day','2026-12-17 00:45:40');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'u_mentor'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-17  0:58:31

