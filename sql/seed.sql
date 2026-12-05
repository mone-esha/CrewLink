-- sql/seed.sql
-- Demo data for CrewLink. Import after schema.sql.
-- Passwords (for demo):
--   admin@crewlink.test      / admin123
--   organizer@crewlink.test  / organizer123
--   volunteer1@crewlink.test / volunteer123
--   volunteer2@crewlink.test / volunteer123
--   volunteer3@crewlink.test / volunteer123
--
-- This seed demonstrates:
--   - a FULL role (Setup Crew @ Event 1: 3/3)
--   - open slots (Cleanup Crew, all Event 2 roles)
--   - an overlap scenario (Event 2: Setup Crew 08–11 overlaps First Aid 07–11 and Water Station 07:30–10:30)
--   - a no-show (Vince on Event 1 Setup Crew; Vera on Event 2 First Aid)
--   - a volunteer at the no-show limit (volunteer3 with no_show_count=3)
--   - mixed application statuses (accepted / rejected / pending)
--   - a pinned crew announcement and a role announcement

SET NAMES utf8mb4;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE checkins;
TRUNCATE TABLE applications;
TRUNCATE TABLE announcements;
TRUNCATE TABLE roles;
TRUNCATE TABLE events;
TRUNCATE TABLE users;
TRUNCATE TABLE ai_requests;
TRUNCATE TABLE login_attempts;
SET FOREIGN_KEY_CHECKS = 1;

-- Users
-- no_show_count: volunteer3 is at the limit (3); volunteer2 has 1 real no-show.
INSERT INTO users (id, name, email, password_hash, role, no_show_count) VALUES
(1, 'Admin User',       'admin@crewlink.test',      '$2y$12$ftdd4x23AYbdXkpiHdHIu.vnH/zPnWhXayBBfxyklGfZG8R4QBMtq',      'admin',     0),
(2, 'Olivia Organizer', 'organizer@crewlink.test',  '$2y$12$tpN98Mx38HNNzytsUc5cs.1D0Au34R2ZfftEZWLRO0hkCRYEdyeji',  'organizer', 0),
(3, 'Victor Volunteer', 'volunteer1@crewlink.test', '$2y$12$wa64RBgHxz5EIKNw.z97T.7NCOZher.MKl3j0WyzveskQiMzgh0yC',  'volunteer', 0),
(4, 'Vera Volunteer',   'volunteer2@crewlink.test', '$2y$12$wa64RBgHxz5EIKNw.z97T.7NCOZher.MKl3j0WyzveskQiMzgh0yC',  'volunteer', 1),
(5, 'Vince Volunteer',  'volunteer3@crewlink.test', '$2y$12$wa64RBgHxz5EIKNw.z97T.7NCOZher.MKl3j0WyzveskQiMzgh0yC',  'volunteer', 3);

-- Events
INSERT INTO events (id, organizer_id, title, location, event_date, description, status) VALUES
(1, 2, 'Community Cleanup Day', 'Riverside Park',
 '2025-11-15 08:00:00',
 'Help clean up the riverside. Gloves and bags provided. Wear closed shoes.', 'closed'),
(2, 2, 'Charity Fun Run', 'City Stadium',
 '2026-12-12 07:00:00',
 'Annual 5K fundraiser. Roles for check-in, water stations, and first aid.', 'open');

-- Roles
-- Event 1: Setup Crew is FULL (3 slots, 3 accepted). Cleanup has 2 left.
-- Event 2: all open; Setup Crew 08–11 overlaps First Aid and Water Station.
INSERT INTO roles (id, event_id, name, slots_needed, shift_start, shift_end) VALUES
(1, 1, 'Setup Crew',     3, '2025-11-15 07:00:00', '2025-11-15 10:00:00'),
(2, 1, 'Cleanup Crew',   4, '2025-11-15 10:00:00', '2025-11-15 13:00:00'),
(3, 2, 'Check-in Desk',  2, '2026-12-12 06:30:00', '2026-12-12 09:00:00'),
(4, 2, 'First Aid',      1, '2026-12-12 07:00:00', '2026-12-12 11:00:00'),
(5, 2, 'Water Station',  3, '2026-12-12 07:30:00', '2026-12-12 10:30:00'),
(6, 2, 'Setup Crew',     3, '2026-12-12 08:00:00', '2026-12-12 11:00:00');

-- Applications
INSERT INTO applications (id, role_id, volunteer_id, status, applied_at) VALUES
-- Event 1 Setup Crew: full (3 accepted)
(1, 1, 3, 'accepted', '2025-11-01 10:00:00'),
(2, 1, 4, 'accepted', '2025-11-01 10:05:00'),
(3, 1, 5, 'accepted', '2025-11-01 10:10:00'),
-- Event 1 Cleanup Crew: 1 rejected, 1 accepted
(4, 2, 3, 'rejected', '2025-11-02 09:00:00'),
(5, 2, 4, 'accepted', '2025-11-02 09:15:00'),
-- Event 2: pending and accepted
(6, 3, 5, 'pending',  '2025-11-10 12:00:00'),
(7, 4, 4, 'accepted', '2025-11-10 12:05:00'),
(8, 5, 3, 'accepted', '2025-11-10 12:10:00');

-- Checkins
-- Event 1: Victor and Vera present on Setup; Vince no-show on Setup; Vera present on Cleanup.
-- Event 2: Vera no-show on First Aid.
INSERT INTO checkins (application_id, checked_in_at, checked_out_at, status) VALUES
(1, '2025-11-15 07:05:00', '2025-11-15 10:02:00', 'present'),
(2, '2025-11-15 07:12:00', '2025-11-15 10:04:00', 'present'),
(3, NULL,                  NULL,                  'no_show'),
(5, '2025-11-15 10:06:00', '2025-11-15 13:01:00', 'present'),
(7, NULL,                  NULL,                  'no_show');

-- Announcements
INSERT INTO announcements (id, event_id, author_id, role_id, title, body, audience, is_pinned) VALUES
(1, 2, 2, NULL, 'Welcome volunteers!',
 'Thanks for signing up. Meet at the main gate 15 minutes before your shift. Bring a water bottle.', 'crew', 1),
(2, 2, 2, 4, 'First Aid team — meet the medic',
 'First aid volunteers: meet Sam at the medic tent at 06:45 for a briefing. Bring your kit.', 'role', 0),
(3, 1, 2, NULL, 'Cleanup Day wrap-up',
 'Thank you to everyone who came out. If you found lost items, they are at the park office.', 'crew', 0);