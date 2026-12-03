CREATE DATABASE IF NOT EXISTS visitor_slideshow
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE visitor_slideshow;

CREATE TABLE IF NOT EXISTS visitors (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  visitor_name VARCHAR(80) NOT NULL,
  visitor_code VARCHAR(32) NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(40) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS photos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  visitor_id INT UNSIGNED NULL,
  title VARCHAR(100) NOT NULL,
  visitor_name VARCHAR(80) NULL,
  image_name VARCHAR(255) NOT NULL,
  status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  consent_given TINYINT(1) NOT NULL DEFAULT 0,
  consent_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_status_created (status, created_at),
  INDEX idx_visitor_id (visitor_id),
  CONSTRAINT fk_photos_visitor FOREIGN KEY (visitor_id)
    REFERENCES visitors(id) ON DELETE SET NULL
) ENGINE=InnoDB;
