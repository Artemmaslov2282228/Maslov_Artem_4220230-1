<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('curator');
require_once __DIR__ . '/../config/db.php';

// Все сотрудники с результатами
$stmt = $pdo->query("
    SELECT u.id, u.last_name, u.first_name, u.middle_name, u.position, u.department,
           COUNT(e.id) AS total_courses,
           SUM(CASE WHEN e.status = 'passed' THEN 1 ELSE 0 END) AS passed_courses,
           (
               SELECT MIN(tr.next_test_date)
               FROM test_results tr
               WHERE tr.user_id = u.id AND tr.passed = 1
               AND tr.id = (SELECT MAX(id) FROM test_results t2 WHERE t2.user_id = tr.user_id AND t2.course_id = tr.course_id)
           ) AS nearest_deadline
    FROM users u
    JOIN enrollments e ON e.user_id = u.id
    WHERE u.role = 'employee'
    GROUP BY u.id
    ORDER BY nearest_deadline ASC, u.last_name
");
$employees = $stmt->fetchAll();

$totalEmp     = count($employees);
$allPassed    = count(array_filter($employees, fn($e) => $e['passed_courses'] == $e['total_courses']));
$overdue      = count(array_filter($employees, fn($e) => $e['nearest_deadline'] && new DateTime($e['nearest_deadline']) < new DateTime()));
$soonDue      = count(array_filter($employees, fn($e) => $e['nearest_deadline'] && !( new DateTime($e['nearest_deadline']) < new DateTime()) && (new DateTime($e['nearest_deadline']))->diff(new DateTime())->days <= 30));

$pageTitle = 'Панель куратора';
require_once __DIR__ . '/../includes/header.php';
?>

<h4 class="mb-4">Панель куратора</h4>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="stat-card bg-primary">
            <div class="stat-num"><?= $totalEmp ?></div>
            <div class="stat-label">Всего сотрудников</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card bg-success">
            <div class="stat-num"><?= $allPassed ?></div>
            <div class="stat-label">Обучение завершено</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card bg-warning">
            <div class="stat-num"><?= $soonDue ?></div>
            <div class="stat-label">Срок истекает (30 дн.)</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card bg-danger">
            <div class="stat-num"><?= $overdue ?></div>
            <div class="stat-label">Просрочено</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h6 class="mb-0"><i class="bi bi-people me-2"></i>Сотрудники</h6>
        <a href="/ggu_training/curator/report.php" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-file-earmark-text me-1"></i>Полный отчёт
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Сотрудник</th>
                        <th>Должность / Подразделение</th>
                        <th class="text-center">Курсов пройдено</th>
                        <th>Ближайший дедлайн</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($employees as $emp): ?>
                    <?php
                    $dl    = $emp['nearest_deadline'];
                    $trCls = deadlineClass($dl);
                    ?>
                    <tr class="<?= $trCls ?>">
                        <td>
                            <strong><?= htmlspecialchars($emp['last_name'] . ' ' . $emp['first_name']) ?></strong>
                        </td>
                        <td>
                            <span class="text-muted small">
                                <?= htmlspecialchars($emp['position']) ?>
                                <?php if ($emp['department']): ?>· <?= htmlspecialchars($emp['department']) ?><?php endif; ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <?php $p = (int)$emp['passed_courses']; $t = (int)$emp['total_courses']; ?>
                            <span class="badge bg-<?= $p == $t ? 'success' : ($p > 0 ? 'warning text-dark' : 'secondary') ?>">
                                <?= $p ?>/<?= $t ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($dl): ?>
                                <?php if (new DateTime($dl) < new DateTime()): ?>
                                    <i class="bi bi-calendar-x text-danger me-1"></i>
                                    <strong class="text-danger"><?= date('d.m.Y', strtotime($dl)) ?></strong>
                                    <span class="badge bg-danger ms-1">Просрочено</span>
                                <?php elseif ((new DateTime($dl))->diff(new DateTime())->days <= 30): ?>
                                    <i class="bi bi-calendar-check text-warning me-1"></i>
                                    <strong><?= date('d.m.Y', strtotime($dl)) ?></strong>
                                    <span class="badge bg-warning text-dark ms-1">Скоро</span>
                                <?php else: ?>
                                    <i class="bi bi-calendar text-muted me-1"></i>
                                    <?= date('d.m.Y', strtotime($dl)) ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="/ggu_training/curator/employee.php?id=<?= $emp['id'] ?>"
                               class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-eye me-1"></i>Детали
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
