<?php
// admin.php - Админ-панель

require_once 'config.php';
require_once 'auth.php';
require_once 'db.php';

requireTeacher();

$user = getCurrentUser();
$all_users = getAllUsers();

$total_users = count($all_users);
$teachers = 0;
$students = 0;

foreach ($all_users as $u) {
    if ($u['role'] === 'teacher') $teachers++;
    else $students++;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>css/style.css">
</head>
<body>
    <?php include 'templates/header.php'; ?>
    
    <div class="container">
        <div class="admin-page">
            <h2>Административная панель</h2>
            
            <div style="margin-bottom: 20px;">
                <p>Здравствуйте, <strong><?php echo htmlspecialchars($user['username']); ?></strong>!</p>
            </div>
            
            <div class="stats">
                <div class="stat-card blue">
                    <div class="number"><?php echo $total_users; ?></div>
                    <div class="label">Всего пользователей</div>
                </div>
                <div class="stat-card green">
                    <div class="number"><?php echo $students; ?></div>
                    <div class="label">Учеников</div>
                </div>
                <div class="stat-card orange">
                    <div class="number"><?php echo $teachers; ?></div>
                    <div class="label">Учителей</div>
                </div>
            </div>
            
            <div class="admin-actions">
                <h3>Быстрые действия</h3>
                <a href="index.php" class="btn">На главную</a>
                <a href="profile.php" class="btn">Мой профиль</a>
                <a href="logout.php" class="btn btn-danger">Выйти</a>
            </div>
            
            <h3>Все пользователи</h3>
            <table class="users-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Имя</th>
                        <th>Email</th>
                        <th>Роль</th>
                        <th>Дата регистрации</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_users as $u): ?>
                        <tr>
                            <td>#<?php echo $u['id']; ?></td>
                            <td><?php echo htmlspecialchars($u['username']); ?></td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td>
                                <span class="badge <?php echo $u['role'] === 'teacher' ? 'badge-teacher' : 'badge-student'; ?>">
                                    <?php echo $u['role'] === 'teacher' ? 'Учитель' : 'Ученик'; ?>
                                </span>
                            </td>
                            <td><?php echo date('d.m.Y', strtotime($u['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php include 'templates/footer.php'; ?>
</body>
</html>