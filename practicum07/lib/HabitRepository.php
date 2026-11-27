<?php

class HabitRepository
{
    private const LIST_SQL =
        'SELECT id, name, target_per_week, current_streak
         FROM habits
         ORDER BY current_streak DESC, id DESC';

    public function __construct(private PDO $pdo) {}

    public function listAllSlow(): array
    {
        $habits = $this->pdo->query(self::LIST_SQL)->fetchAll();

        foreach ($habits as &$habit) {
            $stmt = $this->pdo->prepare('SELECT AVG(current_streak) FROM habits');
            $stmt->execute();
            $habit['avg_streak'] = round((float) $stmt->fetchColumn(), 2);
        }
        unset($habit);

        return $habits;
    }

    public function listAll(): array
    {
        $avg = round((float) $this->pdo
            ->query('SELECT AVG(current_streak) FROM habits')
            ->fetchColumn(), 2);

        $habits = $this->pdo->query(self::LIST_SQL)->fetchAll();

        foreach ($habits as &$habit) {
            $habit['avg_streak'] = $avg;
        }
        unset($habit);

        return $habits;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, target_per_week, current_streak FROM habits WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function create(string $name, int $target): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO habits (name, target_per_week) VALUES (:name, :target)'
        );
        $stmt->execute([':name' => $name, ':target' => $target]);
        return $this->find((int) $this->pdo->lastInsertId());
    }

    public function checkin(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'UPDATE habits SET current_streak = current_streak + 1 WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
        return $this->find($id);
    }
}
