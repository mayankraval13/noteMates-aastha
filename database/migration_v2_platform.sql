-- Platform restructure: semesters, subjects, sections, admin, discussions
USE collab_notes;

-- User roles
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS role ENUM('student', 'admin') NOT NULL DEFAULT 'student' AFTER password_hash;

-- Subjects per semester (1-8)
CREATE TABLE IF NOT EXISTS subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  semester_number TINYINT NOT NULL,
  name VARCHAR(150) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_semester_subject (semester_number, name),
  CHECK (semester_number BETWEEN 1 AND 8)
);

-- Sections per subject (Assignments, PPTs, PYQs, etc.)
CREATE TABLE IF NOT EXISTS sections (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject_id INT NOT NULL,
  name VARCHAR(100) NOT NULL,
  sort_order INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_subject_section (subject_id, name),
  CONSTRAINT fk_sections_subject
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
);

-- Link materials to sections
ALTER TABLE notes
  ADD COLUMN IF NOT EXISTS section_id INT DEFAULT NULL;

-- Add FK only if not present (MySQL 8 may error on duplicate; safe to run once)
SET @fk_exists = (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = 'collab_notes'
    AND TABLE_NAME = 'notes'
    AND CONSTRAINT_NAME = 'fk_notes_section'
);
SET @sql = IF(@fk_exists = 0,
  'ALTER TABLE notes ADD CONSTRAINT fk_notes_section FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE SET NULL',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Richer AI context for grading
ALTER TABLE questions
  ADD COLUMN IF NOT EXISTS source_context TEXT DEFAULT NULL;

-- Community discussion rooms
CREATE TABLE IF NOT EXISTS discussions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  semester_number TINYINT DEFAULT NULL,
  created_by INT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_discussions_user
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS discussion_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  discussion_id INT NOT NULL,
  user_id INT DEFAULT NULL,
  username VARCHAR(100) NOT NULL,
  content TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_discussion (discussion_id),
  CONSTRAINT fk_messages_discussion
    FOREIGN KEY (discussion_id) REFERENCES discussions(id) ON DELETE CASCADE,
  CONSTRAINT fk_messages_user
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Default admin account (change password after first login)
-- Email: admin@indusuni.ac.in  |  Password: Admin@NoteMates2026
INSERT INTO users (name, email, password_hash, role)
VALUES (
  'Administrator',
  'admin@indusuni.ac.in',
  '$2y$10$HPQH7H0/Pipm4AZJHBKp4u49xBDKRxmNqsOjtgBjQhzTsK46hJm.G',
  'admin'
)
ON DUPLICATE KEY UPDATE role = 'admin', password_hash = VALUES(password_hash);

-- Seed a default discussion room
INSERT INTO discussions (title, semester_number, created_by)
SELECT 'General Campus Discussion', NULL, u.id
FROM users u
WHERE u.email = 'admin@indusuni.ac.in'
  AND NOT EXISTS (SELECT 1 FROM discussions LIMIT 1)
LIMIT 1;
