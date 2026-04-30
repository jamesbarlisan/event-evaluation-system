-- SSC Event Evaluation System — MySQL schema
-- Import via phpMyAdmin or: mysql -u root < sql/schema.sql

CREATE DATABASE IF NOT EXISTS ssc_event_eval CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ssc_event_eval;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  student_number VARCHAR(64) NOT NULL UNIQUE,
  role ENUM('admin','student') NOT NULL DEFAULT 'student',
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_name VARCHAR(255) NOT NULL,
  event_date DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE criteria (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE evaluations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  event_id INT UNSIGNED NOT NULL,
  overall_rating TINYINT UNSIGNED NOT NULL,
  comments TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_eval_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_eval_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  INDEX idx_eval_event (event_id),
  INDEX idx_eval_created (created_at),
  INDEX idx_eval_rating (overall_rating)
) ENGINE=InnoDB;

CREATE TABLE evaluation_criterion_scores (
  evaluation_id INT UNSIGNED NOT NULL,
  criterion_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (evaluation_id, criterion_id),
  CONSTRAINT fk_ecs_eval FOREIGN KEY (evaluation_id) REFERENCES evaluations(id) ON DELETE CASCADE,
  CONSTRAINT fk_ecs_crit FOREIGN KEY (criterion_id) REFERENCES criteria(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Seed admin: student_number admin / password Admin@123
INSERT INTO users (name, student_number, role, password) VALUES
('SSC System Admin', 'ADMIN001', 'admin', '$2y$10$adaOZRFmJc5hg3B2P6Y2TuJDDM3klCPgYiiMciERZ.L.usuPstPni');

INSERT INTO criteria (name, sort_order, active) VALUES
('Organization', 1, 1),
('Program Flow', 2, 1),
('Speakers', 3, 1),
('Venue', 4, 1);

INSERT INTO events (event_name, event_date) VALUES
('Leadership Summit 2026', '2026-03-15'),
('Sports Fest Opening', '2026-04-02'),
('Academic Week Culmination', '2026-05-20');
