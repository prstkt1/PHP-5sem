# Практична робота №8. Аудит безпеки трекера звичок

## 1. SQL-ін'єкція
Payload: `' OR '1'='1` у `practicum05/api_list.php?q=`.
Вразливості **не знайдено**: запит уже підготовлений. Результат: `200 []`.

    $stmt = $pdo->prepare('... FROM habits WHERE name LIKE :q ORDER BY id');
    $stmt->execute(['q' => '%' . $q . '%']);

## 2. XSS
Payload: `<script>alert(1)</script>`, `<img src=x onerror=alert(1)>`.
Вивід уже екранувався (`htmlspecialchars`, `textContent`), скрипт не виконується.
Виправлено вставку назви в JavaScript-діалог видалення (`practicum04/index.php`):

    // До
    confirm('Видалити звичку «<?= htmlspecialchars(addslashes($h['name']), ENT_QUOTES) ?>»?')
    // Після
    confirm(<?= htmlspecialchars(json_encode('Видалити звичку «' . $h['name'] . '»?', JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>)

Причина: `addslashes` не екранує перенесення рядка, яке зламало б обробник підтвердження.

## 3. CSRF 
Payload: POST без токена або з `X-CSRF-Token: old`.
До: токена не було, запит виконувався. Після: `403`.

    // До (practicum05/api_checkin.php): одразу читання тіла запиту
    // Після
    if (!csrfValid()) {
        http_response_code(403);
        ...
        exit;
    }

Захищено: форми practicum02 і practicum04 (додавання, редагування, видалення),
API practicum05, 06, 07. Спільні функції: `security.php`.

## 4. Зміна current_streak через GET
Payload: `practicum04/index.php?id=1&current_streak=999`.
У коді такої вразливості **не знайдено**: значення не змінилося.
`delete.php` за GET тепер повертає `405` (раніше перенаправляв без видалення).
Редагування серії лишилося POST-дією з токеном; додано верхню межу 100000.

## 5. Валідація та помилки
- `name[]=x` більше не спричиняє TypeError.
- practicum05: назва обмежена 100 символами.
- Текст PDOException у `practicum04/db.php` більше не показується; деталі йдуть у `error_log()`.
- При вимкненій БД сторінки повертають `500` із загальним повідомленням.

## 6. Відомі обмеження
- Немає авторизації користувачів.
- `confirm()` не є захистом від CSRF, захищає токен.
- Паролі БД лежать у репозиторії.
- POST-запити для навантажувальних тестів і curl тепер потребують токена та cookie.

## Запуск
З кореня репозиторію: `php -S localhost:8000`.
