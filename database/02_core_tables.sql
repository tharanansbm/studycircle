-- StudyCircle shared tables (run AFTER 01_users.sql)
-- Local XAMPP : open phpMyAdmin, select the `studycircle` database, then Import this file.
-- Hosting     : select your hosting database first (you cannot create databases there), then Import.
-- Do NOT edit a table that belongs to another module without telling its owner.

SET FOREIGN_KEY_CHECKS = 0;

-- ===== Notes (Members 2 and 3) =====
CREATE TABLE IF NOT EXISTS subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS materials (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject_id INT NOT NULL,
  uploader_id INT NOT NULL,
  title VARCHAR(150) NOT NULL,
  description TEXT,
  file_path VARCHAR(255) NOT NULL,          -- stored (unique) file name inside /uploads
  original_name VARCHAR(255) NOT NULL,      -- name shown to the user on download
  file_type VARCHAR(20) DEFAULT NULL,       -- pdf, docx, pptx, zip ...
  file_size INT UNSIGNED DEFAULT 0,         -- bytes
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  reject_reason VARCHAR(255) DEFAULT NULL,
  download_count INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_materials_subject (subject_id),
  INDEX idx_materials_status (status),
  CONSTRAINT fk_materials_subject  FOREIGN KEY (subject_id)  REFERENCES subjects(id) ON DELETE RESTRICT,
  CONSTRAINT fk_materials_uploader FOREIGN KEY (uploader_id) REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===== Ratings and Comments (Member 5) =====
CREATE TABLE IF NOT EXISTS material_ratings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  material_id INT NOT NULL,
  user_id INT NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,         -- 1 to 5 (validate in PHP)
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_rating_once (material_id, user_id),
  CONSTRAINT fk_ratings_material FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE CASCADE,
  CONSTRAINT fk_ratings_user     FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS material_comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  material_id INT NOT NULL,
  user_id INT NOT NULL,
  comment TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_comments_material (material_id),
  CONSTRAINT fk_comments_material FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE CASCADE,
  CONSTRAINT fk_comments_user     FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===== Forum (Member 4) =====
CREATE TABLE IF NOT EXISTS forum_questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  subject_id INT DEFAULT NULL,
  title VARCHAR(200) NOT NULL,
  body TEXT NOT NULL,
  status ENUM('visible','hidden') NOT NULL DEFAULT 'visible',   -- admin moderation
  accepted_answer_id INT DEFAULT NULL,                          -- optional "accepted answer"
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_questions_subject (subject_id),
  CONSTRAINT fk_questions_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  CONSTRAINT fk_questions_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS forum_answers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  question_id INT NOT NULL,
  user_id INT NOT NULL,
  body TEXT NOT NULL,
  status ENUM('visible','hidden') NOT NULL DEFAULT 'visible',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_answers_question (question_id),
  CONSTRAINT fk_answers_question FOREIGN KEY (question_id) REFERENCES forum_questions(id) ON DELETE CASCADE,
  CONSTRAINT fk_answers_user     FOREIGN KEY (user_id)     REFERENCES users(id)           ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===== Study Groups and Sessions (Team Leader) =====
CREATE TABLE IF NOT EXISTS study_groups (
  id INT AUTO_INCREMENT PRIMARY KEY,
  owner_id INT NOT NULL,
  subject_id INT DEFAULT NULL,
  name VARCHAR(120) NOT NULL,
  description TEXT,
  max_members INT UNSIGNED NOT NULL DEFAULT 10,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_groups_owner   FOREIGN KEY (owner_id)   REFERENCES users(id)    ON DELETE CASCADE,
  CONSTRAINT fk_groups_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS group_members (
  id INT AUTO_INCREMENT PRIMARY KEY,
  group_id INT NOT NULL,
  user_id INT NOT NULL,
  joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_member_once (group_id, user_id),
  CONSTRAINT fk_gm_group FOREIGN KEY (group_id) REFERENCES study_groups(id) ON DELETE CASCADE,
  CONSTRAINT fk_gm_user  FOREIGN KEY (user_id)  REFERENCES users(id)        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS study_sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  group_id INT NOT NULL,
  created_by INT NOT NULL,
  topic VARCHAR(150) NOT NULL,
  session_date DATE NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME DEFAULT NULL,
  location VARCHAR(200) DEFAULT NULL,       -- room or meeting link
  status ENUM('scheduled','cancelled') NOT NULL DEFAULT 'scheduled',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_sessions_date (session_date),
  CONSTRAINT fk_sessions_group FOREIGN KEY (group_id)   REFERENCES study_groups(id) ON DELETE CASCADE,
  CONSTRAINT fk_sessions_user  FOREIGN KEY (created_by) REFERENCES users(id)        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- Starter subjects (Member 2 can edit or delete these from the admin page)
INSERT IGNORE INTO subjects (code, name, description) VALUES
 ('WAD',  'Web and Mobile Application Development', 'HTML, CSS, JavaScript, PHP, MySQL'),
 ('DBMS', 'Database Management Systems',            'SQL, normalisation, transactions'),
 ('OOP',  'Object Oriented Programming',            'Classes, inheritance, polymorphism'),
 ('DSA',  'Data Structures and Algorithms',         'Lists, trees, sorting, searching'),
 ('NET',  'Computer Networks',                      'TCP/IP, routing, network security');
