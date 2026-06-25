<?php
// index.php - Главная страница учебника

require_once 'config.php';
require_once 'auth.php';
require_once 'db.php';

// Получаем данные из БД
$chapters = getChaptersWithPages();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>css/style.css">

    <script>
        MathJax = {
            tex: {
                inlineMath: [
                    ['$', '$'],
                    ['\\(', '\\)']
                ],
                displayMath: [
                    ['$$', '$$'],
                    ['\\[', '\\]']
                ]
            },
            svg: {
                fontCache: 'global'
            }
        };
    </script>
    <script src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-svg.js" async>
    </script>
</head>
<body>

    <?php include 'templates/header.php'; ?>

    <div class="container">
        <div class="main-grid">

            <!-- Боковая панель -->
            <aside class="sidebar">
                <h2>Оглавление</h2>
                <?php foreach ($chapters as $chapter_id => $chapter): ?>
                    <div class="chapter-block">
                        <div class="chapter-title">
                            <?php echo htmlspecialchars($chapter['title']); ?>
                        </div>
                        <?php if (!empty($chapter['pages'])): ?>
                            <ul class="page-list">
                                <?php foreach ($chapter['pages'] as $page_id => $page): ?>
                                    <li>
                                        <a href="?page=<?php echo $page['id']; ?>"
                                            class="<?php echo (isset($_GET['page']) && $_GET['page'] == $page['id']) ? 'active' : ''; ?>">
                                            <?php echo htmlspecialchars($page['title']); ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </aside>

            <!-- Основной контент -->
            <main class="content">
                <?php
                $page_id = isset($_GET['page']) ? (int)$_GET['page'] : 0;

                if ($page_id > 0) {
                    $page = getPageById($page_id);
                    $tasks = getTasksByPageId($page_id);

                    if ($page) {
                        echo '<h1>' . htmlspecialchars($page['title']) . '</h1>';
                        echo $page['content'];

                        if (!empty($tasks)) {
                            echo '<div class="tasks-section">';
                            echo '<h3>Задачи для самопроверки</h3>';
                            foreach ($tasks as $task) {
                                echo '<div class="task-card">';
                                echo '<h4>Задача ' . htmlspecialchars($task['id']) . '</h4>';
                                echo '<p>' . $task['content'] . '</p>';
                                echo '<div class="task-actions">';
                                echo '<a href="forum.php?task=' . $task['id'] . '" class="btn btn-small">💬 Обсудить задачу (с решением)</a>';
                                echo '</div>';
                                echo '</div>';
                            }
                            echo '</div>';
                        }
                    } else {
                        echo '<div class="default-message">';
                        echo '<h2>Страница не найдена</h2>';
                        echo '<p>Пожалуйста, выберите раздел из оглавления.</p>';
                        echo '</div>';
                    }
                } else {
                    echo '<div class="default-message">';
                    echo '<h2>Добро пожаловать в учебник по матанализу!</h2>';
                    echo '<p>Выберите раздел из оглавления слева, чтобы начать изучение.</p>';
                    if (!isLoggedIn()) {
                        echo '<p style="margin-top: 30px;">';
                        echo '<a href="login.php" class="btn">Войти</a> ';
                        echo '<a href="register.php" class="btn btn-success">Зарегистрироваться</a>';
                        echo '</p>';
                    }
                    echo '</div>';
                }
                ?>
            </main>

        </div>
    </div>

    <?php include 'templates/footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const chapterTitles = document.querySelectorAll('.chapter-title');
            chapterTitles.forEach(title => {
                title.addEventListener('click', function() {
                    const pageList = this.nextElementSibling;
                    if (pageList && pageList.classList.contains('page-list')) {
                        pageList.style.display = pageList.style.display === 'none' ? 'block' :
                            'none';
                    }
                });
            });
        });
    </script>

</body>
</html>