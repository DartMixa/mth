<?php
// forum_topic.php - Просмотр темы

require_once 'config.php';
require_once 'auth.php';
require_once 'db.php';

$topic_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$topic_id) {
    header('Location: forum.php');
    exit;
}

$topic = getForumTopic($topic_id);
if (!$topic) {
    header('Location: forum.php');
    exit;
}

$replies = getForumReplies($topic_id);
incrementTopicViews($topic_id);

// ===== ФУНКЦИЯ ДЛЯ ИСПРАВЛЕНИЯ ПЕРЕНОСОВ =====
function fixNewlines($content) {
    // Заменяем \n (как текст) на реальный перенос
    $content = str_replace('\\n', "\n", $content);
    // Заменяем \r\n на \n
    $content = str_replace("\r\n", "\n", $content);
    return $content;
}

function renderContent($content) {
    // Сначала принудительно исправляем переносы
    $content = fixNewlines($content);
    
    // Проверяем, есть ли теги спойлера
    if (strpos($content, '<!--spoiler-->') === false) {
        // Нет спойлеров — просто форматируем текст
        $content = preg_replace('/\*\*(.*?)\*\*/s', '<strong>$1</strong>', $content);
        $content = preg_replace('/\*(.*?)\*/s', '<em>$1</em>', $content);
        return nl2br($content);
    }
    
    // Разбиваем контент по спойлерам
    $parts = preg_split('/(<!--spoiler-->|<!--\/spoiler-->)/', $content, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
    
    $result = '';
    $in_spoiler = false;
    
    foreach ($parts as $part) {
        if ($part === '<!--spoiler-->') {
            $in_spoiler = true;
            $result .= '<div class="spoiler-wrapper">
                            <button class="spoiler-toggle" onclick="toggleSpoiler(this)">💡 Показать решение (спойлер)</button>
                            <div class="spoiler-content" style="display: none; padding: 20px; background: white; line-height: 1.8;">';
        } elseif ($part === '<!--/spoiler-->') {
            $in_spoiler = false;
            $result .= '</div></div>';
        } else {
            $formatted = $part;
            $formatted = preg_replace('/\*\*(.*?)\*\*/s', '<strong>$1</strong>', $formatted);
            $formatted = preg_replace('/\*(.*?)\*/s', '<em>$1</em>', $formatted);
            $result .= nl2br($formatted);
        }
    }
    
    return $result;
}

// ===== ОСТАЛЬНОЙ КОД =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply'])) {
    requireLogin();
    
    $content = trim($_POST['content'] ?? '');
    $user = getCurrentUser();
    
    if (!empty($content)) {
        addForumReply($topic_id, $content, $user['id']);
        header('Location: forum_topic.php?id=' . $topic_id);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($topic['title']); ?> - Форум</title>
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>css/style.css">
    
    <script>
        MathJax = {
            tex: {
                inlineMath: [['$', '$'], ['\\(', '\\)']],
                displayMath: [['$$', '$$'], ['\\[', '\\]']]
            },
            svg: {
                fontCache: 'global'
            }
        };
    </script>
    <script src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-svg.js" async></script>
    
    <style>
        .spoiler-wrapper {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            margin: 15px 0;
            overflow: hidden;
        }
        .spoiler-toggle {
            width: 100%;
            padding: 12px 20px;
            background: #2c3e50;
            color: white;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            text-align: left;
            transition: background 0.3s;
        }
        .spoiler-toggle:hover {
            background: #3498db;
        }
        .spoiler-toggle.spoiler-open {
            background: #e74c3c;
        }
        .spoiler-content {
            padding: 20px;
            background: white;
            display: none;
            line-height: 1.8;
        }
        .spoiler-content .formula {
            background: #f8f9fa;
            padding: 10px 15px;
            border-radius: 5px;
            margin: 10px 0;
            text-align: center;
        }
        .solution-badge {
            display: inline-block;
            background: #d4edda;
            color: #155724;
            padding: 2px 12px;
            border-radius: 20px;
            font-size: 12px;
            margin-left: 10px;
        }
        .reply-content strong {
            color: #2c3e50;
        }
        .reply-content em {
            color: #34495e;
        }
        .reply-content u {
            color: #2980b9;
        }
        /* Дополнительные стили для формул на странице форума */
.topic-page .formula {
    text-align: center;
    padding: 15px;
    margin: 20px 0;
    background: #f8f9fa;
    border-radius: 5px;
    overflow-x: auto;
    overflow-y: hidden;
    white-space: nowrap;
}

.topic-page .spoiler-content .formula {
    background: #f8f9fa;
    padding: 10px 15px;
    border-radius: 5px;
    margin: 10px 0;
    text-align: center;
    overflow-x: auto;
    overflow-y: hidden;
    white-space: nowrap;
}

/* Для контейнеров MathJax */
.topic-page mjx-container {
    display: inline-block;
    max-width: 100%;
    overflow-x: auto;
    overflow-y: hidden;
    padding: 5px 0;
}
    </style>
</head>
<body>
    <?php include 'templates/header.php'; ?>
    
    <div class="container">
        <div class="topic-page">
            <div class="topic-header">
                <h1>
                    <?php echo htmlspecialchars($topic['title']); ?>
                    <?php if ($topic['task_id']): ?>
                        <span class="solution-badge">Есть решение от учителя</span>
                    <?php endif; ?>
                </h1>
                <div class="meta">
                    <span class="author"><?php echo htmlspecialchars($topic['author_name']); ?></span>
                    &nbsp;•&nbsp; <?php echo date('d.m.Y H:i', strtotime($topic['created_at'])); ?>
                    &nbsp;•&nbsp; <?php echo $topic['views']; ?> просмотров
                </div>
                <div class="content">
                    <?php echo renderContent($topic['content']); ?>
                </div>
            </div>
            
            <div class="replies-section">
                <h3>Ответы (<?php echo count($replies); ?>)</h3>
                
                <?php if (!empty($replies)): ?>
                    <div class="filter-replies">
                        <a href="?id=<?php echo $topic_id; ?>&filter=all" class="filter-btn <?php echo (!isset($_GET['filter']) || $_GET['filter'] === 'all') ? 'active' : ''; ?>">Все</a>
                        <a href="?id=<?php echo $topic_id; ?>&filter=teacher" class="filter-btn <?php echo isset($_GET['filter']) && $_GET['filter'] === 'teacher' ? 'active' : ''; ?>">👨‍🏫 Только учителя</a>
                        <a href="?id=<?php echo $topic_id; ?>&filter=student" class="filter-btn <?php echo isset($_GET['filter']) && $_GET['filter'] === 'student' ? 'active' : ''; ?>">👨‍🎓 Только ученики</a>
                    </div>
                    
                    <?php
                    $filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
                    $filtered_replies = $replies;
                    if ($filter === 'teacher') {
                        $filtered_replies = array_filter($replies, function($r) {
                            return $r['author_role'] === 'teacher';
                        });
                    } elseif ($filter === 'student') {
                        $filtered_replies = array_filter($replies, function($r) {
                            return $r['author_role'] === 'student';
                        });
                    }
                    ?>
                    
                    <?php foreach ($filtered_replies as $reply): ?>
                        <div class="reply-item <?php echo $reply['author_role'] === 'teacher' ? 'teacher-answer' : 'student-answer'; ?>">
                            <div class="reply-header">
                                <div>
                                    <span class="reply-author"><?php echo htmlspecialchars($reply['author_name']); ?></span>
                                    <span class="reply-role <?php echo $reply['author_role']; ?>">
                                        <?php echo $reply['author_role'] === 'teacher' ? 'Учитель' : 'Ученик'; ?>
                                    </span>
                                    <?php if ($reply['author_role'] === 'teacher'): ?>
                                        <span style="font-size: 12px; color: #28a745; margin-left: 10px;">Решение от учителя</span>
                                    <?php endif; ?>
                                </div>
                                <span class="reply-date"><?php echo date('d.m.Y H:i', strtotime($reply['created_at'])); ?></span>
                            </div>
                            <div class="reply-content">
                                <?php echo renderContent($reply['content']); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-replies">
                        <p>Пока нет ответов. Будьте первым!</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="reply-form">
                <h3>Ваш ответ</h3>
                <?php if (isLoggedIn()): ?>
                    <form method="POST">
                        <textarea name="content" placeholder="Напишите ваш ответ..." required></textarea>
                        <button type="submit" name="reply" class="btn">Отправить ответ</button>
                    </form>
                <?php else: ?>
                    <p><a href="login.php" class="btn">Войдите</a>, чтобы оставить ответ</p>
                <?php endif; ?>
            </div>
            
            <a href="forum.php" class="back-link">← Вернуться к списку тем</a>
        </div>
    </div>
    
    <?php include 'templates/footer.php'; ?>
    
    <script>
        function toggleSpoiler(button) {
            var content = button.nextElementSibling;
            
            if (!content) {
                console.error('Контент спойлера не найден');
                return;
            }
            
            if (content.style.display === 'none' || content.style.display === '') {
                content.style.display = 'block';
                button.textContent = 'Скрыть решение';
                button.classList.add('spoiler-open');
                
                if (window.MathJax && MathJax.typesetPromise) {
                    MathJax.typesetPromise([content]).catch(function(err) {
                        console.log('MathJax error:', err);
                    });
                }
            } else {
                content.style.display = 'none';
                button.textContent = 'Показать решение (спойлер)';
                button.classList.remove('spoiler-open');
            }
        }
    </script>
</body>
</html>