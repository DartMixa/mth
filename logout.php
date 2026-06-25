<?php

require_once 'auth.php';

logout();

header('Location: index.php?message=Вы вышли из системы');
exit;
?>