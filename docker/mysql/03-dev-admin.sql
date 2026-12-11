-- Docker development only: default admin account for a fresh database.
-- Login: admin@example.local / admin  (change it in production; bin/install.php never uses this file)
INSERT INTO users (email, password_hash, name) VALUES
('admin@example.local', '$2y$10$I0Jl8ydMiamwsy0Ia15u4.FvzPjlaiC6N9QPfcHyD/StAAgemiQyK', 'Administrator')
ON DUPLICATE KEY UPDATE email = email;
