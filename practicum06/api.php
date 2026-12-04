<?php
require_once __DIR__ . '/../security.php';

header('Content-Type: application/json; charset=utf-8');
 
$dsn  = 'mysql:host=localhost;dbname=habits;charset=utf8mb4';
$user = 'root';
$pass = '1234';

 
function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

function ok(int $status, $data): void
{
    respond($status, ['success' => true, 'data' => $data]);
}

function fail(int $status, string $message): void
{
    respond($status, ['success' => false, 'error' => $message]);
}

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    error_log((string)$e);
    fail(500, 'Помилка підключення до бази даних');
}
 
function normalize(array $row): array
{
    return [
        'id'              => (int) $row['id'],
        'name'            => $row['name'],
        'target_per_week' => (int) $row['target_per_week'],
        'current_streak'  => (int) $row['current_streak'],
    ];
}
 
function input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw !== '' && $raw !== false) {
        $json = json_decode($raw, true);
        if (is_array($json)) {
            return $json;
        }
    }
    return $_POST;
}

 
function listHabits(PDO $pdo): void
{
    $rows = $pdo->query('SELECT id, name, target_per_week, current_streak FROM habits ORDER BY id')->fetchAll();
    ok(200, array_map('normalize', $rows));
}

function getHabit(PDO $pdo, int $id): void
{
    $stmt = $pdo->prepare('SELECT id, name, target_per_week, current_streak FROM habits WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if (!$row) {
        fail(404, 'Звичку з id=' . $id . ' не знайдено');
    }
    ok(200, normalize($row));
}

function createHabit(PDO $pdo): void
{
    $in = input();

    $name = str($in['name'] ?? '');
    if ($name === '') {
        fail(400, 'Поле name обов\'язкове');
    }
    if (mb_strlen($name) > 100) {
        fail(400, 'Поле name не може бути довшим за 100 символів');
    }

    if (!isset($in['target_per_week']) || $in['target_per_week'] === '') {
        fail(400, 'Поле target_per_week обов\'язкове');
    }
    $target = filter_var($in['target_per_week'], FILTER_VALIDATE_INT);
    if ($target === false || $target < 1 || $target > 7) {
        fail(400, 'Поле target_per_week має бути цілим числом від 1 до 7');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO habits (name, target_per_week, current_streak) VALUES (:name, :target, 0)'
    );
    $stmt->execute([':name' => $name, ':target' => $target]);

    $id = (int) $pdo->lastInsertId();
    ok(201, [
        'id'              => $id,
        'name'            => $name,
        'target_per_week' => $target,
        'current_streak'  => 0,
    ]);
}

function checkin(PDO $pdo, $idParam): void
{
 
    if ($idParam === null) {
        $in = input();
        $idParam = $in['id'] ?? null;
    }
    if ($idParam === null || $idParam === '') {
        fail(400, 'Параметр id обов\'язковий для action=checkin');
    }
    $id = filter_var($idParam, FILTER_VALIDATE_INT);
    if ($id === false || $id < 1) {
        fail(400, 'Параметр id має бути додатним цілим числом');
    }

    $stmt = $pdo->prepare('UPDATE habits SET current_streak = current_streak + 1 WHERE id = :id');
    $stmt->execute([':id' => $id]);

 
    getHabit($pdo, $id);
}

 
$method   = $_SERVER['REQUEST_METHOD'];
$resource = $_GET['resource'] ?? null;
$action   = $_GET['action'] ?? null;
$id       = $_GET['id'] ?? null;

try {
    if ($resource === 'csrf' && $method === 'GET') {
        header('Cache-Control: no-store');
        ok(200, ['token' => csrfToken()]);
    }
    if ($resource !== 'habits') {
        fail(404, 'Невідомий ресурс');
    }

    if ($method === 'GET') {
        if ($id === null) {
            listHabits($pdo);
        }
        $intId = filter_var($id, FILTER_VALIDATE_INT);
        if ($intId === false || $intId < 1) {
            fail(400, 'Параметр id має бути додатним цілим числом');
        }
        getHabit($pdo, $intId);
    } elseif ($method === 'POST') {
        if (!csrfValid()) {
            fail(403, 'Недійсний CSRF-токен');
        }
        if ($action === null) {
            createHabit($pdo);
        } elseif ($action === 'checkin') {
            checkin($pdo, $id);
        } else {
            fail(400, 'Невідома дія action=' . $action);
        }
    } else {
        header('Allow: GET, POST');
        fail(405, 'Метод ' . $method . ' не підтримується для ресурсу habits');
    }
} catch (Throwable $e) {
    error_log((string)$e);
    fail(500, 'Внутрішня помилка сервера');
}
