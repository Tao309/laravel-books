
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Products Parser — Установка</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #111;
            color: #eee;
            font-family: Arial, sans-serif;
        }

        .container {
            width: 100%;
            max-width: 520px;
            text-align: center;
        }

        h1 {
            margin-bottom: 16px;
            font-size: 30px;
        }

        p {
            color: #aaa;
            line-height: 1.6;
        }

        .install-button {
            display: inline-block;
            margin-top: 24px;
            padding: 14px 28px;
            border-radius: 8px;
            background: #16834a;
            color: white;
            font-weight: bold;
            text-decoration: none;
            transition: background .2s;
        }

        .install-button:hover {
            background: #1ca65d;
        }
    </style>
</head>
<body>
<main class="container">
    <h1>Products Parser</h1>

    <p>
        Плагин для автоматического сбора информации.
    </p>

    <p>
        Для установки необходимо расширение Tampermonkey.
    </p>

    <a
        class="install-button"
        href="{{ url('http://tao309.ru/parser.js') }}"
    >
        Установить плагин
    </a>
</main>
</body>
</html>
