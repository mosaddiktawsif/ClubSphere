-- ClubSphere test seed data (run AFTER database.sql)
-- phpMyAdmin -> clubsphere_db -> SQL tab -> paste -> Go
-- Passwords:  admin1 = Admin@123   |   everyone else = Member@123
-- WARNING: this wipes ALL club data (users, teams, tournaments, fund, ...). Use on a dev DB only.

USE clubsphere_db;

SET FOREIGN_KEY_CHECKS = 0;
DELETE FROM announcements;
DELETE FROM inventory;
DELETE FROM match_submissions;
DELETE FROM matches;
DELETE FROM tournament_registrations;
DELETE FROM team_applications;
DELETE FROM teams;
DELETE FROM club_fund;
DELETE FROM tournaments;
DELETE FROM user_profiles;
DELETE FROM users;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO users (username, email, password_hash, role, status, joined_date) VALUES
('admin1',        'admin1@clubsphere.test',     '$2y$10$TH2SHANuxm9G1Us1WDtdHO5SweOVHbxxb.nxO9XSv8NAeQj6Bkq5K', 'admin',     'approved', NOW()),
('member1',       'member1@clubsphere.test',    '$2y$10$XyGnCryPcTNf0nw4KqFpF.90bokJbEd/p9DwEEjgsjjKaIlXGeGLK', 'member',    'approved', NOW()),
('member2',       'member2@clubsphere.test',    '$2y$10$XyGnCryPcTNf0nw4KqFpF.90bokJbEd/p9DwEEjgsjjKaIlXGeGLK', 'member',    'approved', NOW()),
('captain1',      'captain1@clubsphere.test',   '$2y$10$XyGnCryPcTNf0nw4KqFpF.90bokJbEd/p9DwEEjgsjjKaIlXGeGLK', 'captain',   'approved', NOW()),
('captain2',      'captain2@clubsphere.test',   '$2y$10$XyGnCryPcTNf0nw4KqFpF.90bokJbEd/p9DwEEjgsjjKaIlXGeGLK', 'captain',   'approved', NOW()),
('captain3',      'captain3@clubsphere.test',   '$2y$10$XyGnCryPcTNf0nw4KqFpF.90bokJbEd/p9DwEEjgsjjKaIlXGeGLK', 'captain',   'approved', NOW()),
('moderator1',    'moderator1@clubsphere.test', '$2y$10$XyGnCryPcTNf0nw4KqFpF.90bokJbEd/p9DwEEjgsjjKaIlXGeGLK', 'moderator', 'approved', NOW()),
('pending_user',  'pending@clubsphere.test',    '$2y$10$XyGnCryPcTNf0nw4KqFpF.90bokJbEd/p9DwEEjgsjjKaIlXGeGLK', 'member',    'pending',  NOW()),
('rejected_user', 'rejected@clubsphere.test',   '$2y$10$XyGnCryPcTNf0nw4KqFpF.90bokJbEd/p9DwEEjgsjjKaIlXGeGLK', 'member',    'rejected', NOW());

INSERT INTO teams (name, captain_id)
SELECT 'Phoenix Esports', id FROM users WHERE username = 'captain1';
INSERT INTO teams (name, captain_id)
SELECT 'Night Owls', id FROM users WHERE username = 'captain2';
INSERT INTO teams (name, captain_id)
SELECT 'Crimson Tide', id FROM users WHERE username = 'captain3';

-- member2 is already on Phoenix; member1 has a pending application to Night Owls
INSERT INTO team_applications (team_id, user_id, status, applied_at)
SELECT t.id, u.id, 'accepted', NOW() FROM teams t, users u WHERE t.name = 'Phoenix Esports' AND u.username = 'member2';
INSERT INTO team_applications (team_id, user_id, status, applied_at)
SELECT t.id, u.id, 'pending', NOW() FROM teams t, users u WHERE t.name = 'Night Owls' AND u.username = 'member1';

INSERT INTO tournaments (title, game_type, start_date, end_date, prize_pool, region, rules, status, created_by)
SELECT 'Winter Valorant Cup', 'VALORANT', '2027-01-10', '2027-01-20', 500.00, 'Dhaka',
       'Single elimination, best of one. Captains must upload a screenshot of the final scoreboard.', 'upcoming', id
FROM users WHERE username = 'admin1';

INSERT INTO club_fund (type, description, amount, transaction_date, created_by)
SELECT 'income', 'Sponsorship - Local cafe', 5000.00, NOW(), id FROM users WHERE username = 'admin1';
INSERT INTO club_fund (type, description, amount, transaction_date, created_by)
SELECT 'expense', 'Router and cables', 1200.00, NOW(), id FROM users WHERE username = 'admin1';

INSERT INTO inventory (item_name, serial_number, condition_status, updated_at) VALUES
('Logitech G Pro Mouse', 'LG-0001', 'Good', NOW()),
('HyperX Cloud II Headset', 'HX-0002', 'New', NOW());

INSERT INTO announcements (title, content, posted_by, created_at)
SELECT 'Welcome to ClubSphere', 'Registrations for the Winter Valorant Cup are now open. Captains, enroll your teams!', id, NOW()
FROM users WHERE username = 'moderator1';
