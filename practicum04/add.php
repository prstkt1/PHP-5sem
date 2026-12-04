<?php
require_once 'db.php';
require_once 'habits.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
if (!csrfValid()) {
    http_response_code(403);
    exit('Недійсний CSRF-токен');
}

$name   = str($_POST['name'] ?? '');
$target = str($_POST['target_per_week'] ?? '');
$streak = str($_POST['current_streak'] ?? '0');

$errors = validateHabit($name, $target, $streak);

if (empty($errors)) {
    addHabit($pdo, $name, (int)$target, (int)$streak);
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Помилка додавання</title>
</head>
<body>
    <h1>Не вдалося додати звичку</h1>
    <ul>
        <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach; ?>
    </ul>
    <p><a href="index.php">Назад</a></p>
</body>
</html>
