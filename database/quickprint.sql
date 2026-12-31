CREATE DATABASE IF NOT EXISTS quickprint_queue CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quickprint_queue;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student','staff') NOT NULL DEFAULT 'student',
  rules_accepted_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS print_jobs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  queue_no VARCHAR(12) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  file_name VARCHAR(255) NOT NULL,
  stored_name VARCHAR(255) NOT NULL,
  file_size INT UNSIGNED NOT NULL,
  copies TINYINT UNSIGNED NOT NULL DEFAULT 1,
  paper_size ENUM('A4','Short','Long') NOT NULL DEFAULT 'A4',
  print_color ENUM('bw','color') NOT NULL DEFAULT 'bw',
  sides ENUM('single','double') NOT NULL DEFAULT 'single',
  status ENUM('queued','printing','ready','completed','cancelled') NOT NULL DEFAULT 'queued',
  notes VARCHAR(255) DEFAULT NULL,
  estimated_ready DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_queue_no (queue_no),
  KEY idx_status (status),
  CONSTRAINT fk_jobs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_attempt (email, ip, created_at)
) ENGINE=InnoDB;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS gender ENUM('female','male','other','unspecified') NOT NULL DEFAULT 'unspecified',
  ADD COLUMN IF NOT EXISTS contact_no VARCHAR(20) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS course_section VARCHAR(80) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS printed_jobs INT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS printed_copies INT UNSIGNED NOT NULL DEFAULT 0;

UPDATE users u SET
  printed_jobs = (SELECT COUNT(*) FROM print_jobs p WHERE p.user_id = u.id AND p.status = 'completed'),
  printed_copies = (SELECT COALESCE(SUM(p.copies), 0) FROM print_jobs p WHERE p.user_id = u.id AND p.status = 'completed');

UPDATE users SET rules_accepted_at = NULL WHERE role = 'student';

CREATE TABLE IF NOT EXISTS settings (name VARCHAR(40) PRIMARY KEY, value VARCHAR(100) NOT NULL) ENGINE=InnoDB;
INSERT IGNORE INTO settings (name, value) VALUES ('down_payment_copies', '20');
ALTER TABLE print_jobs
  ADD COLUMN IF NOT EXISTS pay_ref VARCHAR(20) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS pay_status ENUM('none','submitted','verified') NOT NULL DEFAULT 'none';