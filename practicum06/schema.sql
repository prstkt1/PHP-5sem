CREATE DATABASE IF NOT EXISTS habits CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE habits;

CREATE TABLE IF NOT EXISTS habits (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    target_per_week TINYINT UNSIGNED NOT NULL,
    current_streak  INT UNSIGNED NOT NULL DEFAULT 0
);

INSERT INTO habits (name, target_per_week, current_streak) VALUES
    ('Ранкова зарядка', 5, 3),
    ('Читання', 7, 12),
    ('Вивчення англійської', 4, 0);
