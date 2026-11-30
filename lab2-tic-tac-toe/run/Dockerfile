# syntax=docker/dockerfile:1
FROM python:3.11-slim
WORKDIR /app

RUN <<'CREATE_GAME'
cat > game.py <<'PYTHON'
WINNING_LINES = [
    (0, 1, 2), (3, 4, 5), (6, 7, 8),
    (0, 3, 6), (1, 4, 7), (2, 5, 8),
    (0, 4, 8), (2, 4, 6),
]


def show_board(board):
    print()
    for start in (0, 3, 6):
        print(" | ".join(board[start:start + 3]))
        if start < 6:
            print("--+---+--")
    print()


def play():
    board = list("123456789")
    player = "X"
    moves = 0

    print("Крестики-нолики")
    print("Выбирайте клетки от 1 до 9. Для выхода введите 0.")
    show_board(board)

    while moves < 9:
        try:
            cell = int(input(f"Ход {player} > "))
        except ValueError:
            print("Введите число.")
            continue
        except (EOFError, KeyboardInterrupt):
            print()
            return

        if cell == 0:
            return
        if not 1 <= cell <= 9:
            print("Выберите клетку от 1 до 9.")
            continue

        index = cell - 1
        if board[index] in ("X", "O"):
            print("Эта клетка уже занята.")
            continue

        board[index] = player
        moves += 1
        show_board(board)

        for first, second, third in WINNING_LINES:
            if board[first] == board[second] == board[third] == player:
                print(f"Победил {player}!")
                return

        player = "O" if player == "X" else "X"

    print("Ничья!")


if __name__ == "__main__":
    play()
PYTHON
CREATE_GAME

CMD ["python", "game.py"]
