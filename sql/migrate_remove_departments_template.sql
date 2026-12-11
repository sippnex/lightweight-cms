-- Remove the former "departments" page template on existing installs (safe to run more than once).
UPDATE pages SET template = 'default' WHERE template = 'departments';
ALTER TABLE pages MODIFY template ENUM('default', 'calendar') NOT NULL DEFAULT 'default';
