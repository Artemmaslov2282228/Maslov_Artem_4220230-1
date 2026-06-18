<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('employee');
require_once __DIR__ . '/../config/db.php';

$userId = $_SESSION['user_id'];

// Курсы с последним результатом
$stmt = $pdo->prepare("
    SELECT c.id, c.title, c.description, e.status,
           tr.score, tr.passed_at, tr.next_test_date,
           tr.passed AS tr_passed
    FROM courses c
    JOIN enrollments e ON e.course_id = c.id AND e.user_id = ?
    LEFT JOIN test_results tr ON tr.course_id = c.id AND tr.user_id = ?
        AND tr.id = (SELECT MAX(id) FROM test_results WHERE course_id = c.id AND user_id = ?)
    ORDER BY c.sort_order
");
$stmt->execute([$userId, $userId, $userId]);
$courses = $stmt->fetchAll();

$passed  = count(array_filter($courses, fn($c) => $c['tr_passed']));
$total   = count($courses);
$percent = $total ? round($passed / $total * 100) : 0;

$pageTitle = 'Мои курсы';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col">
        <h4 class="mb-0">Мои курсы</h4>
        <p class="text-muted mb-0">Пройдите все обязательные курсы по охране труда</p>
    </div>
    <div class="col-auto">
        <span class="badge bg-primary fs-6"><?= $passed ?>/<?= $total ?> пройдено</span>
    </div>
</div>

<?php if ($total): ?>
<div class="mb-4">
    <div class="d-flex justify-content-between small text-muted mb-1">
        <span>Прогресс обучения</span><span><?= $percent ?>%</span>
    </div>
    <div class="progress">
        <div class="progress-bar bg-success" style="width: <?= $percent ?>%"></div>
    </div>
</div>
<?php endif; ?>

<div class="row g-4">
<?php foreach ($courses as $course): ?>
    <?php
    $hasResult   = $course['tr_passed'] !== null;
    $isPassed    = (bool)$course['tr_passed'];
    $nextDate    = $course['next_test_date'];
    $overdue     = $nextDate && new DateTime($nextDate) < new DateTime();
    $soonDue     = $nextDate && !$overdue && (new DateTime($nextDate))->diff(new DateTime())->days <= 30;
    ?>
    <div class="col-md-4">
        <div class="card h-100 course-card">
            <div class="card-body d-flex flex-column">
                <div class="d-flex align-items-start mb-3 gap-3">
                    <div class="rounded-3 p-2 <?= $isPassed ? 'bg-success' : 'bg-primary' ?> bg-opacity-10">
                        <i class="bi bi-<?= $isPassed ? 'check-circle-fill text-success' : 'book text-primary' ?>" style="font-size:1.5rem;"></i>
                    </div>
                    <div>
                        <h6 class="mb-1"><?= htmlspecialchars($course['title']) ?></h6>
                        <?= statusLabel($course['status']) ?>
                    </div>
                </div>

                <p class="text-muted small flex-grow-1"><?= htmlspecialchars($course['description']) ?></p>

                <?php if ($hasResult): ?>
                <div class="mb-3">
                    <?php if ($isPassed): ?>
                        <div class="alert alert-success py-2 mb-2 small">
                            <i class="bi bi-check-circle me-1"></i>
                            Результат: <strong><?= number_format($course['score'], 0) ?>%</strong>
                            · <?= date('d.m.Y', strtotime($course['passed_at'])) ?>
                        </div>
                        <?php if ($nextDate): ?>
                        <div class="alert <?= $overdue ? 'alert-danger' : ($soonDue ? 'alert-warning' : 'alert-info') ?> py-2 small">
                            <i class="bi bi-calendar<?= $overdue ? '-x' : ($soonDue ? '-check' : '') ?> me-1"></i>
                            <?= $overdue ? 'Просрочено! ' : ($soonDue ? 'Скоро: ' : 'Следующее: ') ?>
                            <strong><?= date('d.m.Y', strtotime($nextDate)) ?></strong>
                        </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="alert alert-danger py-2 small">
                            <i class="bi bi-x-circle me-1"></i>
                            Результат: <strong><?= number_format($course['score'], 0) ?>%</strong> — не пройден
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="mt-auto">
                    <a href="/ggu_training/employee/course.php?id=<?= $course['id'] ?>"
                       class="btn btn-<?= $isPassed && !$overdue ? 'outline-success' : 'primary' ?> w-100">
                        <i class="bi bi-<?= $isPassed && !$overdue ? 'eye' : 'play-circle' ?> me-1"></i>
                        <?= $isPassed && !$overdue ? 'Просмотреть материалы' : 'Перейти к курсу' ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
