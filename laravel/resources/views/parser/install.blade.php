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

        .instructions {
            margin-top: 28px;
            text-align: left;
            border: 1px solid #333;
            border-radius: 8px;
            overflow: hidden;
        }

        .instructions summary {
            padding: 16px;
            color: #eee;
            cursor: pointer;
            font-weight: bold;
            line-height: 1.5;
            list-style: none;
        }

        .instructions summary::-webkit-details-marker {
            display: none;
        }

        .instructions summary::after {
            content: '+';
            float: right;
            color: #1ca65d;
            font-size: 20px;
        }

        .instructions[open] summary::after {
            content: '−';
        }

        .instructions-content {
            padding: 0 16px 16px;
            color: #aaa;
            font-size: 14px;
            line-height: 1.7;
        }

        .instructions-content ol {
            padding-left: 20px;
        }

        .instructions-content li {
            margin-bottom: 8px;
        }

        .instructions-content code {
            color: #7edda7;
            overflow-wrap: anywhere;
        }

        .note {
            margin-top: 16px;
            padding: 12px;
            border-radius: 6px;
            background: #1c1c1c;
            color: #aaa;
            font-size: 13px;
        }
    </style>
</head>
<body>
<main class="container">
    <h1>Products Parser</h1>

    <p>
        Скрипт позволяет просматривать историю изменения цен на товары за определённый период прямо на страницах маркетплейсов,
        а также автоматически собирать информацию о товарах и передавать её в сервис проверки цен.
    </p>

    <p>
        Для работы необходимо установить расширение
        <a
            href="https://www.tampermonkey.net/index.php?browser=chrome"
            target="_blank"
            rel="noopener noreferrer"
        >
            <strong>Tampermonkey</strong>
        </a>.
    </p>

    <a
        class="install-button"
        href="{{ url('http://tao309.ru/parser.js') }}"
    >
        Установить Products Parser
    </a>

    <details class="instructions">
        <summary>
            Как добавить сайт в белый список Tampermonkey?
        </summary>

        <div class="instructions-content">
            <p>
                Если Tampermonkey ограничивает выполнение скриптов,
                добавьте сайты, на которых планируете использовать Products Parser,
                в белый список.
            </p>

            <ol>
                <li>Нажмите на значок <strong>Tampermonkey</strong> в браузере.</li>
                <li>Откройте раздел <strong>Настройки</strong>.</li>
                <li>Перейдите во вкладку <strong>Безопасность</strong>.</li>
                <li>Найдите пункт <strong>Белый список страниц</strong>.</li>
                <li>Добавьте адреса сайтов, на которых должен работать парсер.</li>
                <li>Сохраните изменения, если это необходимо.</li>
                <li>Обновите страницу нужного сайта.</li>
            </ol>

            <p>
                Например, для поддерживаемых маркетплейсов:
            </p>

            <ul>
                <li><code>https://www.ozon.ru/*</code></li>
                <li><code>https://www.wildberries.ru/*</code></li>
            </ul>

            <div class="note">
                <strong>Важно:</strong>
                белый список разрешает выполнение скриптов Tampermonkey
                на указанных страницах, но сам по себе не добавляет поддержку
                нового сайта в Products Parser. Сайт должен поддерживаться
                парсером.
            </div>
        </div>
    </details>
</main>
</body>
</html>
