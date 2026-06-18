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

// Вопросы с ответами
$stmt = $pdo->prepare("SELECT * FROM questions WHERE course_id = ? ORDER BY sort_order");
$stmt->execute([$courseId]);
$questions = $stmt->fetchAll();

foreach ($questions as &$q) {
    $stmt = $pdo->prepare("SELECT * FROM answers WHERE question_id = ?");
    $stmt->execute([$q['id']]);
    $q['answers'] = $stmt->fetchAll();
}
unset($q);

// Обработка отправки теста
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correct = 0;
    $total   = count($questions);

    foreach ($questions as $q) {
        $chosen = (int)($_POST['q_' . $q['id']] ?? 0);
        foreach ($q['answers'] as $a) {
            if ($a['id'] == $chosen && $a['is_correct']) {
                $correct++;
                break;
            }
        }
    }

    $score  = $total > 0 ? round($correct / $total * 100, 2) : 0;
    $passed = $score >= 70 ? 1 : 0;
    $nextDate = date('Y-m-d', strtotime('+180 days'));

    $pdo->prepare("INSERT INTO test_results (user_id, course_id, score, passed, next_test_date) VALUES (?,?,?,?,?)")
        ->execute([$userId, $courseId, $score, $passed, $nextDate]);

    $newStatus = $passed ? 'passed' : 'failed';
    $pdo->prepare("UPDATE enrollments SET status = ? WHERE user_id = ? AND course_id = ?")
        ->execute([$newStatus, $userId, $courseId]);

    header("Location: /ggu_training/employee/result.php?course_id={$courseId}");
    exit;
}

$pageTitle = 'Тест — ' . htmlspecialchars($course['title']);
require_once __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="/ggu_training/employee/index.php">Мои курсы</a></li>
        <li class="breadcrumb-item"><a href="/ggu_training/employee/course.php?id=<?= $courseId ?>"><?= htmlspecialchars($course['title']) ?></a></li>
        <li class="breadcrumb-item active">Тестирование</li>
    </ol>
</nav>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-body d-flex align-items-center gap-3">
                <i class="bi bi-clipboard-check text-primary" style="font-size:1.5rem;"></i>
                <div>
                    <h5 class="mb-0"><?= htmlspecialchars($course['title']) ?></h5>
                    <p class="text-muted mb-0 small">Всего вопросов: <?= count($questions) ?> · Проходной балл: 70%</p>
                </div>
            </div>
        </div>

        <form method="post" id="testForm" novalidate>
            <?php foreach ($questions as $i => $q): ?>
            <div class="test-question">
                <p class="fw-semibold mb-3">
                    <span class="badge bg-primary me-2"><?= $i + 1 ?></span>
                    <?= htmlspecialchars($q['question_text']) ?>
                </p>
                <?php foreach ($q['answers'] as $a): ?>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="radio"
                           name="q_<?= $q['id'] ?>"
                           id="a_<?= $a['id'] ?>"
                           value="<?= $a['id'] ?>" required>
                    <label class="form-check-label" for="a_<?= $a['id'] ?>">
                        <?= htmlspecialchars($a['answer_text']) ?>
                    </label>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>

            <div id="validationAlert" class="alert alert-warning d-none">
                <i class="bi bi-exclamation-triangle me-1"></i>
                Пожалуйста, ответьте на все вопросы перед отправкой.
            </div>

            <div class="d-grid mt-3 mb-5">
                <button type="submit" class="btn btn-success btn-lg" id="submitBtn">
                    <i class="bi bi-send-check me-2"></i>Завершить тестирование
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('testForm').addEventListener('submit', function(e) {
    const groups = {};
    document.querySelectorAll('input[type=radio]').forEach(r => {
        if (!groups[r.name]) groups[r.name] = [];
        if (r.checked) groups[r.name].push(r);
    });
    const names = [...new Set([...document.querySelectorAll('input[type=radio]')].map(r => r.name))];
    const unanswered = names.filter(n => !groups[n] || groups[n].length === 0);
    if (unanswered.length > 0) {
        e.preventDefault();
        const alert = document.getElementById('validationAlert');
        alert.classList.remove('d-none');
        alert.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
