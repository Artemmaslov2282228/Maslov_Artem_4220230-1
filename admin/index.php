<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/db.php';

$totalUsers   = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'employee'")->fetchColumn();
$totalCourses = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$totalPassed  = $pdo->query("SELECT COUNT(*) FROM test_results WHERE passed = 1")->fetchColumn();
$totalTests   = $pdo->query("SELECT COUNT(*) FROM test_results")->fetchColumn();

$recentUsers = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll();

$pageTitle = 'Панель администратора';
require_once __DIR__ . '/../includes/header.php';
?>

<h4 class="mb-4">Панель администратора</h4>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="stat-card bg-primary">
            <div class="stat-num"><?= $totalUsers ?></div>
            <div class="stat-label">Сотрудников</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card bg-info">
            <div class="stat-num"><?= $totalCourses ?></div>
            <div class="stat-label">Курсов</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card bg-success">
            <div class="stat-num"><?= $totalPassed ?></div>
            <div class="stat-label">Тестов пройдено</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card bg-secondary">
            <div class="stat-num"><?= $totalTests ?></div>
            <div class="stat-label">Всего попыток</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><h6 class="mb-0">Управление</h6></div>
            <div class="list-group list-group-flush">
                <a href="/ggu_training/admin/users.php" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                    <i class="bi bi-people text-primary fs-5"></i>
                    <div><div class="fw-semibold">Сотрудники</div><div class="text-muted small">Добавление, редактирование, удаление</div></div>
                </a>
                <a href="/ggu_training/admin/courses.php" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                    <i class="bi bi-book text-success fs-5"></i>
                    <div><div class="fw-semibold">Курсы</div><div class="text-muted small">Управление курсами и материалами</div></div>
                </a>
                <a href="/ggu_training/admin/tests.php" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                    <i class="bi bi-clipboard-check text-warning fs-5"></i>
                    <div><div class="fw-semibold">Тесты</div><div class="text-muted small">Вопросы и варианты ответов</div></div>
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h6 class="mb-0">Последние пользователи</h6>
                <a href="/ggu_training/admin/users.php" class="btn btn-sm btn-outline-primary">Все</a>
            </div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>ФИО</th><th>Email</th><th>Роль</th><th>Дата регистрации</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentUsers as $u): ?>
                    <tr>
                        <td><?= htmlspecialchars($u['last_name'] . ' ' . $u['first_name']) ?></td>
                        <td class="small text-muted"><?= htmlspecialchars($u['email']) ?></td>
                        <td>
                            <?php $badges = ['admin'=>'danger','curator'=>'warning','employee'=>'success'];
                            $labels = ['admin'=>'Администратор','curator'=>'Куратор','employee'=>'Сотрудник']; ?>
                            <span class="badge bg-<?= $badges[$u['role']] ?>"><?= $labels[$u['role']] ?></span>
                        </td>
                        <td class="small"><?= date('d.m.Y', strtotime($u['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
