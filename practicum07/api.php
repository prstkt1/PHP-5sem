<?php
$start = microtime(true); 

require_once __DIR__ . '/../security.php';
require_once __DIR__ . '/lib/CountingPDO.php';
require_once __DIR__ . '/lib/cache.php';
require_once __DIR__ . '/lib/HabitRepository.php';

const LIST_KEY = 'habits:listAll';

function respond(int $code, bool $success, mixed $payload): never
{
    global $start;

    $body = json_encode(
        ['success' => $success, ($success ? 'data' : 'error') => $payload],
        JSON_UNESCAPED_UNICODE
    );

    $ms     = (microtime(true) - $start) * 1000;
    $memory = memory_get_peak_usage(true) / 1024 / 1024;

    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header(sprintf('X-Time-Ms: %.2f', $ms));
    header(sprintf('X-Memory-MB: %.2f', $memory));
    header('X-SQL-Queries: ' . CountingPDO::$count);

 
    if (isset($_GET['log'])) {
        error_log(sprintf('Час: %.2f мс, пам\'ять: %.2f МБ, SQL: %d', $ms, $memory, CountingPDO::$count));
    }

    echo $body;
    exit;
}

try {
    $config = require __DIR__ . '/config.php';
    $repo   = new HabitRepository(new CountingPDO($config['dsn'], $config['user'], $config['pass']));

    if (($_GET['resource'] ?? '') === 'csrf' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        header('Cache-Control: no-store');
        respond(200, true, ['token' => csrfToken()]);
    }

    if (($_GET['resource'] ?? '') !== 'habits') {
        respond(404, false, 'Невідомий ресурс');
    }

    $method = $_SERVER['REQUEST_METHOD'];
    $id     = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if ($method === 'GET') {
        if (isset($_GET['id'])) {
            $habit = $id ? $repo->find($id) : null;
            $habit ? respond(200, true, $habit) : respond(404, false, 'Звичку не знайдено');
        }

 
        if (($_GET['mode'] ?? '') === 'before') {
            respond(200, true, $repo->listAllSlow());
        }

 
        if (($_GET['mode'] ?? '') === 'nocache') {
            respond(200, true, $repo->listAll());
        }

        respond(200, true, cacheRemember(LIST_KEY, $config['ttl'], fn() => $repo->listAll()));
    }

    if ($method === 'POST') {
        if (!csrfValid()) {
            respond(403, false, 'Недійсний CSRF-токен');
        }
        $input = json_decode(file_get_contents('php://input'), true);
        $input = is_array($input) ? $input : $_POST;

        if (($_GET['action'] ?? $input['action'] ?? '') === 'checkin') {
            $checkinId = filter_var($input['id'] ?? $_GET['id'] ?? null, FILTER_VALIDATE_INT);
            $habit     = $checkinId ? $repo->checkin($checkinId) : null;
            if (!$habit) {
                respond(404, false, 'Звичку не знайдено');
            }
            cacheForget(LIST_KEY);  
            respond(200, true, $habit);
        }

        $name   = is_string($input['name'] ?? null) ? trim($input['name']) : '';
        $target = filter_var($input['target_per_week'] ?? null, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 7]]);

        if ($name === '' || mb_strlen($name) > 100 || $target === false) {
            respond(400, false, 'Потрібні name (до 100 символів) і target_per_week (1–7)');
        }

        $habit = $repo->create($name, $target);
        cacheForget(LIST_KEY);  
        respond(201, true, $habit);
    }

    header('Allow: GET, POST');
    respond(405, false, 'Метод не підтримується');
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(500, false, 'Внутрішня помилка сервера');
}
