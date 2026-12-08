# Лабораторная работа. Кэширование страниц в Tarantool

Nginx отдаёт стандартную страницу внутри сети Docker. Браузер подключается к HTTP-серверу на Lua в Tarantool. [Документация `http.server`](https://github.com/tarantool/http#usage).

## Запуск

```powershell
cd .\lab4-tarantool
docker compose up --build -d
```

Откройте [страницу на порту 8084](http://127.0.0.1:8084/). Должна появиться надпись **Welcome to nginx!**. Сборка Tarantool использует платформу `linux/amd64`.

## Как работает кэш

1. При запуске фоновый `fiber` запрашивает `http://nginx/`. Tarantool сохраняет HTML, тип содержимого и время обновления в пространстве `page_cache` в оперативной памяти.
2. По запросу `GET /` приложение читает запись из пространства и отдаёт её браузеру. Пока кэш пуст, сервер отвечает `503`.
3. Каждые 300 секунд `fiber` снова запрашивает страницу. После ответа `200` он заменяет запись. При сбое Nginx Tarantool продолжает отдавать последнюю успешную версию.

## Проверка обновления

```powershell
curl.exe -fsS -D - -o NUL http://127.0.0.1:8084/
docker compose logs tarantool
```

Заголовок `X-Cache-Updated-At` показывает время загрузки HTML в UTC. Оставьте страницу без запросов на пять минут. В журнале Tarantool появится новая строка `Cache updated`, а при следующем запросе изменится значение заголовка.

Для быстрой демонстрации можно задать интервал в 5 секунд и перезапустить сервис.

```powershell
$env:CACHE_INTERVAL = '5'
docker compose up -d tarantool
docker compose logs -f tarantool
```

Чтобы выйти из просмотра журнала, нажмите `Ctrl+C`. Верните интервал в 300 секунд двумя командами.

```powershell
Remove-Item Env:CACHE_INTERVAL
docker compose up -d tarantool
```

Остановить лабораторную можно командой `docker compose down`.
