-- ============================================
-- Dorm Roommate Matcher - Database Schema
-- ============================================
-- Run this file first in phpMyAdmin / MySQL CLI
-- to create the database and table before using
-- the application.

CREATE DATABASE IF NOT EXISTS dorm_matcher;
USE dorm_matcher;

CREATE TABLE IF NOT EXISTS students (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    full_name      VARCHAR(100)  NOT NULL,
    email          VARCHAR(100)  NOT NULL UNIQUE,
    age            INT           NOT NULL,
    gender         ENUM('Male','Female','Other') NOT NULL,
    branch         VARCHAR(100)  NOT NULL,
    year_of_study  INT           NOT NULL,
    budget         INT           NOT NULL,
    sleep_schedule ENUM('Early Bird','Night Owl') NOT NULL,
    cleanliness    ENUM('Very Clean','Moderate','Messy') NOT NULL,
    smoking        ENUM('Smoker','Non-Smoker') NOT NULL,
    study_habit    ENUM('Study in Room','Study in Library') NOT NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sample data so the app has something to show immediately
INSERT INTO students
(full_name, email, age, gender, branch, year_of_study, budget, sleep_schedule, cleanliness, smoking, study_habit)
VALUES
('Arjun Kumar', 'arjun@example.com', 20, 'Male', 'Computer Science', 3, 6000, 'Night Owl', 'Moderate', 'Non-Smoker', 'Study in Room'),
('Rahul Sharma', 'rahul@example.com', 21, 'Male', 'Mechanical', 3, 6500, 'Night Owl', 'Moderate', 'Non-Smoker', 'Study in Library'),
('Priya Singh', 'priya@example.com', 19, 'Female', 'Electronics', 2, 5500, 'Early Bird', 'Very Clean', 'Non-Smoker', 'Study in Library'),
('Sneha Reddy', 'sneha@example.com', 20, 'Female', 'Computer Science', 2, 5800, 'Early Bird', 'Very Clean', 'Non-Smoker', 'Study in Room'),
('Vikram Rao', 'vikram@example.com', 22, 'Male', 'Civil', 4, 7000, 'Night Owl', 'Messy', 'Smoker', 'Study in Room');
