USE habit_tracker;

EXPLAIN SELECT * FROM habits ORDER BY current_streak DESC LIMIT 10;
EXPLAIN SELECT * FROM habits WHERE current_streak >= 350;

CREATE INDEX idx_habits_current_streak ON habits (current_streak);
ANALYZE TABLE habits;

EXPLAIN SELECT * FROM habits ORDER BY current_streak DESC LIMIT 10;
EXPLAIN SELECT * FROM habits WHERE current_streak >= 350;
