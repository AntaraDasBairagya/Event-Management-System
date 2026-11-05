-- ==========================================================
-- College Event Management System (EduEvents)
-- Database Name: college_event_management
-- Technologies: MySQL (Compatible with XAMPP phpMyAdmin)
-- ==========================================================

CREATE DATABASE IF NOT EXISTS `college_event_management`
DEFAULT CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `college_event_management`;

-- ----------------------------------------------------------
-- Table 1: users
-- Stores both Administrators and Students
-- ----------------------------------------------------------
DROP TABLE IF EXISTS `registrations`;
DROP TABLE IF EXISTS `schedules`;
DROP TABLE IF EXISTS `events`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `student_id` VARCHAR(50) NULL UNIQUE,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `department` VARCHAR(100) NULL,
  `semester` VARCHAR(30) NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'student') NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_users_role` (`role`),
  INDEX `idx_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- Table 2: events
-- Stores event records with banner image binary (LONGBLOB)
-- ----------------------------------------------------------
CREATE TABLE `events` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  `event_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `venue` VARCHAR(200) NOT NULL,
  `max_participants` INT NOT NULL,
  `registration_deadline` DATE NOT NULL,
  `banner` LONGBLOB NULL,
  `banner_type` VARCHAR(100) NULL,
  `status` ENUM('upcoming', 'ongoing', 'completed', 'cancelled') DEFAULT 'upcoming',
  `created_by` INT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_events_date` (`event_date`),
  INDEX `idx_events_status` (`status`),
  INDEX `idx_events_category` (`category`),
  CONSTRAINT `fk_events_created_by` 
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) 
    ON DELETE SET NULL 
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- Table 3: registrations
-- Stores student bookings with unique constraint per event
-- ----------------------------------------------------------
CREATE TABLE `registrations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `event_id` INT NOT NULL,
  `registration_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('registered', 'cancelled') DEFAULT 'registered',
  UNIQUE KEY `unique_user_event` (`user_id`, `event_id`),
  INDEX `idx_reg_status` (`status`),
  CONSTRAINT `fk_reg_user` 
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) 
    ON DELETE CASCADE 
    ON UPDATE CASCADE,
  CONSTRAINT `fk_reg_event` 
    FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) 
    ON DELETE CASCADE 
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- Table 4: schedules
-- Stores session timetables and activities for each event
-- ----------------------------------------------------------
CREATE TABLE `schedules` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `event_id` INT NOT NULL,
  `activity_name` VARCHAR(200) NOT NULL,
  `description` TEXT NULL,
  `activity_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  INDEX `idx_schedules_event` (`event_id`),
  INDEX `idx_schedules_date` (`activity_date`),
  CONSTRAINT `fk_schedules_event` 
    FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) 
    ON DELETE CASCADE 
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- DEMO DATA (Events & Schedules preserved, No demo users)
-- ==========================================================

-- 1. Insert Realistic Events
INSERT INTO `events` (`id`, `title`, `category`, `description`, `event_date`, `start_time`, `end_time`, `venue`, `max_participants`, `registration_deadline`, `banner`, `banner_type`, `status`, `created_by`) VALUES
(1, 'CodeSprint 2026: 24-Hour National Hackathon', 'Technical', 'Join top student innovators and developers for an intense 24-hour hackathon. Build real-world solutions across AI, Web3, Smart Cities and HealthTech. Cash prizes, mentorship and recruitment opportunities await top teams!', DATE_ADD(CURDATE(), INTERVAL 14 DAY), '09:00:00', '18:00:00', 'Tech Park Seminar Hall & Lab Complex', 150, DATE_ADD(CURDATE(), INTERVAL 10 DAY), NULL, NULL, 'upcoming', NULL),
(2, 'Spandan 2026: Annual Inter-College Cultural Fiesta', 'Cultural', 'A vibrant celebration of music, street play, classical dance, battle of bands and fashion parade. Featuring celebrity guest performances, food carnivals and inter-college championship trophies.', DATE_ADD(CURDATE(), INTERVAL 25 DAY), '10:00:00', '21:00:00', 'Main Campus Open Air Amphitheatre', 500, DATE_ADD(CURDATE(), INTERVAL 20 DAY), NULL, NULL, 'upcoming', NULL),
(3, 'Hands-on Workshop: Generative AI & Cloud Architecture', 'Workshop', 'Master the fundamentals of Large Language Models (LLMs), prompt engineering and scalable cloud deployment with industry architects from leading tech firms. Laptops required.', DATE_ADD(CURDATE(), INTERVAL 7 DAY), '10:00:00', '16:30:00', 'Advanced Computing Lab 304', 60, DATE_ADD(CURDATE(), INTERVAL 5 DAY), NULL, NULL, 'upcoming', NULL),
(4, 'Campus Sports Meet & Athletic Championship', 'Sports', 'Annual inter-departmental tournament covering football, basketball, badminton, table tennis and track & field athletics. Show your sportsmanship and represent your department!', DATE_ADD(CURDATE(), INTERVAL 30 DAY), '08:00:00', '17:00:00', 'University Sports Stadium & Indoor Complex', 300, DATE_ADD(CURDATE(), INTERVAL 22 DAY), NULL, NULL, 'upcoming', NULL),
(5, 'International Conference on Cyber Defense & Ethical Hacking', 'Academic', 'Distinguished cybersecurity researchers and ethical hackers discuss zero-trust architecture, threat hunting and critical infrastructure protection. Paper presentations and live security demonstrations.', DATE_ADD(CURDATE(), INTERVAL 45 DAY), '09:30:00', '17:00:00', 'Auditorium Block A', 200, DATE_ADD(CURDATE(), INTERVAL 35 DAY), NULL, NULL, 'upcoming', NULL);

-- 2. Insert Schedules for CodeSprint 2026 (Event ID 1)
INSERT INTO `schedules` (`event_id`, `activity_name`, `description`, `activity_date`, `start_time`, `end_time`) VALUES
(1, 'Participant Check-in & Team Registration', 'Verification of college IDs, distribution of hackathon kits, badges and Wi-Fi access credentials.', DATE_ADD(CURDATE(), INTERVAL 14 DAY), '08:30:00', '09:30:00'),
(1, 'Opening Ceremony & Problem Statement Unveiling', 'Welcome speech by Head of Department and reveal of the 5 problem tracks.', DATE_ADD(CURDATE(), INTERVAL 14 DAY), '09:30:00', '10:30:00'),
(1, 'Hacking Phase 1: Ideation & Architecture', 'Teams brainstorm and begin prototype development with mentors rotating across bays.', DATE_ADD(CURDATE(), INTERVAL 14 DAY), '10:30:00', '13:00:00'),
(1, 'Mid-Evaluation & Mentorship Review', 'Jury inspects GitHub repositories and evaluates technical feasibility.', DATE_ADD(CURDATE(), INTERVAL 14 DAY), '15:00:00', '16:30:00'),
(1, 'Final Pitching, Demos & Award Ceremony', 'Top 10 finalists present live 3-minute demos to the jury panel followed by trophy distribution.', DATE_ADD(CURDATE(), INTERVAL 14 DAY), '17:00:00', '18:30:00');

-- 3. Insert Schedules for AI Workshop (Event ID 3)
INSERT INTO `schedules` (`event_id`, `activity_name`, `description`, `activity_date`, `start_time`, `end_time`) VALUES
(3, 'Introduction to Transformer Models & Attention', 'Foundational session on deep learning architectures powering modern generative models.', DATE_ADD(CURDATE(), INTERVAL 7 DAY), '10:00:00', '11:45:00'),
(3, 'Hands-on Lab: Fine-tuning & Prompt Pipelines', 'Writing Python scripts with LangChain, vector databases and embedding APIs.', DATE_ADD(CURDATE(), INTERVAL 7 DAY), '12:00:00', '13:30:00'),
(3, 'Cloud Deployment & Model Serving', 'Dockerizing AI microservices and deploying on container platforms.', DATE_ADD(CURDATE(), INTERVAL 7 DAY), '14:30:00', '16:30:00');
