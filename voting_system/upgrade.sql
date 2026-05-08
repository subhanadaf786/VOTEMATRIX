-- VoteMatrix Complete Upgrade SQL
-- J J Magdum College of Engineering | AI & DS
-- Developer: Subhan Nadaf
-- Run this in phpMyAdmin SQL tab

USE voting_system;

-- Set IST timezone
SET time_zone = '+05:30';

-- Add receipt_id to votes
ALTER TABLE votes ADD COLUMN IF NOT EXISTS receipt_id VARCHAR(20) UNIQUE;

-- Add photo and phone to voters
ALTER TABLE voters ADD COLUMN IF NOT EXISTS photo VARCHAR(255) DEFAULT 'default.png';
ALTER TABLE voters ADD COLUMN IF NOT EXISTS phone VARCHAR(20) DEFAULT NULL;
ALTER TABLE voters ADD COLUMN IF NOT EXISTS duplicate_attempts INT DEFAULT 0;
ALTER TABLE voters ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45) DEFAULT NULL;
ALTER TABLE voters ADD COLUMN IF NOT EXISTS emotion VARCHAR(20) DEFAULT NULL;
ALTER TABLE voters ADD COLUMN IF NOT EXISTS is_demo TINYINT(1) DEFAULT 0;

-- Add photo to candidates
ALTER TABLE candidates ADD COLUMN IF NOT EXISTS photo VARCHAR(255) DEFAULT 'default.png';
ALTER TABLE candidates ADD COLUMN IF NOT EXISTS is_nota TINYINT(1) DEFAULT 0;

-- Update elections status to support paused + demo
ALTER TABLE elections MODIFY COLUMN status ENUM('open','paused','closed') DEFAULT 'open';
ALTER TABLE elections ADD COLUMN IF NOT EXISTS is_demo TINYINT(1) DEFAULT 0;
ALTER TABLE elections ADD COLUMN IF NOT EXISTS blind_mode TINYINT(1) DEFAULT 0;
ALTER TABLE elections ADD COLUMN IF NOT EXISTS randomize_order TINYINT(1) DEFAULT 0;
ALTER TABLE elections ADD COLUMN IF NOT EXISTS auto_declare TINYINT(1) DEFAULT 1;
ALTER TABLE elections ADD COLUMN IF NOT EXISTS rules TEXT DEFAULT NULL;
ALTER TABLE elections ADD COLUMN IF NOT EXISTS winner_declared TINYINT(1) DEFAULT 0;
ALTER TABLE elections ADD COLUMN IF NOT EXISTS winner_id INT DEFAULT NULL;
ALTER TABLE elections ADD COLUMN IF NOT EXISTS declared_at TIMESTAMP NULL;

-- Suspicious activity log
CREATE TABLE IF NOT EXISTS suspicious_activity (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voter_id INT,
    ip_address VARCHAR(45),
    action VARCHAR(100),
    details TEXT,
    severity ENUM('low','medium','high') DEFAULT 'low',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Notifications table
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info','success','warning','danger') DEFAULT 'info',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Admin activity log
CREATE TABLE IF NOT EXISTS admin_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    admin_name VARCHAR(100),
    action VARCHAR(255) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Emotion feedback table
CREATE TABLE IF NOT EXISTS emotion_feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voter_id INT,
    emotion VARCHAR(20),
    election_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Generate receipt IDs for existing votes
UPDATE votes SET receipt_id = CONCAT('VT', LPAD(id, 6, '0')) WHERE receipt_id IS NULL;

-- Insert default notifications
INSERT IGNORE INTO notifications (title, message, type) VALUES
('🗳️ Voting Started', 'The election is now open. Cast your vote securely!', 'success'),
('🔒 Your vote is secure', 'VoteMatrix uses end-to-end encryption for all votes.', 'info');

-- Add NOTA candidate to existing elections (optional, admin can enable)
-- INSERT INTO candidates (election_id, name, party, bio, is_nota) VALUES (1, 'NOTA', 'None of the Above', 'Select if you do not wish to vote for any candidate', 1);
