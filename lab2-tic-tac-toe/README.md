# Лабораторная работа № 2. Крестики-нолики в Docker

Два игрока по очереди выбирают свободную клетку от 1 до 9. Первым ходит X. Три одинаковых символа по горизонтали, вертикали или диагонали дают победу. Если поле заполнено и победителя нет, объявляется ничья. Для выхода введите 0.

## 1. Копирование через COPY

Docker копирует готовый `game.py` из папки `copy` в образ при сборке.

```powershell
docker build -t lab2-tictactoe-copy ./copy
docker run --rm -it lab2-tictactoe-copy
```

## 2. Создание файла через RUN

Код игры находится внутри Dockerfile. Команда `RUN` записывает его в `game.py` при сборке образа.

```powershell
docker build -t lab2-tictactoe-run ./run
docker run --rm -it lab2-tictactoe-run
```

## 3. Создание файла при запуске контейнера

В образ копируется `entrypoint.sh`. При запуске контейнера этот скрипт создаёт `game.py` внутри контейнера и запускает игру.

```powershell
docker build -t lab2-tictactoe-entrypoint ./entrypoint
docker run --rm -it lab2-tictactoe-entrypoint
```

