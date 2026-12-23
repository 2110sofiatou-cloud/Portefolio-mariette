<?php
declare(strict_types=1);
require __DIR__ . '/../app/admin.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $_SESSION = [];
    session_regenerate_id(true);
}
redirect('login.php');
