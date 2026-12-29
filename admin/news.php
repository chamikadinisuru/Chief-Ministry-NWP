<?php
require_once 'includes/auth.php';
requireLogin();

$target = (($_GET['filter'] ?? '') === 'announcement') ? 'public-notices.php' : 'news-updates.php';
header('Location: ' . $target, true, 302);
exit();
