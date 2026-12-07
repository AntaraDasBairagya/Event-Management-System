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
  `avatar` LONGBLOB NULL,
  `avatar_type` VARCHAR(100) NULL,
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
