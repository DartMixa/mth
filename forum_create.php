<?php
// forum_create.php - Создание новой темы

require_once 'config.php';
require_once 'auth.php';
require_once 'db.php';

requireLogin();

$user = getCurrentUser();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $task_id = isset($_POST['task_id']) && $_POST['task_id'] ? (int)$_POST['task_id'] : null;
    
    if (empty($title) || empty($content)) {
        $error = 'Заполните все поля';
    } else {
        createForumTopic($title, $content, $user['id'], $task_id);
        header('Location: forum.php');
        exit;
    }
}

$all_tasks = getAllTasks();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Создать тему - Форум</title>
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>css/style.css">
</head>
<body>
    <?php include 'templates/header.php'; ?>
    
    <div class="container">
        <div class="create-page">
            <div class="form-card">
                <h2>Создать новую тему</h2>
                
                <?php if ($error): ?>
                    <div class="error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="title">Заголовок темы</label>
                        <input type="text" id="title" name="title" required placeholder="Введите заголовок">
                    </div>
                    
                    <div class="form-group">
                        <label for="content">Содержание</label>
                        <textarea id="content" name="content" required placeholder="Опишите ваш вопрос или тему для обсуждения..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="task_id">Связанная задача (опционально)</label>
                        <select id="task_id" name="task_id">
                            <option value="">— Не выбрано —</option>
                            <?php foreach ($all_tasks as $task): ?>
                                <option value="<?php echo $task['id']; ?>">
                                    <?php echo htmlspecialchars($task['title']); ?> 
                                    (<?php echo htmlspecialchars($task['page_title']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="hint">Выберите задачу из учебника, если ваша тема связана с ней.</div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-success">Создать тему</button>
                        <a href="forum.php" class="btn">Отмена</a>
                    </div>
                </form>
            </div>
            
            <a href="forum.php" class="back-link">← Вернуться к списку тем</a>
        </div>
    </div>
    
    <?php include 'templates/footer.php'; ?>
</body>
</html>