<?php
// add_solutions.php - Добавление решений к существующим задачам
require_once 'config.php';
require_once 'db.php';

$db = Database::getInstance()->getConnection();

// Получаем учителя
$stmt = $db->query("SELECT id FROM users WHERE role = 'teacher' LIMIT 1");
$teacher = $stmt->fetch();

if (!$teacher) {
    die("Учитель не найден");
}

// Получаем все задачи, у которых нет обсуждения
$stmt = $db->query("SELECT t.*, p.title as page_title 
                    FROM tasks t 
                    LEFT JOIN pages p ON t.page_id = p.id
                    LEFT JOIN forum_topics ft ON ft.task_id = t.id
                    WHERE ft.id IS NULL");
$tasks = $stmt->fetchAll();

$solutions = [
    1 => '**Решение:**\n$$\lim_{x \to 3} (2x - 1) = 2 \cdot 3 - 1 = 6 - 1 = 5$$\n\n**Ответ:** 5',
    2 => '**Решение:**\n$$\lim_{x \to 0} \frac{x^2 + 3x}{x} = \lim_{x \to 0} \frac{x(x + 3)}{x} = \lim_{x \to 0} (x + 3) = 3$$\n\n**Ответ:** 3',
    3 => '**Решение:**\n$$\lim_{x \to 4} \frac{\sqrt{x} - 2}{x - 4} = \lim_{x \to 4} \frac{\sqrt{x} - 2}{(\sqrt{x} - 2)(\sqrt{x} + 2)} = \lim_{x \to 4} \frac{1}{\sqrt{x} + 2} = \frac{1}{4}$$\n\n**Ответ:** 1/4',
    4 => '**Решение:**\n$$\lim_{x \to 0} \frac{\sin 5x}{x} = 5 \cdot \lim_{x \to 0} \frac{\sin 5x}{5x} = 5 \cdot 1 = 5$$\n\n**Ответ:** 5',
    5 => '**Решение:**\n$$\lim_{x \to 0} \frac{\sin 2x}{\sin 3x} = \lim_{x \to 0} \frac{\sin 2x}{2x} \cdot \frac{3x}{\sin 3x} \cdot \frac{2}{3} = 1 \cdot 1 \cdot \frac{2}{3} = \frac{2}{3}$$\n\n**Ответ:** 2/3',
    6 => '**Решение:**\n$$f(x) = 3x^2$$\n\n$$f\'(x) = \lim_{\Delta x \to 0} \frac{3(x + \Delta x)^2 - 3x^2}{\Delta x} = \lim_{\Delta x \to 0} \frac{3(x^2 + 2x\Delta x + \Delta x^2) - 3x^2}{\Delta x} = \lim_{\Delta x \to 0} (6x + 3\Delta x) = 6x$$\n\n**Ответ:** 6x',
    7 => '**Решение:**\n$$f(x) = \sqrt{x}$$\n\n$$f\'(x) = \lim_{\Delta x \to 0} \frac{\sqrt{x + \Delta x} - \sqrt{x}}{\Delta x} = \lim_{\Delta x \to 0} \frac{(\sqrt{x + \Delta x} - \sqrt{x})(\sqrt{x + \Delta x} + \sqrt{x})}{\Delta x(\sqrt{x + \Delta x} + \sqrt{x})} = \lim_{\Delta x \to 0} \frac{1}{\sqrt{x + \Delta x} + \sqrt{x}} = \frac{1}{2\sqrt{x}}$$\n\n**Ответ:** 1/(2√x)'
];

$count = 0;
foreach ($tasks as $task) {
    // Создаём тему
    $topic_title = "Решение задачи: " . $task['title'];
    $topic_content = "Обсуждение задачи из раздела \"" . $task['page_title'] . "\"\n\n**Задача:**\n" . $task['content'];
    
    $stmt = $db->prepare("INSERT INTO forum_topics (title, content, author_id, task_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$topic_title, $topic_content, $teacher['id'], $task['id']]);
    $topic_id = $db->lastInsertId();
    
    // Добавляем решение
    $solution = isset($solutions[$task['id']]) ? $solutions[$task['id']] : 'Решение пока не добавлено.';
    $solution_content = "📝 **Решение задачи:**\n\n<!--spoiler-->\n💡 **Подсказка:** Попробуйте использовать основные правила.\n\n**Полное решение:**\n\n" . $solution . "\n\n<!--/spoiler-->\n\n_✅ Это решение от учителя. Постарайтесь сначала решить задачу самостоятельно!_";
    
    $stmt = $db->prepare("INSERT INTO forum_posts (topic_id, content, author_id) VALUES (?, ?, ?)");
    $stmt->execute([$topic_id, $solution_content, $teacher['id']]);
    
    // Обновляем количество ответов
    $stmt = $db->prepare("UPDATE forum_topics SET replies_count = replies_count + 1 WHERE id = ?");
    $stmt->execute([$topic_id]);
    
    $count++;
    echo "✅ Добавлено обсуждение для задачи: " . $task['title'] . "<br>";
}

echo "<br>✅ Готово! Добавлено $count обсуждений.";