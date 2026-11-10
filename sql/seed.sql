

SET NAMES utf8mb4;


SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE checkins;
TRUNCATE TABLE applications;
TRUNCATE TABLE announcements;
TRUNCATE TABLE roles;
TRUNCATE TABLE events;
TRUNCATE TABLE users;
SET FOREIGN_KEY_CHECKS = 1;


INSERT INTO users (id, name, email, password_hash, role, no_show_count) VALUES
(1, 'Admin User',      'admin@crewlink.test',      '$2y$12$f.vK/w/qpZYNh6pbLhTiJ.AkQJQLTCFMidiE/rqsR/6mFOCmoxoJe',      'admin',     0),
(2, 'Olivia Organizer','organizer@crewlink.test',  '$2y$12$El0G3aRGNvEgY76EePQou.pVtzT7n5cbHVOkZyi9ED1PgfBxDSK6C',  'organizer', 0),
(3, 'Victor Volunteer','volunteer1@crewlink.test', '$2y$12$Ghj6yIocCWyh4SkikmG0P.t91nV9Lwpq9ZE9VwzSLGVHMk2HkOPpO',  'volunteer', 0),
(4, 'Vera Volunteer',  'volunteer2@crewlink.test', '$2y$12$Ghj6yIocCWyh4SkikmG0P.t91nV9Lwpq9ZE9VwzSLGVHMk2HkOPpO',  'volunteer', 0),
(5, 'Vince Volunteer', 'volunteer3@crewlink.test', '$2y$12$Ghj6yIocCWyh4SkikmG0P.t91nV9Lwpq9ZE9VwzSLGVHMk2HkOPpO',  'volunteer', 0);

INSERT INTO events (id, organizer_id, title, location, event_date, description, status) VALUES
(1, 2, 'Community Cleanup Day', 'Riverside Park',
    '2026-12-05 08:00:00', 'Help clean up the riverside. Gloves provided.', 'open'),
(2, 2, 'Charity Fun Run', 'City Stadium',
    '2026-12-12 07:00:00', 'Annual 5K fundraiser. Roles for check-in, water stations, and first aid.', 'open');


INSERT INTO roles (id, event_id, name, slots_needed, shift_start, shift_end) VALUES
(1, 1, 'Setup Crew',      3, '2026-12-05 07:00:00', '2026-12-05 10:00:00'),
(2, 1, 'Cleanup Crew',    4, '2026-12-05 10:00:00', '2026-12-05 13:00:00'),
(3, 2, 'Check-in Desk',   2, '2026-12-12 06:30:00', '2026-12-12 09:00:00'),
(4, 2, 'First Aid',       1, '2026-12-12 07:00:00', '2026-12-12 11:00:00'),
(5, 2, 'Water Station',   3, '2026-12-12 07:30:00', '2026-12-12 10:30:00');


INSERT INTO applications (id, role_id, volunteer_id, status) VALUES
(1, 1, 3, 'accepted'),
(2, 2, 4, 'pending'),
(3, 4, 5, 'pending');


INSERT INTO announcements (id, event_id, author_id, role_id, title, body, audience, is_pinned) VALUES
(1, 2, 2, NULL, 'Welcome volunteers!',
    'Thanks for signing up. Meet at the main gate 15 minutes before your shift.', 'crew', 1);