<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$user = [
    'name' => $_SESSION['user_name'] ?? '',
    'role' => $_SESSION['role'] ?? '',
];
$roleLabels = ['admin' => 'Администратор', 'curator' => 'Куратор', 'employee' => 'Сотрудник'];
$roleLabel  = $roleLabels[$user['role']] ?? '';

$navLinks = match($user['role']) {
    'admin'    => [
        ['href' => '/ggu_training/admin/index.php',   'label' => 'Главная'],
        ['href' => '/ggu_training/admin/users.php',   'label' => 'Сотрудники'],
        ['href' => '/ggu_training/admin/courses.php', 'label' => 'Курсы'],
        ['href' => '/ggu_training/admin/tests.php',   'label' => 'Тесты'],
        ['href' => '/ggu_training/admin/stats.php',   'label' => 'Статистика'],
    ],
    'curator'  => [
        ['href' => '/ggu_training/curator/index.php',  'label' => 'Главная'],
        ['href' => '/ggu_training/curator/report.php', 'label' => 'Отчёт'],
        ['href' => '/ggu_training/curator/stats.php',  'label' => 'Статистика'],
    ],
    'employee' => [
        ['href' => '/ggu_training/employee/index.php', 'label' => 'Мои курсы'],
    ],
    default => [],
};
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $pageTitle ?? 'ГГУ — Система обучения' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/ggu_training/assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="/ggu_training/">
            <i class="bi bi-shield-check me-2"></i>ГГУ — Охрана труда
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php foreach ($navLinks as $link): ?>
                <li class="nav-item">
                    <a class="nav-link <?= str_ends_with($_SERVER['PHP_SELF'], basename($link['href'])) ? 'active' : '' ?>"
                       href="<?= $link['href'] ?>">
                        <?= $link['label'] ?>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($user['name']): ?>
            <div class="navbar-text text-white me-3">
                <i class="bi bi-person-circle me-1"></i>
                <?= htmlspecialchars($user['name']) ?>
                <span class="badge bg-light text-primary ms-1"><?= $roleLabel ?></span>
            </div>
            <a href="/ggu_training/logout.php" class="btn btn-outline-light btn-sm">
                <i class="bi bi-box-arrow-right me-1"></i>Выйти
            </a>
            <?php endif; ?>
        </div>
    </div>
</nav>
<div class="container-fluid mt-4">
