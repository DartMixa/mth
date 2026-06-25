<?php
// templates/footer.php - Подвал сайта (общий для всех страниц)
?>
<footer class="footer">
    <div class="container">
        <p>© <?php echo date('Y'); ?> <?php echo SITE_NAME; ?></p>
        <p style="font-size: 0.85em; opacity: 0.7;">
            <?php if (isLoggedIn()): ?>
                Вы вошли как <strong><?php echo htmlspecialchars(getCurrentUser()['username']); ?></strong>
            <?php else: ?>
                Вы не авторизованы
            <?php endif; ?>
        </p>
    </div>
</footer>