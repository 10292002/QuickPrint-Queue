CREATE DATABASE IF NOT EXISTS quickprint_queue CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quickprint_queue;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student','staff') NOT NULL DEFAULT 'student',
  gender ENUM('female','male','other','unspecified') NOT NULL DEFAULT 'unspecified',
  contact_no VARCHAR(20) NOT NULL DEFAULT '',
  course_section VARCHAR(80) NOT NULL DEFAULT '',
  printed_jobs INT UNSIGNED NOT NULL DEFAULT 0,
  printed_copies INT UNSIGNED NOT NULL DEFAULT 0,
  rules_accepted_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS print_jobs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  queue_no VARCHAR(12) NOT NULL UNIQUE,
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
  pay_ref VARCHAR(20) NOT NULL DEFAULT '',
  pay_status ENUM('none','submitted','verified') NOT NULL DEFAULT 'none',
  estimated_ready DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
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

CREATE TABLE IF NOT EXISTS settings (
  name VARCHAR(40) PRIMARY KEY,
  value VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS claims (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  job_id INT UNSIGNED NOT NULL UNIQUE,
  queue_no VARCHAR(12) NOT NULL,
  user_name VARCHAR(100) NOT NULL,
  file_name VARCHAR(255) NOT NULL,
  copies SMALLINT UNSIGNED NOT NULL,
  pages SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  print_color ENUM('bw','color') NOT NULL,
  amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  claimed_at DATETIME NOT NULL,
  KEY idx_claimed (claimed_at)
) ENGINE=InnoDB;

INSERT IGNORE INTO claims (job_id, queue_no, user_name, file_name, copies, print_color, claimed_at)
SELECT p.id, p.queue_no, u.name, p.file_name, p.copies, p.print_color, p.updated_at FROM print_jobs p JOIN users u ON u.id = p.user_id WHERE p.status = 'completed';

INSERT IGNORE INTO settings (name, value) VALUES ('price_bw', '0'), ('price_color', '0');

ALTER TABLE users
  ADD no_shows SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  ADD banned_until DATETIME DEFAULT NULL;

CREATE TABLE IF NOT EXISTS notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  message VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_user (user_id, created_at),
  CONSTRAINT fk_notice_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
