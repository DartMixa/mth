<?php
// profile.php - Личный кабинет

require_once 'config.php';
require_once 'auth.php';
require_once 'db.php';

requireLogin();

$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профиль - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>css/style.css">
</head>
<body>
    <?php include 'templates/header.php'; ?>
    
    <div class="container">
        <div class="profile-page">
            <h2>Личный кабинет</h2>
            
            <div class="profile-info">
                <label>Имя:</label>
                <span><?php echo htmlspecialchars($user['username']); ?></span>
            </div>
            
            <div class="profile-info">
                <label>Email:</label>
                <span><?php echo htmlspecialchars($user['email']); ?></span>
            </div>
            
            <div class="profile-info">
                <label>Роль:</label>
                <span class="role-badge <?php echo $user['role'] === 'teacher' ? 'role-teacher' : 'role-student'; ?>">
                    <?php echo $user['role'] === 'teacher' ? 'Учитель' : 'Ученик'; ?>
                </span>
            </div>
            
            <div class="profile-info">
                <label>ID:</label>
                <span>#<?php echo $user['id']; ?></span>
            </div>
            
            <div class="profile-info">
                <label>Дата регистрации:</label>
                <span><?php echo date('d.m.Y H:i', strtotime($user['created_at'])); ?></span>
            </div>
            
            <div class="profile-actions">
                <?php if ($user['role'] === 'teacher'): ?>
                    <a href="admin.php" class="btn btn-success">Админ-панель</a>
                <?php endif; ?>
                <a href="index.php" class="btn">На главную</a>
                <a href="logout.php" class="btn btn-danger">Выйти</a>
            </div>
            
            <div style="text-align: center; margin-top: 20px;">
                <a href="index.php" class="back-link">← Вернуться на главную</a>
            </div>
        </div>
    </div>
    
    <?php include 'templates/footer.php'; ?>
</body>
</html>