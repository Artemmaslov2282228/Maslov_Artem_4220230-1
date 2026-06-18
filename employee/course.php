<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('employee');
require_once __DIR__ . '/../config/db.php';

$userId   = $_SESSION['user_id'];
$courseId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->execute([$courseId]);
$course = $stmt->fetch();
if (!$course) { header('Location: /ggu_training/employee/index.php'); exit; }

// Проверяем назначение
$stmt = $pdo->prepare("SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?");
$stmt->execute([$userId, $courseId]);
if (!$stmt->fetch()) { header('Location: /ggu_training/employee/index.php'); exit; }

// Последний результат
$stmt = $pdo->prepare("SELECT * FROM test_results WHERE user_id = ? AND course_id = ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$userId, $courseId]);
$lastResult = $stmt->fetch();

// Обновляем статус на in_progress
$pdo->prepare("UPDATE enrollments SET status = 'in_progress' WHERE user_id = ? AND course_id = ? AND status = 'not_started'")
    ->execute([$userId, $courseId]);

$pageTitle = htmlspecialchars($course['title']);
require_once __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="/ggu_training/employee/index.php">Мои курсы</a></li>
        <li class="breadcrumb-item active"><?= htmlspecialchars($course['title']) ?></li>
    </ol>
</nav>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-book me-2"></i><?= htmlspecialchars($course['title']) ?></h5>
            </div>
            <div class="card-body">
                <div class="course-content">
                    <?= $course['content'] ?>
                </div>
            </div>
        </div>

        <div class="d-grid">
            <a href="/ggu_training/employee/test.php?course_id=<?= $courseId ?>"
               class="btn btn-success btn-lg">
                <i class="bi bi-clipboard-check me-2"></i>Перейти к тестированию
            </a>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <h6 class="card-title"><i class="bi bi-info-circle text-primary me-2"></i>О курсе</h6>
                <p class="text-muted small"><?= htmlspecialchars($course['description']) ?></p>
                <hr>
                <p class="small mb-1"><i class="bi bi-check2-circle text-success me-1"></i>Проходной балл: <strong>70%</strong></p>
                <p class="small mb-0"><i class="bi bi-calendar-check text-info me-1"></i>Действует: <strong>180 дней</strong></p>
            </div>
        </div>

        <?php if ($lastResult): ?>
        <div class="card border-<?= $lastResult['passed'] ? 'success' : 'danger' ?>">
            <div class="card-body">
                <h6 class="card-title">Последний результат</h6>
                <div class="result-circle mb-3 <?= $lastResult['passed'] ? 'result-pass' : 'result-fail' ?>">
                    <?= number_format($lastResult['score'], 0) ?>%
                </div>
                <p class="text-center small mb-1">
                    <?= $lastResult['passed']
                        ? '<i class="bi bi-check-circle-fill text-success me-1"></i>Тест пройден'
                        : '<i class="bi bi-x-circle-fill text-danger me-1"></i>Тест не пройден' ?>
                </p>
                <p class="text-center text-muted small mb-0">
                    <?= date('d.m.Y H:i', strtotime($lastResult['passed_at'])) ?>
                </p>
                <?php if ($lastResult['passed']): ?>
                <hr class="my-2">
                <p class="text-center small mb-0">
                    <i class="bi bi-calendar me-1 text-info"></i>
                    Следующее: <strong><?= date('d.m.Y', strtotime($lastResult['next_test_date'])) ?></strong>
                </p>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
