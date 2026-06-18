<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('curator');
require_once __DIR__ . '/../config/db.php';

$empId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'employee'");
$stmt->execute([$empId]);
$emp = $stmt->fetch();
if (!$emp) { header('Location: /ggu_training/curator/index.php'); exit; }

$stmt = $pdo->prepare("
    SELECT c.title, e.status,
           tr.score, tr.passed, tr.passed_at, tr.next_test_date
    FROM courses c
    JOIN enrollments e ON e.course_id = c.id AND e.user_id = ?
    LEFT JOIN test_results tr ON tr.course_id = c.id AND tr.user_id = ?
        AND tr.id = (SELECT MAX(id) FROM test_results WHERE course_id = c.id AND user_id = ?)
    ORDER BY c.sort_order
");
$stmt->execute([$empId, $empId, $empId]);
$courses = $stmt->fetchAll();

// История тестов
$stmt = $pdo->prepare("
    SELECT tr.*, c.title AS course_title
    FROM test_results tr JOIN courses c ON c.id = tr.course_id
    WHERE tr.user_id = ? ORDER BY tr.passed_at DESC
");
$stmt->execute([$empId]);
$history = $stmt->fetchAll();

$pageTitle = 'Сотрудник — ' . $emp['last_name'] . ' ' . $emp['first_name'];
require_once __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="/ggu_training/curator/index.php">Куратор</a></li>
        <li class="breadcrumb-item active"><?= htmlspecialchars($emp['last_name'] . ' ' . $emp['first_name']) ?></li>
    </ol>
</nav>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center"
                         style="width:56px;height:56px;font-size:1.5rem;color:#0d6efd;">
                        <?= mb_strtoupper(mb_substr($emp['last_name'], 0, 1)) ?>
                    </div>
                    <div>
                        <h5 class="mb-0"><?= htmlspecialchars($emp['last_name'] . ' ' . $emp['first_name'] . ' ' . $emp['middle_name']) ?></h5>
                        <p class="text-muted mb-0 small"><?= htmlspecialchars($emp['position']) ?></p>
                    </div>
                </div>
                <hr>
                <p class="small mb-1"><i class="bi bi-building me-1 text-muted"></i><?= htmlspecialchars($emp['department'] ?: '—') ?></p>
                <p class="small mb-0"><i class="bi bi-envelope me-1 text-muted"></i><?= htmlspecialchars($emp['email']) ?></p>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header"><h6 class="mb-0">Статус по курсам</h6></div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Курс</th><th class="text-center">Статус</th><th class="text-center">Балл</th><th>Следующий тест</th></tr></thead>
                    <tbody>
                    <?php foreach ($courses as $c): ?>
                    <tr class="<?= deadlineClass($c['next_test_date']) ?>">
                        <td><?= htmlspecialchars($c['title']) ?></td>
                        <td class="text-center"><?= statusLabel($c['status']) ?></td>
                        <td class="text-center">
                            <?= $c['score'] !== null ? number_format($c['score'], 0) . '%' : '—' ?>
                        </td>
                        <td>
                            <?= $c['next_test_date'] ? date('d.m.Y', strtotime($c['next_test_date'])) : '—' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if ($history): ?>
        <div class="card">
            <div class="card-header"><h6 class="mb-0">История тестирования</h6></div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Курс</th><th class="text-center">Балл</th><th class="text-center">Результат</th><th>Дата</th></tr></thead>
                    <tbody>
                    <?php foreach ($history as $h): ?>
                    <tr>
                        <td><?= htmlspecialchars($h['course_title']) ?></td>
                        <td class="text-center"><?= number_format($h['score'], 0) ?>%</td>
                        <td class="text-center">
                            <?= $h['passed']
                                ? '<span class="badge bg-success">Пройден</span>'
                                : '<span class="badge bg-danger">Не пройден</span>' ?>
                        </td>
                        <td><?= date('d.m.Y H:i', strtotime($h['passed_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
