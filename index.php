<?php
session_start();
if (!empty($_SESSION['user_id'])) {
    $r = ['admin' => 'admin/index.php', 'curator' => 'curator/index.php', 'employee' => 'employee/index.php'];
    header('Location: /ggu_training/' . ($r[$_SESSION['role']] ?? 'login.php'));
} else {
    header('Location: /ggu_training/login.php');
}
exit;
