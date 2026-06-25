<?php
// install.php - Установка базы данных

require_once 'config.php';

// Проверяем, установлена ли уже БД
if (file_exists(BASE_PATH . '.installed')) {
    die('<h1>⚠️ Сайт уже установлен</h1><p>Удалите файл .installed для переустановки</p>');
}

echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>Установка базы данных</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; background: #f5f6fa; }
        .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #2c3e50; border-bottom: 3px solid #3498db; padding-bottom: 10px; }
        .success { color: green; }
        .error { color: red; }
        .step { padding: 10px 15px; margin: 10px 0; background: #f8f9fa; border-left: 4px solid #3498db; border-radius: 3px; }
        .btn { display: inline-block; padding: 10px 20px; background: #3498db; color: white; text-decoration: none; border-radius: 5px; }
        .btn:hover { background: #2980b9; }
        .warning { color: orange; }
    </style>
</head>
<body>
<div class='container'>";

try {
    echo "<h1>📚 Установка учебника по матанализу</h1>";
    echo "<p>Создание базы данных и таблиц...</p>";
    echo "<hr>";

    // Шаг 1: Подключение к MySQL
    echo "<div class='step'>";
    echo "<h3>Шаг 1: Подключение к MySQL</h3>";
    
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";charset=utf8mb4",
        DB_USER,
        DB_PASS
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p class='success'>✅ Подключение к MySQL успешно</p>";
    echo "</div>";

    // Шаг 2: Создание базы данных
    echo "<div class='step'>";
    echo "<h3>Шаг 2: Создание базы данных</h3>";
    
    $pdo->exec("DROP DATABASE IF EXISTS " . DB_NAME);
    $pdo->exec("CREATE DATABASE " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE " . DB_NAME);
    echo "<p class='success'>✅ База данных '" . DB_NAME . "' создана</p>";
    echo "</div>";

    // Шаг 3: Создание таблиц
    echo "<div class='step'>";
    echo "<h3>Шаг 3: Создание таблиц</h3>";

    // Таблица пользователей
    $pdo->exec("
        CREATE TABLE users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('teacher', 'student') DEFAULT 'student',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "<p class='success'>✅ Таблица 'users' создана</p>";

    // Таблица разделов (глав)
    $pdo->exec("
        CREATE TABLE chapters (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(100) NOT NULL,
            description TEXT,
            sort_order INT DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "<p class='success'>✅ Таблица 'chapters' создана</p>";

    // Таблица страниц
    $pdo->exec("
        CREATE TABLE pages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            chapter_id INT,
            title VARCHAR(100) NOT NULL,
            content TEXT NOT NULL,
            sort_order INT DEFAULT 0,
            FOREIGN KEY (chapter_id) REFERENCES chapters(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "<p class='success'>✅ Таблица 'pages' создана</p>";

    // Таблица задач
    $pdo->exec("
        CREATE TABLE tasks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            page_id INT,
            title VARCHAR(100) NOT NULL,
            content TEXT NOT NULL,
            sort_order INT DEFAULT 0,
            FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "<p class='success'>✅ Таблица 'tasks' создана</p>";

    // Таблица форума - темы
    $pdo->exec("
        CREATE TABLE forum_topics (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            content TEXT NOT NULL,
            author_id INT,
            task_id INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            views INT DEFAULT 0,
            replies_count INT DEFAULT 0,
            FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "<p class='success'>✅ Таблица 'forum_topics' создана</p>";

    // Таблица форума - ответы
    $pdo->exec("
        CREATE TABLE forum_posts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            topic_id INT,
            content TEXT NOT NULL,
            author_id INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (topic_id) REFERENCES forum_topics(id) ON DELETE CASCADE,
            FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "<p class='success'>✅ Таблица 'forum_posts' создана</p>";

    echo "</div>";

    // Шаг 4: Заполнение начальными данными
    echo "<div class='step'>";
    echo "<h3>Шаг 4: Заполнение начальными данными</h3>";

    // Добавляем пользователей
    $users = [
        ['admin', 'admin@school.ru', password_hash('admin123', PASSWORD_DEFAULT), 'teacher'],
        ['teacher', 'teacher@school.ru', password_hash('teacher123', PASSWORD_DEFAULT), 'teacher'],
        ['student', 'student@school.ru', password_hash('student123', PASSWORD_DEFAULT), 'student']
    ];

    foreach ($users as $user) {
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute($user);
        echo "<p class='success'>✅ Пользователь '{$user[0]}' добавлен</p>";
    }

    // Получаем ID учителя
    $stmt = $pdo->query("SELECT id FROM users WHERE role = 'teacher' LIMIT 1");
    $teacher = $stmt->fetch();
    $teacher_id = $teacher['id'];

    // Добавляем разделы
    $chapters = [
        ['Введение в математический анализ', 'Основные понятия, история, предмет изучения', 1],
        ['Предел функции', 'Понятие предела, свойства, замечательные пределы', 2],
        ['Производная функции', 'Определение производной, правила дифференцирования', 3]
    ];

    $chapter_ids = [];
    foreach ($chapters as $chapter) {
        $stmt = $pdo->prepare("INSERT INTO chapters (title, description, sort_order) VALUES (?, ?, ?)");
        $stmt->execute([$chapter[0], $chapter[1], $chapter[2]]);
        $chapter_ids[] = $pdo->lastInsertId();
        echo "<p class='success'>✅ Раздел '{$chapter[0]}' добавлен</p>";
    }

    // Добавляем страницы
    $pages = [
        // Введение
        [
            'chapter_id' => $chapter_ids[0],
            'title' => 'Что такое матанализ?',
            'content' => '<p><strong>Математический анализ</strong> (или просто <span class="term" title="Раздел математики, изучающий функции и их обобщения">матанализ</span>) — это раздел математики, который изучает <span class="term" title="Зависимость одной переменной от другой">функции</span> с помощью методов дифференциального и интегрального исчисления.</p>
            <div class="definition"><strong>Определение:</strong> Математический анализ — это совокупность разделов математики, посвященных исследованию функций методами предельного перехода.</div>
            <p>Основные разделы матанализа:</p>
            <ul><li>Теория пределов</li><li>Дифференциальное исчисление</li><li>Интегральное исчисление</li></ul>
            <div class="example"><strong>Пример:</strong> Функция $$y = x^2$$ — простейший пример зависимости.</div>',
            'sort_order' => 1
        ],
        [
            'chapter_id' => $chapter_ids[0],
            'title' => 'История развития матанализа',
            'content' => '<h2>Краткая история</h2>
            <p>Математический анализ зародился в XVII веке в работах Ньютона и Лейбница.</p>
            <ul><li><strong>XVII век:</strong> Создание основ</li><li><strong>XVIII век:</strong> Развитие (Эйлер)</li><li><strong>XIX век:</strong> Строгое обоснование (Коши)</li></ul>',
            'sort_order' => 2
        ],
        // Пределы
        [
            'chapter_id' => $chapter_ids[1],
            'title' => 'Предел функции в точке',
            'content' => '<h2>Понятие предела</h2>
            <div class="definition"><strong>Определение:</strong> Число L называется пределом функции f(x) при x→a, если для любого ε>0 существует δ>0 такое, что для всех x выполняется неравенство |f(x)-L|<ε.</div>
            <div class="formula">$$\lim_{x \to a} f(x) = L$$</div>
            <div class="example"><strong>Пример:</strong> $$\lim_{x \to 2} (2x + 1) = 5$$</div>',
            'sort_order' => 1
        ],
        [
            'chapter_id' => $chapter_ids[1],
            'title' => 'Первый замечательный предел',
            'content' => '<h2>Первый замечательный предел</h2>
            <div class="theorem"><strong>Теорема:</strong> <div class="formula">$$\lim_{x \to 0} \frac{\sin x}{x} = 1$$</div></div>
            <div class="example"><strong>Пример:</strong> $$\lim_{x \to 0} \frac{\sin 3x}{x} = 3$$</div>',
            'sort_order' => 2
        ],
        [
            'chapter_id' => $chapter_ids[1],
            'title' => 'Второй замечательный предел',
            'content' => '<h2>Второй замечательный предел</h2>
            <div class="definition"><strong>Теорема:</strong> <div class="formula">$$\lim_{x \to \infty} (1 + 1/x)^x = e$$</div></div>',
            'sort_order' => 3
        ],
        // Производные
        [
            'chapter_id' => $chapter_ids[2],
            'title' => 'Определение производной',
            'content' => '<h2>Определение производной</h2>
            <div class="definition"><strong>Определение:</strong> <div class="formula">$$f\'(x_0) = \lim_{\Delta x \to 0} \frac{f(x_0 + \Delta x) - f(x_0)}{\Delta x}$$</div></div>
            <div class="example"><strong>Пример:</strong> $$(x^2)\' = 2x$$</div>',
            'sort_order' => 1
        ],
        [
            'chapter_id' => $chapter_ids[2],
            'title' => 'Правила дифференцирования',
            'content' => '<h2>Правила дифференцирования</h2>
            <ul><li>$$(u+v)\' = u\'+v\'$$</li><li>$$(uv)\' = u\'v+uv\'$$</li><li>$$(u/v)\' = (u\'v-uv\')/v²$$</li></ul>
            <h3>Производные основных функций:</h3>
            <ul><li>$$(x^n)\' = nx^{n-1}$$</li><li>$$(\sin x)\' = \cos x$$</li><li>$$(e^x)\' = e^x$$</li></ul>',
            'sort_order' => 2
        ]
    ];

    $page_ids = [];
    foreach ($pages as $page) {
        $stmt = $pdo->prepare("INSERT INTO pages (chapter_id, title, content, sort_order) VALUES (?, ?, ?, ?)");
        $stmt->execute([$page['chapter_id'], $page['title'], $page['content'], $page['sort_order']]);
        $page_ids[] = $pdo->lastInsertId();
        echo "<p class='success'>✅ Страница '{$page['title']}' добавлена</p>";
    }

    // Добавляем задачи
    $tasks = [
        ['page_id' => $page_ids[2], 'title' => 'Вычисление предела', 'content' => 'Найдите предел: $$\lim_{x \to 3} (2x - 1)$$', 'sort_order' => 1],
        ['page_id' => $page_ids[2], 'title' => 'Предел с сокращением', 'content' => 'Вычислите: $$\lim_{x \to 0} \frac{x^2 + 3x}{x}$$', 'sort_order' => 2],
        ['page_id' => $page_ids[2], 'title' => 'Предел с корнем', 'content' => 'Найдите: $$\lim_{x \to 4} \frac{\sqrt{x} - 2}{x - 4}$$', 'sort_order' => 3],
        ['page_id' => $page_ids[3], 'title' => 'Использование первого замечательного', 'content' => 'Вычислите: $$\lim_{x \to 0} \frac{\sin 5x}{x}$$', 'sort_order' => 1],
        ['page_id' => $page_ids[3], 'title' => 'Комбинированный предел', 'content' => 'Найдите: $$\lim_{x \to 0} \frac{\sin 2x}{\sin 3x}$$', 'sort_order' => 2],
        ['page_id' => $page_ids[5], 'title' => 'Производная по определению', 'content' => 'Найдите производную $$f(x) = 3x^2$$ по определению', 'sort_order' => 1],
        ['page_id' => $page_ids[5], 'title' => 'Производная корня', 'content' => 'Найдите производную $$f(x) = \sqrt{x}$$ по определению', 'sort_order' => 2]
    ];

    foreach ($tasks as $task) {
        $stmt = $pdo->prepare("INSERT INTO tasks (page_id, title, content, sort_order) VALUES (?, ?, ?, ?)");
        $stmt->execute([$task['page_id'], $task['title'], $task['content'], $task['sort_order']]);
        $task_ids[] = $pdo->lastInsertId();
        echo "<p class='success'>✅ Задача '{$task['title']}' добавлена</p>";
    }

    // Создаём темы и решения для задач
    echo "<h3>Создание обсуждений для задач</h3>";
    
    $solutions = [
        1 => '**Решение:**\n$$\lim_{x \to 3} (2x - 1) = 2 \cdot 3 - 1 = 6 - 1 = 5$$\n\n**Ответ:** 5',
        2 => '**Решение:**\n$$\lim_{x \to 0} \frac{x^2 + 3x}{x} = \lim_{x \to 0} \frac{x(x + 3)}{x} = \lim_{x \to 0} (x + 3) = 3$$\n\n**Ответ:** 3',
        3 => '**Решение:**\n$$\lim_{x \to 4} \frac{\sqrt{x} - 2}{x - 4} = \lim_{x \to 4} \frac{\sqrt{x} - 2}{(\sqrt{x} - 2)(\sqrt{x} + 2)} = \lim_{x \to 4} \frac{1}{\sqrt{x} + 2} = \frac{1}{4}$$\n\n**Ответ:** 1/4',
        4 => '**Решение:**\n$$\lim_{x \to 0} \frac{\sin 5x}{x} = 5 \cdot \lim_{x \to 0} \frac{\sin 5x}{5x} = 5 \cdot 1 = 5$$\n\n**Ответ:** 5',
        5 => '**Решение:**\n$$\lim_{x \to 0} \frac{\sin 2x}{\sin 3x} = \lim_{x \to 0} \frac{\sin 2x}{2x} \cdot \frac{3x}{\sin 3x} \cdot \frac{2}{3} = 1 \cdot 1 \cdot \frac{2}{3} = \frac{2}{3}$$\n\n**Ответ:** 2/3',
        6 => '**Решение:**\n$$f(x) = 3x^2$$\n\n$$f\'(x) = \lim_{\Delta x \to 0} \frac{3(x + \Delta x)^2 - 3x^2}{\Delta x} = \lim_{\Delta x \to 0} (6x + 3\Delta x) = 6x$$\n\n**Ответ:** 6x',
        7 => '**Решение:**\n$$f(x) = \sqrt{x}$$\n\n$$f\'(x) = \lim_{\Delta x \to 0} \frac{\sqrt{x + \Delta x} - \sqrt{x}}{\Delta x} = \frac{1}{2\sqrt{x}}$$\n\n**Ответ:** 1/(2√x)'
    ];

    $stmt = $pdo->query("SELECT t.*, p.title as page_title FROM tasks t LEFT JOIN pages p ON t.page_id = p.id");
    $all_tasks = $stmt->fetchAll();

    foreach ($all_tasks as $task) {
        // Создаём тему
        $topic_title = "Решение задачи: " . $task['title'];
        $topic_content = "Обсуждение задачи из раздела \"" . $task['page_title'] . "\"\n\n**Задача:**\n" . $task['content'];
        
        $stmt = $pdo->prepare("INSERT INTO forum_topics (title, content, author_id, task_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$topic_title, $topic_content, $teacher_id, $task['id']]);
        $topic_id = $pdo->lastInsertId();
        
        // Добавляем решение со спойлером
        $solution = isset($solutions[$task['id']]) ? $solutions[$task['id']] : 'Решение пока не добавлено.';
        $solution_content = "**Решение задачи:**\n\n<!--spoiler-->\n💡 **Подсказка:** Попробуйте использовать основные правила.\n\n**Полное решение:**\n\n" . $solution . "\n\n<!--/spoiler-->\n\n✅ Это решение от учителя. Постарайтесь сначала решить задачу самостоятельно!";
        
        $stmt = $pdo->prepare("INSERT INTO forum_posts (topic_id, content, author_id) VALUES (?, ?, ?)");
        $stmt->execute([$topic_id, $solution_content, $teacher_id]);
        
        // Обновляем количество ответов
        $stmt = $pdo->prepare("UPDATE forum_topics SET replies_count = replies_count + 1 WHERE id = ?");
        $stmt->execute([$topic_id]);
        
        echo "<p class='success'>✅ Создано обсуждение для задачи '{$task['title']}'</p>";
    }

    echo "</div>";

    // Шаг 5: Создаём файл установки
    echo "<div class='step'>";
    echo "<h3>Шаг 5: Завершение установки</h3>";
    
    file_put_contents(BASE_PATH . '.installed', date('Y-m-d H:i:s'));
    echo "<p class='success'>✅ Установка завершена!</p>";
    echo "</div>";

    echo "<hr>";
    echo "<h2 style='color: green;'>✅ Установка базы данных завершена успешно!</h2>";
    echo "<p><a href='index.php' class='btn'>📚 Перейти к учебнику</a></p>";
    echo "<p><a href='forum.php' class='btn'>💬 Перейти к форуму</a></p>";
    echo "<p class='warning'><strong>⚠️ Важно:</strong> Удалите или переименуйте файл install.php для безопасности.</p>";

} catch (PDOException $e) {
    echo "<div class='step'>";
    echo "<h3 style='color: red;'>❌ Ошибка установки</h3>";
    echo "<p><strong>Сообщение:</strong> " . $e->getMessage() . "</p>";
    echo "<p><strong>Код:</strong> " . $e->getCode() . "</p>";
    
    if ($e->getCode() == 1045) {
        echo "<p class='error'>⚠️ Неправильный пароль для MySQL. Проверьте config.php</p>";
    }
    echo "</div>";
}

echo "</div></body></html>";