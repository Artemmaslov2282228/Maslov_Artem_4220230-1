<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user_id'])) { header('Location: /ggu_training/login.php'); exit; }
if (!in_array($_SESSION['role'], ['admin', 'curator'])) { header('Location: /ggu_training/login.php'); exit; }

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

// === Общая статистика ===
$totalEmployees  = $pdo->query("SELECT COUNT(*) FROM users WHERE role='employee'")->fetchColumn();
$totalTests      = $pdo->query("SELECT COUNT(*) FROM test_results")->fetchColumn();
$passedTests     = $pdo->query("SELECT COUNT(*) FROM test_results WHERE passed=1")->fetchColumn();
$failedTests     = $pdo->query("SELECT COUNT(*) FROM test_results WHERE passed=0")->fetchColumn();
$avgScore        = $pdo->query("SELECT ROUND(AVG(score),1) FROM test_results WHERE passed=1")->fetchColumn();
$overdueCount    = $pdo->query("
    SELECT COUNT(DISTINCT user_id) FROM test_results tr
    WHERE passed=1 AND next_test_date < CURDATE()
    AND tr.id = (SELECT MAX(id) FROM test_results t2 WHERE t2.user_id=tr.user_id AND t2.course_id=tr.course_id)
")->fetchColumn();

// === Статистика по курсам ===
$courseStats = $pdo->query("
    SELECT c.title,
           COUNT(tr.id) AS total_attempts,
           SUM(tr.passed) AS passed_count,
           COUNT(tr.id) - SUM(tr.passed) AS failed_count,
           ROUND(AVG(tr.score), 1) AS avg_score,
           ROUND(SUM(tr.passed)/COUNT(tr.id)*100, 0) AS pass_rate
    FROM courses c
    LEFT JOIN test_results tr ON tr.course_id = c.id
    GROUP BY c.id, c.title
    ORDER BY c.sort_order
")->fetchAll();

// === Результаты по сотрудникам ===
$employeeStats = $pdo->query("
    SELECT u.id, u.last_name, u.first_name, u.department,
           COUNT(tr.id) AS total_attempts,
           SUM(tr.passed) AS passed_count,
           ROUND(AVG(CASE WHEN tr.passed=1 THEN tr.score END), 1) AS avg_score,
           (SELECT COUNT(*) FROM enrollments e WHERE e.user_id=u.id) AS total_courses,
           (SELECT COUNT(*) FROM enrollments e WHERE e.user_id=u.id AND e.status='passed') AS passed_courses,
           (SELECT MIN(tr2.next_test_date) FROM test_results tr2
            WHERE tr2.user_id=u.id AND tr2.passed=1
            AND tr2.id=(SELECT MAX(id) FROM test_results t3 WHERE t3.user_id=tr2.user_id AND t3.course_id=tr2.course_id)
            AND tr2.next_test_date < CURDATE()) AS overdue_date
    FROM users u
    LEFT JOIN test_results tr ON tr.user_id = u.id
    WHERE u.role = 'employee'
    GROUP BY u.id
    ORDER BY passed_count DESC, u.last_name
")->fetchAll();

// === История всех тестов ===
$history = $pdo->query("
    SELECT tr.*, u.last_name, u.first_name, c.title AS course_title
    FROM test_results tr
    JOIN users u ON u.id = tr.user_id
    JOIN courses c ON c.id = tr.course_id
    ORDER BY tr.passed_at DESC
    LIMIT 50
")->fetchAll();

$passRate = $totalTests > 0 ? round($passedTests / $totalTests * 100) : 0;

$pageTitle = 'Статистика обучения';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="mb-0">Статистика обучения</h4>
        <p class="text-muted small mb-0">Обновлено: <?= date('d.m.Y H:i') ?></p>
    </div>
    <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-printer me-1"></i>Печать
    </button>
</div>

<!-- Общие показатели -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-2">
        <div class="stat-card bg-primary">
            <div class="stat-num"><?= $totalEmployees ?></div>
            <div class="stat-label">Сотрудников</div>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stat-card bg-secondary">
            <div class="stat-num"><?= $totalTests ?></div>
            <div class="stat-label">Всего попыток</div>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stat-card bg-success">
            <div class="stat-num"><?= $passedTests ?></div>
            <div class="stat-label">Пройдено</div>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stat-card bg-danger">
            <div class="stat-num"><?= $failedTests ?></div>
            <div class="stat-label">Не пройдено</div>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stat-card bg-info">
            <div class="stat-num"><?= $avgScore ?>%</div>
            <div class="stat-label">Средний балл</div>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stat-card bg-warning">
            <div class="stat-num"><?= $overdueCount ?></div>
            <div class="stat-label">Просрочено</div>
        </div>
    </div>
</div>

<!-- Общий прогресс -->
<div class="card mb-4">
    <div class="card-body">
        <div class="d-flex justify-content-between small mb-1">
            <span class="text-muted">Общий процент сдачи тестов</span>
            <strong><?= $passRate ?>%</strong>
        </div>
        <div class="progress mb-1" style="height:12px;">
            <div class="progress-bar bg-success" style="width:<?= $passRate ?>%"></div>
        </div>
        <div class="d-flex justify-content-between small text-muted">
            <span><i class="bi bi-check-circle-fill text-success me-1"></i>Пройдено: <?= $passedTests ?></span>
            <span><i class="bi bi-x-circle-fill text-danger me-1"></i>Не пройдено: <?= $failedTests ?></span>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Статистика по курсам -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><h6 class="mb-0"><i class="bi bi-bar-chart me-2"></i>Статистика по курсам</h6></div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Курс</th>
                            <th class="text-center">Попыток</th>
                            <th class="text-center">Пройдено</th>
                            <th class="text-center">Средний балл</th>
                            <th>Процент сдачи</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($courseStats as $cs): ?>
                    <tr>
                        <td class="small"><?= htmlspecialchars($cs['title']) ?></td>
                        <td class="text-center"><?= $cs['total_attempts'] ?? 0 ?></td>
                        <td class="text-center">
                            <span class="badge bg-success"><?= $cs['passed_count'] ?? 0 ?></span>
                            <?php if ($cs['failed_count'] > 0): ?>
                            <span class="badge bg-danger"><?= $cs['failed_count'] ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center"><?= $cs['avg_score'] ?? '—' ?>%</td>
                        <td style="min-width:120px;">
                            <?php $pr = $cs['pass_rate'] ?? 0; ?>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height:8px;">
                                    <div class="progress-bar bg-<?= $pr >= 70 ? 'success' : ($pr >= 40 ? 'warning' : 'danger') ?>"
                                         style="width:<?= $pr ?>%"></div>
                                </div>
                                <small><?= $pr ?>%</small>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Статистика по сотрудникам -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><h6 class="mb-0"><i class="bi bi-people me-2"></i>Прогресс сотрудников</h6></div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Сотрудник</th>
                            <th class="text-center">Курсов</th>
                            <th class="text-center">Ср. балл</th>
                            <th class="text-center">Статус</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($employeeStats as $es): ?>
                    <tr class="<?= $es['overdue_date'] ? 'table-danger' : '' ?>">
                        <td>
                            <a href="/ggu_training/curator/employee.php?id=<?= $es['id'] ?>" class="text-decoration-none">
                                <?= htmlspecialchars($es['last_name'] . ' ' . $es['first_name']) ?>
                            </a>
                            <?php if ($es['overdue_date']): ?>
                            <br><small class="text-danger"><i class="bi bi-exclamation-triangle me-1"></i>Просрочено</small>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php $pc = (int)$es['passed_courses']; $tc = (int)$es['total_courses']; ?>
                            <span class="badge bg-<?= $pc==$tc ? 'success' : ($pc>0 ? 'warning text-dark' : 'secondary') ?>">
                                <?= $pc ?>/<?= $tc ?>
                            </span>
                        </td>
                        <td class="text-center small"><?= $es['avg_score'] ?? '—' ?>%</td>
                        <td class="text-center">
                            <?php if ($pc == $tc && $tc > 0): ?>
                                <i class="bi bi-check-circle-fill text-success" title="Все курсы пройдены"></i>
                            <?php elseif ($es['total_attempts'] > 0): ?>
                                <i class="bi bi-hourglass-split text-warning" title="В процессе"></i>
                            <?php else: ?>
                                <i class="bi bi-circle text-secondary" title="Не начато"></i>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- История тестирований -->
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h6 class="mb-0"><i class="bi bi-clock-history me-2"></i>История тестирований (последние 50)</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Сотрудник</th>
                        <th>Курс</th>
                        <th class="text-center">Балл</th>
                        <th class="text-center">Результат</th>
                        <th>Дата</th>
                        <th>Следующий тест</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($history as $h): ?>
                <tr>
                    <td><?= htmlspecialchars($h['last_name'] . ' ' . $h['first_name']) ?></td>
                    <td class="small text-muted"><?= htmlspecialchars($h['course_title']) ?></td>
                    <td class="text-center">
                        <span class="badge bg-<?= $h['passed'] ? 'success' : 'danger' ?>">
                            <?= number_format($h['score'], 0) ?>%
                        </span>
                    </td>
                    <td class="text-center">
                        <?= $h['passed']
                            ? '<i class="bi bi-check-circle-fill text-success"></i>'
                            : '<i class="bi bi-x-circle-fill text-danger"></i>' ?>
                    </td>
                    <td class="small"><?= date('d.m.Y H:i', strtotime($h['passed_at'])) ?></td>
                    <td class="small <?= $h['passed'] && $h['next_test_date'] < date('Y-m-d') ? 'text-danger fw-bold' : 'text-muted' ?>">
                        <?= $h['passed'] ? date('d.m.Y', strtotime($h['next_test_date'])) : '—' ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($history)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Тестирования ещё не проводились</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
