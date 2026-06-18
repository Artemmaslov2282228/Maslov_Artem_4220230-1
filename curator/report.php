<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('curator');
require_once __DIR__ . '/../config/db.php';

$stmt = $pdo->query("
    SELECT u.id, u.last_name, u.first_name, u.middle_name, u.position, u.department,
           c.title AS course_title, e.status,
           tr.score, tr.passed, tr.passed_at, tr.next_test_date
    FROM users u
    JOIN enrollments e ON e.user_id = u.id
    JOIN courses c ON c.id = e.course_id
    LEFT JOIN test_results tr ON tr.course_id = e.course_id AND tr.user_id = u.id
        AND tr.id = (SELECT MAX(id) FROM test_results WHERE course_id = e.course_id AND user_id = u.id)
    WHERE u.role = 'employee'
    ORDER BY u.last_name, c.sort_order
");
$rows = $stmt->fetchAll();

$pageTitle = 'Отчёт по обучению';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="mb-0">Отчёт по обучению</h4>
        <p class="text-muted small mb-0">Сформирован: <?= date('d.m.Y H:i') ?></p>
    </div>
    <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-printer me-1"></i>Печать
    </button>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Сотрудник</th>
                        <th>Должность</th>
                        <th>Подразделение</th>
                        <th>Курс</th>
                        <th class="text-center">Статус</th>
                        <th class="text-center">Балл</th>
                        <th>Дата прохождения</th>
                        <th>Следующий тест</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                <tr class="<?= deadlineClass($r['next_test_date']) ?>">
                    <td><?= htmlspecialchars($r['last_name'] . ' ' . $r['first_name']) ?></td>
                    <td class="small"><?= htmlspecialchars($r['position']) ?></td>
                    <td class="small"><?= htmlspecialchars($r['department']) ?></td>
                    <td class="small"><?= htmlspecialchars($r['course_title']) ?></td>
                    <td class="text-center"><?= statusLabel($r['status']) ?></td>
                    <td class="text-center"><?= $r['score'] !== null ? number_format($r['score'], 0) . '%' : '—' ?></td>
                    <td class="small"><?= $r['passed_at'] ? date('d.m.Y', strtotime($r['passed_at'])) : '—' ?></td>
                    <td class="small <?= $r['next_test_date'] && new DateTime($r['next_test_date']) < new DateTime() ? 'text-danger fw-bold' : '' ?>">
                        <?= $r['next_test_date'] ? date('d.m.Y', strtotime($r['next_test_date'])) : '—' ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
