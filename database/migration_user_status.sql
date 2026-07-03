-- Add user status for ban/unban
USE collab_notes;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS status ENUM('active', 'banned') NOT NULL DEFAULT 'active' AFTER role;
