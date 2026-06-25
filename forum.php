<?php
// forum.php - Главная страница форума

require_once 'config.php';
require_once 'auth.php';
require_once 'db.php';

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$task_filter = isset($_GET['task']) ? (int)$_GET['task'] : null;

$topics = getForumTopics($filter, $task_filter);
$all_tasks = getAllTasks();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Форум - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>css/style.css">
</head>
<body>
    <?php include 'templates/header.php'; ?>
    
    <div class="container">
        <div class="forum-page">
            <div class="forum-header">
                <h2>Форум</h2>
                <div>
                    <?php if (isLoggedIn()): ?>
                        <a href="forum_create.php" class="btn btn-success">Новая тема</a>
                    <?php else: ?>
                        <a href="login.php" class="btn">Войдите, чтобы создать тему</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($task_filter): ?>
                <div class="task-filter-info">
                    Показаны обсуждения задачи: 
                    <strong>
                        <?php 
                        $task_title = '';
                        foreach ($all_tasks as $task) {
                            if ($task['id'] == $task_filter) {
                                $task_title = $task['title'];
                                break;
                            }
                        }
                        echo htmlspecialchars($task_title);
                        ?>
                    </strong>
                    <a href="forum.php" class="btn btn-small" style="margin-left: 15px;">✕ Сбросить фильтр</a>
                </div>
            <?php endif; ?>
            
            <div class="forum-filters">
                <span class="filter-label">Фильтр:</span>
                <a href="forum.php?filter=all" class="filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">Все темы</a>
                <a href="forum.php?filter=tasks" class="filter-btn <?php echo $filter === 'tasks' ? 'active' : ''; ?>">По задачам</a>
                <a href="forum.php?filter=questions" class="filter-btn <?php echo $filter === 'questions' ? 'active' : ''; ?>">Вопросы</a>
            </div>
            
            <?php if (empty($topics)): ?>
                <div class="no-topics">
                    <h3>Пока нет тем</h3>
                    <p>Будьте первым, кто создаст тему для обсуждения!</p>
                    <?php if (isLoggedIn()): ?>
                        <a href="forum_create.php" class="btn" style="margin-top: 15px;">Создать тему</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <ul class="topic-list">
                    <?php foreach ($topics as $topic): ?>
                        <li class="topic-item">
                            <a href="forum_topic.php?id=<?php echo $topic['id']; ?>" class="topic-title">
                                <?php echo htmlspecialchars($topic['title']); ?>
                            </a>
                            
                            <?php if ($topic['task_id']): ?>
    <span class="task-tag">Задача</span>
    <?php 
    // Проверяем, есть ли решение (первый ответ от учителя)
    $replies = getForumReplies($topic['id']);
    $has_solution = false;
    foreach ($replies as $reply) {
        if ($reply['author_role'] === 'teacher') {
            $has_solution = true;
            break;
        }
    }
    ?>
    <?php if ($has_solution): ?>
        <span class="task-tag" style="background: #d4edda; color: #155724;">Есть решение</span>
    <?php endif; ?>
<?php endif; ?>
                            
                            <div class="topic-excerpt">
                                <?php echo htmlspecialchars(mb_substr(strip_tags($topic['content']), 0, 150)) . '...'; ?>
                            </div>
                            
                            <div class="topic-meta">
                                <span><span class="author"><?php echo htmlspecialchars($topic['author_name']); ?></span></span>
                                <span><?php echo date('d.m.Y H:i', strtotime($topic['created_at'])); ?></span>
                                <span>Ответов: <?php echo $topic['replies_count']; ?></span>
                                <span>Просмотров: <?php echo $topic['views']; ?></span>
                                <span class="badge <?php echo $topic['author_role'] === 'teacher' ? 'badge-teacher' : 'badge-student'; ?>">
                                    <?php echo $topic['author_role'] === 'teacher' ? 'Учитель' : 'Ученик'; ?>
                                </span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include 'templates/footer.php'; ?>
</body>
</html>