# API трекера звичок

Єдина точка входу: `api.php`. Усі відповіді — JSON:
- успіх: `{"success": true, "data": ...}`
- помилка: `{"success": false, "error": "опис"}`

Ресурс `habits`: `id`, `name`, `target_per_week`, `current_streak`.

Базова адреса (вбудований сервер PHP): `http://localhost:8000/api.php`

| Метод | Запит | Опис | Коди |
|-------|-------|------|------|
| GET | `/api.php?resource=habits` | список усіх звичок | 200 |
| GET | `/api.php?resource=habits&id=N` | одна звичка | 200, 400, 404 |
| POST | `/api.php?resource=habits` | створити звичку (`name`, `target_per_week` 1–7) | 201, 400 |
| POST | `/api.php?resource=habits&action=checkin&id=N` | виконання сьогодні: `current_streak += 1` | 200, 400, 404 |
| інші | будь-який інший метод для `habits` | не підтримується (заголовок `Allow: GET, POST`) | 405 |
| — | невідомий `resource` | — | 404 |

## Приклади відповідей

GET список — `200`:
```json
{"success": true, "data": [{"id": 1, "name": "Ранкова зарядка", "target_per_week": 5, "current_streak": 3}]}
```

POST створення, тіло запиту:
```json
{"name": "Meditation", "target_per_week": 3}
```
Відповідь `201`:
```json
{"success": true, "data": {"id": 4, "name": "Meditation", "target_per_week": 3, "current_streak": 0}}
```

POST `checkin` — `200`:
```json
{"success": true, "data": {"id": 1, "name": "Ранкова зарядка", "target_per_week": 5, "current_streak": 4}}
```

Помилка `400`:
```json
{"success": false, "error": "Поле name обов'язкове"}
```

Помилка `404` (немає запису):
```json
{"success": false, "error": "Звичку з id=999 не знайдено"}
```

Помилка `404` (невідомий ресурс):
```json
{"success": false, "error": "Невідомий ресурс"}
```

Помилка `405`:
```json
{"success": false, "error": "Метод DELETE не підтримується для ресурсу habits"}
```

## CSRF-захист

Кожен POST потребує токена із заголовка `X-CSRF-Token` (інакше `403`).
Токен видає `GET /api.php?resource=csrf`; cookie сесії треба зберігати:

```
curl -c c.txt -b c.txt "http://localhost:8000/api.php?resource=csrf"
curl -c c.txt -b c.txt -X POST -H "X-CSRF-Token: ТОКЕН" "http://localhost:8000/api.php?resource=habits&action=checkin&id=1"
```

Наведені нижче POST-приклади без токена тепер повертають `403`.

## Запуск

```
mysql -u root -p -e "source schema.sql"
php -S localhost:8000
```

## Перевірка (curl)

Файли для POST-запитів, створюються в папці проєкту:
```
echo {"name": "Meditation", "target_per_week": 3}> body.json
echo {"name": ""}> bad.json
```

Запити (очікуваний код у дужках):
```
curl -i "http://localhost:8000/api.php?resource=habits"                      (200)
curl -i "http://localhost:8000/api.php?resource=habits&id=1"                 (200)
curl -i "http://localhost:8000/api.php?resource=habits&id=999"               (404)
curl -i -X POST "http://localhost:8000/api.php?resource=habits" -H "Content-Type: application/json" -d @body.json   (201)
curl -i -X POST "http://localhost:8000/api.php?resource=habits" -H "Content-Type: application/json" -d @bad.json    (400)
curl -i -X POST "http://localhost:8000/api.php?resource=habits&action=checkin&id=1"   (200)
curl -i -X POST "http://localhost:8000/api.php?resource=habits&action=checkin&id=999" (404)
curl -i -X DELETE "http://localhost:8000/api.php?resource=habits&id=1"       (405)
curl -i "http://localhost:8000/api.php?resource=users"                       (404)
```
