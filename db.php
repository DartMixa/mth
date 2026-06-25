<?php
// db.php - Работа с базой данных

require_once 'config.php';

// Класс для работы с БД
class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        try {
            $this->pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            die("Ошибка подключения к базе данных: " . $e->getMessage());
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->pdo;
    }
}

// Функции для работы с данными

// Получение всех разделов с страницами
function getChaptersWithPages() {
    $db = Database::getInstance()->getConnection();
    
    $sql = "SELECT 
                c.id as chapter_id,
                c.title as chapter_title,
                c.description as chapter_description,
                p.id as page_id,
                p.title as page_title,
                p.content,
                p.sort_order as page_sort
            FROM chapters c
            LEFT JOIN pages p ON c.id = p.chapter_id
            ORDER BY c.sort_order, p.sort_order";
    
    $stmt = $db->query($sql);
    $rows = $stmt->fetchAll();
    
    $chapters = [];
    foreach ($rows as $row) {
        $chapter_id = $row['chapter_id'];
        if (!isset($chapters[$chapter_id])) {
            $chapters[$chapter_id] = [
                'id' => $chapter_id,
                'title' => $row['chapter_title'],
                'description' => $row['chapter_description'],
                'pages' => []
            ];
        }
        if ($row['page_id']) {
            $chapters[$chapter_id]['pages'][$row['page_id']] = [
                'id' => $row['page_id'],
                'title' => $row['page_title'],
                'content' => $row['content']
            ];
        }
    }
    
    return $chapters;
}

// Получение страницы по ID
function getPageById($page_id) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT * FROM pages WHERE id = ?");
    $stmt->execute([$page_id]);
    return $stmt->fetch();
}

// Получение задач для страницы
function getTasksByPageId($page_id) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT * FROM tasks WHERE page_id = ? ORDER BY sort_order");
    $stmt->execute([$page_id]);
    return $stmt->fetchAll();
}

// Получение всех задач
function getAllTasks() {
    $db = Database::getInstance()->getConnection();
    $sql = "SELECT t.*, p.title as page_title 
            FROM tasks t 
            LEFT JOIN pages p ON t.page_id = p.id 
            ORDER BY t.id";
    $stmt = $db->query($sql);
    return $stmt->fetchAll();
}

// --- Функции для пользователей ---

function findUserByUsername($username) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    return $stmt->fetch();
}

function findUserByEmail($email) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetch();
}

function createUser($username, $email, $password, $role = 'student') {
    $db = Database::getInstance()->getConnection();
    
    if (findUserByUsername($username)) {
        return ['success' => false, 'error' => 'Пользователь с таким именем уже существует'];
    }
    if (findUserByEmail($email)) {
        return ['success' => false, 'error' => 'Пользователь с таким email уже существует'];
    }
    
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->execute([$username, $email, $password_hash, $role]);
    
    return ['success' => true, 'user_id' => $db->lastInsertId()];
}

function loginUser($username, $password) {
    $user = findUserByUsername($username);
    if (!$user) {
        return ['success' => false, 'error' => 'Пользователь не найден'];
    }
    
    if (!password_verify($password, $user['password'])) {
        return ['success' => false, 'error' => 'Неверный пароль'];
    }
    
    return ['success' => true, 'user' => $user];
}

function getUserById($user_id) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

function getAllUsers() {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->query("SELECT * FROM users ORDER BY id");
    return $stmt->fetchAll();
}

// --- Функции для форума ---

function getForumTopics($filter = 'all', $task_id = null) {
    $db = Database::getInstance()->getConnection();
    
    $sql = "SELECT t.*, u.username as author_name, u.role as author_role 
            FROM forum_topics t 
            LEFT JOIN users u ON t.author_id = u.id 
            WHERE 1=1";
    
    $params = [];
    
    if ($task_id) {
        $sql .= " AND t.task_id = ?";
        $params[] = $task_id;
    }
    
    if ($filter === 'tasks') {
        $sql .= " AND t.task_id IS NOT NULL";
    } elseif ($filter === 'questions') {
        $sql .= " AND t.task_id IS NULL";
    }
    
    $sql .= " ORDER BY t.created_at DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getForumTopic($topic_id) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT t.*, u.username as author_name 
                          FROM forum_topics t 
                          LEFT JOIN users u ON t.author_id = u.id 
                          WHERE t.id = ?");
    $stmt->execute([$topic_id]);
    return $stmt->fetch();
}

function createForumTopic($title, $content, $author_id, $task_id = null) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("INSERT INTO forum_topics (title, content, author_id, task_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$title, $content, $author_id, $task_id]);
    return $db->lastInsertId();
}

function getForumReplies($topic_id) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT p.*, u.username as author_name, u.role as author_role 
                          FROM forum_posts p 
                          LEFT JOIN users u ON p.author_id = u.id 
                          WHERE p.topic_id = ? 
                          ORDER BY p.created_at ASC");
    $stmt->execute([$topic_id]);
    return $stmt->fetchAll();
}

function addForumReply($topic_id, $content, $author_id) {
    $db = Database::getInstance()->getConnection();
    
    // Добавляем ответ
    $stmt = $db->prepare("INSERT INTO forum_posts (topic_id, content, author_id) VALUES (?, ?, ?)");
    $stmt->execute([$topic_id, $content, $author_id]);
    
    // Обновляем количество ответов в теме
    $stmt = $db->prepare("UPDATE forum_topics SET replies_count = replies_count + 1 WHERE id = ?");
    $stmt->execute([$topic_id]);
    
    return $db->lastInsertId();
}

function incrementTopicViews($topic_id) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("UPDATE forum_topics SET views = views + 1 WHERE id = ?");
    $stmt->execute([$topic_id]);
}
?>