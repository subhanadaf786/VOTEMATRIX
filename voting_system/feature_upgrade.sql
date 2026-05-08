-- Feature Upgrade SQL
USE voting_system;

-- Add emotion feedback to votes
ALTER TABLE votes ADD COLUMN IF NOT EXISTS emotion VARCHAR(10) DEFAULT NULL;

-- Add NOTA support to candidates (is_nota flag)
ALTER TABLE candidates ADD COLUMN IF NOT EXISTS is_nota TINYINT(1) DEFAULT 0;

-- Add election rules table
CREATE TABLE IF NOT EXISTS election_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    election_id INT NOT NULL,
    rule_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Add system settings table if not exists
CREATE TABLE IF NOT EXISTS system_settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default settings
INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES
('blind_voting_mode', '0'),
('randomize_candidates', '1'),
('keyboard_shortcuts', '1'),
('vote_sound', '1'),
('show_influence_meter', '1'),
('nota_enabled', '1');

-- Insert default rules for existing elections
INSERT IGNORE INTO election_rules (election_id, rule_text)
SELECT id, 'Each voter can cast only one vote per election.' FROM elections;
INSERT IGNORE INTO election_rules (election_id, rule_text)
SELECT id, 'Votes are anonymous and encrypted.' FROM elections;
INSERT IGNORE INTO election_rules (election_id, rule_text)
SELECT id, 'Results are declared after voting closes.' FROM elections;
INSERT IGNORE INTO election_rules (election_id, rule_text)
SELECT id, 'NOTA (None of the Above) option is available.' FROM elections;
