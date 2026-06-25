<?php
// templates/header.php - Шапка сайта (общая для всех страниц)
?>
<header class="header">
    <div class="container">
        <div class="header-top">
            <div>
                <h1> <?php echo SITE_NAME; ?></h1>
                <p>Интерактивный учебник с системой гиперссылок на определения и теоремы</p>
            </div>

            <nav class="header-nav">
                <a href="index.php" class="nav-link">Учебник</a>
                <a href="forum.php" class="nav-link">Форум</a>
                
                <?php if (isLoggedIn()): ?>
                    <?php $currentUser = getCurrentUser(); ?>
                    <span class="user-info">
                        <?php echo htmlspecialchars($currentUser['username']); ?>
                    </span>

                    <?php if ($currentUser['role'] === 'teacher'): ?>
                        <a href="admin.php" class="nav-link admin">Админ</a>
                    <?php endif; ?>

                    <a href="profile.php" class="nav-link profile">Профиль</a>
                    <a href="logout.php" class="nav-link logout">Выход</a>

                <?php else: ?>
                    <a href="login.php" class="nav-link login">Вход</a>
                    <a href="register.php" class="nav-link register">Регистрация</a>
                <?php endif; ?>
            </nav>
        </div>
    </div>
</header>