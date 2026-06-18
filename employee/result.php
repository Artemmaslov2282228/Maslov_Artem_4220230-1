<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('employee');
require_once __DIR__ . '/../config/db.php';

$userId   = $_SESSION['user_id'];
$courseId = (int)($_GET['course_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->execute([$courseId]);
$course = $stmt->fetch();
if (!$course) { header('Location: /ggu_training/employee/index.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM test_results WHERE user_id = ? AND course_id = ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$userId, $courseId]);
$result = $stmt->fetch();
if (!$result) { header('Location: /ggu_training/employee/index.php'); exit; }

$pageTitle = 'Результат теста';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card text-center p-4">
            <div class="mb-3">
                <div class="result-circle mx-auto mb-3 <?= $result['passed'] ? 'result-pass' : 'result-fail' ?>">
                    <?= number_format($result['score'], 0) ?>%
                </div>
                <h4 class="<?= $result['passed'] ? 'text-success' : 'text-danger' ?>">
                    <i class="bi bi-<?= $result['passed'] ? 'check-circle-fill' : 'x-circle-fill' ?> me-2"></i>
                    <?= $result['passed'] ? 'Тест успешно пройден!' : 'Тест не пройден' ?>
                </h4>
                <p class="text-muted mb-0"><?= htmlspecialchars($course['title']) ?></p>
            </div>

            <hr>

            <div class="row text-start g-3 mb-4">
                <div class="col-6">
                    <p class="text-muted small mb-1">Результат</p>
                    <p class="fw-bold mb-0 <?= $result['passed'] ? 'text-success' : 'text-danger' ?>">
                        <?= number_format($result['score'], 0) ?>%
                    </p>
                </div>
                <div class="col-6">
                    <p class="text-muted small mb-1">Проходной балл</p>
                    <p class="fw-bold mb-0">70%</p>
                </div>
                <div class="col-6">
                    <p class="text-muted small mb-1">Дата прохождения</p>
                    <p class="fw-bold mb-0"><?= date('d.m.Y H:i', strtotime($result['passed_at'])) ?></p>
                </div>
                <?php if ($result['passed']): ?>
                <div class="col-6">
                    <p class="text-muted small mb-1">Следующий тест</p>
                    <p class="fw-bold mb-0 text-info"><?= date('d.m.Y', strtotime($result['next_test_date'])) ?></p>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($result['passed']): ?>
            <div class="alert alert-success text-start py-2 small mb-4">
                <i class="bi bi-info-circle me-1"></i>
                Повторное тестирование необходимо пройти до
                <strong><?= date('d.m.Y', strtotime($result['next_test_date'])) ?></strong>
                (через 180 дней).
            </div>
            <?php else: ?>
            <div class="alert alert-warning text-start py-2 small mb-4">
                <i class="bi bi-arrow-repeat me-1"></i>
                Вы можете пройти тест повторно. Ознакомьтесь с материалами курса ещё раз.
            </div>
            <?php endif; ?>

            <div class="d-grid gap-2">
                <?php if (!$result['passed']): ?>
                <a href="/ggu_training/employee/test.php?course_id=<?= $courseId ?>" class="btn btn-primary">
                    <i class="bi bi-arrow-repeat me-1"></i>Пройти тест повторно
                </a>
                <?php endif; ?>
                <a href="/ggu_training/employee/course.php?id=<?= $courseId ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-book me-1"></i>Вернуться к материалам
                </a>
                <a href="/ggu_training/employee/index.php" class="btn btn-outline-primary">
                    <i class="bi bi-house me-1"></i>К списку курсов
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
