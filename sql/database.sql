-- Import this in phpMyAdmin (Import tab) or paste into the SQL tab
CREATE DATABASE IF NOT EXISTS jasin_mini_zoo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE jasin_mini_zoo;

CREATE TABLE IF NOT EXISTS users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name     VARCHAR(150) NOT NULL,
  gender        ENUM('Male','Female') NOT NULL,
  date_of_birth DATE NOT NULL,
  nationality   VARCHAR(80)  NOT NULL,
  phone         VARCHAR(20)  NOT NULL,
  ic_number     VARCHAR(20)  NOT NULL UNIQUE,
  profile_pic   VARCHAR(255) DEFAULT NULL,
  ic_pic        VARCHAR(255) DEFAULT NULL,
  role          ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
