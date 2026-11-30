# Лабораторная работа № 3. Docker Compose и версии баз данных

Веб-страница показывает версии серверов MySQL, PostgreSQL и Redis. При открытии страницы PHP подключается к каждому серверу и запрашивает его версию.

## Запуск

```powershell
cd .\lab3-db-versions
docker compose up --build --wait
docker compose ps
```

Откройте [http://localhost:8083](http://localhost:8083). Команда `docker compose ps` покажет пять контейнеров.

## Как работает

Nginx принимает HTTP-запрос и передаёт его в PHP-FPM через FastCGI. PHP использует имена сервисов `mysql`, `postgres` и `redis` как адреса в сети Compose.

| Сервис | Роль |
| --- | --- |
| `nginx` | Принимает запрос браузера и отдаёт HTML. |
| `php` | Выполняет `index.php` и формирует HTML. |
| `mysql` | Возвращает номер версии по запросу `SELECT VERSION()` через PDO MySQL. |
| `postgres` | Возвращает значение `server_version` по запросу `SHOW server_version` через PDO PostgreSQL. |
| `redis` | Возвращает поле `redis_version` по команде `INFO server` через расширение PhpRedis. |

При запуске Compose ждёт, пока три сервера пройдут проверки готовности и запускает PHP. Если после запуска сервер перестанет отвечать, PHP покажет ошибку рядом с его именем и выведет версии доступных серверов. Подробности ошибки можно посмотреть командой `docker compose logs php`.

## Остановка

Команда останавливает и удаляет контейнеры.

```powershell
docker compose down
```
