<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/db.php';

$msg      = '';
$courseId = (int)($_GET['course_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_question') {
        $cid  = (int)$_POST['course_id'];
        $text = trim($_POST['question_text'] ?? '');
        $answers = $_POST['answers'] ?? [];
        $correct = (int)($_POST['correct'] ?? 0);
        if ($text && count($answers) >= 2) {
            $pdo->prepare("INSERT INTO questions (course_id, question_text) VALUES (?,?)")->execute([$cid, $text]);
            $qid = $pdo->lastInsertId();
            foreach ($answers as $i => $ans) {
                $ans = trim($ans);
                if ($ans) {
                    $pdo->prepare("INSERT INTO answers (question_id, answer_text, is_correct) VALUES (?,?,?)")
                        ->execute([$qid, $ans, ($i == $correct) ? 1 : 0]);
                }
            }
            $msg = '<div class="alert alert-success">Вопрос добавлен.</div>';
            $courseId = $cid;
        }
    } elseif ($action === 'delete_question') {
        $qid = (int)$_POST['question_id'];
        $courseId = (int)$_POST['course_id'];
        $pdo->prepare("DELETE FROM questions WHERE id = ?")->execute([$qid]);
        $msg = '<div class="alert alert-success">Вопрос удалён.</div>';
    }
}

$courses = $pdo->query("SELECT * FROM courses ORDER BY sort_order")->fetchAll();
$questions = [];
$selectedCourse = null;

if ($courseId) {
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$courseId]);
    $selectedCourse = $stmt->fetch();

    $stmt = $pdo->prepare("SELECT * FROM questions WHERE course_id = ? ORDER BY sort_order");
    $stmt->execute([$courseId]);
    $questions = $stmt->fetchAll();
    foreach ($questions as &$q) {
        $stmt = $pdo->prepare("SELECT * FROM answers WHERE question_id = ?");
        $stmt->execute([$q['id']]);
        $q['answers'] = $stmt->fetchAll();
    }
    unset($q);
}

$pageTitle = 'Управление тестами';
require_once __DIR__ . '/../includes/header.php';
?>

<h4 class="mb-4">Тесты</h4>

<?= $msg ?>

<div class="row g-4">
    <div class="col-lg-3">
        <div class="card">
            <div class="card-header"><h6 class="mb-0">Выберите курс</h6></div>
            <div class="list-group list-group-flush">
            <?php foreach ($courses as $c): ?>
                <a href="?course_id=<?= $c['id'] ?>"
                   class="list-group-item list-group-item-action <?= $courseId == $c['id'] ? 'active' : '' ?>">
                    <?= htmlspecialchars($c['title']) ?>
                </a>
            <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <?php if ($selectedCourse): ?>
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h5 class="mb-0"><?= htmlspecialchars($selectedCourse['title']) ?></h5>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addQModal">
                <i class="bi bi-plus-circle me-1"></i>Добавить вопрос
            </button>
        </div>

        <?php if (empty($questions)): ?>
        <div class="alert alert-info">Вопросов пока нет. Добавьте первый вопрос.</div>
        <?php endif; ?>

        <?php foreach ($questions as $i => $q): ?>
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <p class="fw-semibold mb-2">
                        <span class="badge bg-primary me-2"><?= $i + 1 ?></span>
                        <?= htmlspecialchars($q['question_text']) ?>
                    </p>
                    <form method="post" onsubmit="return confirm('Удалить вопрос?')">
                        <input type="hidden" name="action" value="delete_question">
                        <input type="hidden" name="question_id" value="<?= $q['id'] ?>">
                        <input type="hidden" name="course_id" value="<?= $courseId ?>">
                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                    </form>
                </div>
                <ul class="list-unstyled mb-0">
                <?php foreach ($q['answers'] as $a): ?>
                    <li class="py-1 <?= $a['is_correct'] ? 'text-success fw-semibold' : 'text-muted' ?>">
                        <i class="bi bi-<?= $a['is_correct'] ? 'check-circle-fill' : 'circle' ?> me-1"></i>
                        <?= htmlspecialchars($a['answer_text']) ?>
                    </li>
                <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endforeach; ?>

        <!-- Добавить вопрос -->
        <div class="modal fade" id="addQModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Добавить вопрос</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="post">
                        <input type="hidden" name="action" value="add_question">
                        <input type="hidden" name="course_id" value="<?= $courseId ?>">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Вопрос <span class="text-danger">*</span></label>
                                <textarea name="question_text" class="form-control" rows="3" required></textarea>
                            </div>
                            <label class="form-label">Варианты ответов <span class="text-danger">*</span></label>
                            <p class="text-muted small mb-2">Выберите правильный ответ с помощью переключателя.</p>
                            <?php for ($j = 0; $j < 4; $j++): ?>
                            <div class="input-group mb-2">
                                <div class="input-group-text">
                                    <input type="radio" name="correct" value="<?= $j ?>" <?= $j === 0 ? 'checked' : '' ?> title="Правильный ответ">
                                </div>
                                <input type="text" name="answers[]" class="form-control" placeholder="Вариант <?= $j + 1 ?>" <?= $j < 2 ? 'required' : '' ?>>
                            </div>
                            <?php endfor; ?>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                            <button type="submit" class="btn btn-primary">Добавить</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <?php else: ?>
        <div class="alert alert-info">Выберите курс из списка слева для управления вопросами тестов.</div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
