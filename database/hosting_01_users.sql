-- Same as 01_users.sql but WITHOUT "CREATE DATABASE" and "USE" (free hosts do not allow them).
-- On hosting: create the database in the control panel, open phpMyAdmin, select that database, then Import this file,
-- then import 02_core_tables.sql.
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id VARCHAR(20) NOT NULL UNIQUE,
  full_name VARCHAR(100) NOT NULL,
  dob DATE NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  whatsapp VARCHAR(20) NOT NULL,
  programme VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student','admin') NOT NULL DEFAULT 'student',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
