<?php

declare(strict_types=1);

function queryVersion(string $dsn, string $user, string $password, string $sql): mixed
{
    $connection = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 3,
    ]);

    return $connection->query($sql)->fetchColumn();
}

function readRedisVersion(): ?string
{
    $connection = new Redis();
    if (!$connection->connect('redis', 6379, timeout: 3.0, read_timeout: 3.0)) {
        throw new RuntimeException('Redis отклонил подключение.');
    }

    $serverInfo = $connection->info('server');
    return $serverInfo['redis_version'] ?? null;
}

function checkServer(string $name, string $command, callable $readVersion): array
{
    try {
        $version = $readVersion();
        if (!is_string($version) || $version === '') {
            throw new RuntimeException('В ответе сервера отсутствует версия.');
        }
    } catch (Throwable $error) {
        error_log(sprintf('[%s] %s', $name, $error->getMessage()));
        $version = null;
    }

    return ['name' => $name, 'command' => $command, 'version' => $version];
}

function escape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$mysqlQuery = 'SELECT VERSION()';
$postgresQuery = 'SHOW server_version';

$servers = [
    checkServer('MySQL', $mysqlQuery, static fn () => queryVersion(
        'mysql:host=mysql;port=3306;charset=utf8mb4;dbname=' . getenv('MYSQL_DATABASE'),
        (string) getenv('MYSQL_USER'),
        (string) getenv('MYSQL_PASSWORD'),
        $mysqlQuery,
    )),
    checkServer('PostgreSQL', $postgresQuery, static fn () => queryVersion(
        'pgsql:host=postgres;port=5432;dbname=' . getenv('POSTGRES_DB'),
        (string) getenv('POSTGRES_USER'),
        (string) getenv('POSTGRES_PASSWORD'),
        $postgresQuery,
    )),
    checkServer('Redis', 'INFO server', 'readRedisVersion'),
];

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Версии баз данных</title>
    <style>
        :root {
            font-family: system-ui, sans-serif;
            color: #17253c;
            background: #f2f5fa;
        }

        body { margin: 0; }

        main {
            max-width: 64rem;
            margin: clamp(2.5rem, 9vw, 6rem) auto;
            padding: 0 1.25rem;
        }

        .heading {
            display: flex;
            justify-content: space-between;
            align-items: end;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        h1 {
            font-size: clamp(2rem, 5vw, 3.5rem);
            line-height: 1.1;
            margin: 0 0 .75rem;
        }

        .heading p { margin: 0; color: #475674; }

        .refresh {
            display: inline-block;
            padding: .65rem 1rem;
            border-radius: .5rem;
            background: #164dcc;
            color: white;
            font-weight: 600;
            text-decoration: none;
        }

        .refresh:hover { background: #113c9e; }
        .refresh:focus-visible { outline: 2px solid #164dcc; outline-offset: 4px; }

        .servers {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 16rem), 1fr));
            gap: 1rem;
        }

        article {
            padding: 1.25rem;
            border: 1px solid #d5deed;
            border-radius: .75rem;
            background: white;
        }

        h2 { margin: 0; font-size: 1.125rem; }

        .version {
            margin: .75rem 0 .5rem;
            font-size: 1.65rem;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .status { margin: 0; font-size: .875rem; }
        .available { color: #176340; }
        .unavailable { color: #a52a31; }

        .command {
            display: block;
            margin-top: 1.25rem;
            padding-top: .75rem;
            border-top: 1px solid #e2e8f2;
            color: #475674;
        }
    </style>
</head>
<body>
    <main>
        <header class="heading">
            <div>
                <h1>Версии баз данных</h1>
                <p>PHP запрашивает версии серверов при каждом открытии страницы.</p>
            </div>
            <a class="refresh" href="/">Обновить</a>
        </header>

        <div class="servers">
            <?php foreach ($servers as $server): ?>
                <article>
                    <h2><?= escape($server['name']) ?></h2>
                    <?php if ($server['version'] !== null): ?>
                        <p class="version"><?= escape($server['version']) ?></p>
                        <p class="status available">Подключено</p>
                    <?php else: ?>
                        <p class="version">Версия недоступна</p>
                        <p class="status unavailable">Нет ответа от сервера</p>
                    <?php endif; ?>
                    <code class="command"><?= escape($server['command']) ?></code>
                </article>
            <?php endforeach; ?>
        </div>
    </main>
</body>
</html>
