-- Demo content shared by both databases. The admin user is created by bin/init-db.php
-- from ADMIN_EMAIL / ADMIN_PASSWORD so no password hash lives in the repo.

INSERT INTO settings (id, value) VALUES ('debug_status', 'inactive');

INSERT INTO pages (id, user_id, slug, label, title, header, body) VALUES
    (1, 1, 'home', 'Home', 'Home', 'Welcome to AtomCMS', '<p>This page is stored in the database. Sign in to the admin to edit it.</p>'),
    (2, 1, 'about', 'About', 'About', 'About this site', '<p>AtomCMS is a small PHP content management system with a public site and an admin dashboard.</p>'),
    (3, 1, 'contact', 'Contact', 'Contact', 'Contact', 'Plain-text bodies are wrapped in a paragraph automatically.');
