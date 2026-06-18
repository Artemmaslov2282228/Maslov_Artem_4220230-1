<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/db.php';

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $cont  = trim($_POST['content'] ?? '');
        if ($title) {
            $pdo->prepare("INSERT INTO courses (title,description,content) VALUES (?,?,?)")
                ->execute([$title, $desc, $cont]);
            $msg = '<div class="alert alert-success">Курс добавлен.</div>';
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['course_id'];
        $pdo->prepare("DELETE FROM courses WHERE id = ?")->execute([$id]);
        $msg = '<div class="alert alert-success">Курс удалён.</div>';
    } elseif ($action === 'edit') {
        $id    = (int)$_POST['course_id'];
        $title = trim($_POST['title'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $cont  = trim($_POST['content'] ?? '');
        if ($title) {
            $pdo->prepare("UPDATE courses SET title=?,description=?,content=? WHERE id=?")
                ->execute([$title, $desc, $cont, $id]);
            $msg = '<div class="alert alert-success">Курс обновлён.</div>';
        }
    }
}

// ИСПРАВЛЕНО: добавлено "courses" перед "c"
$courses = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM questions WHERE course_id=c.id) as q_count FROM courses c ORDER BY c.sort_order")->fetchAll();

$pageTitle = 'Управление курсами';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <h4 class="mb-0">Курсы</h4>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-plus-circle me-1"></i>Добавить курс
    </button>
</div>

<?= $msg ?>

<div class="row g-4">
<?php foreach ($courses as $c): ?>
<div class="col-md-6 col-lg-4">
    <div class="card h-100">
        <div class="card-body">
            <h6 class="card-title"><?= htmlspecialchars($c['title']) ?></h6>
            <p class="text-muted small"><?= htmlspecialchars($c['description']) ?></p>
            <p class="small mb-3"><i class="bi bi-question-circle text-info me-1"></i>Вопросов в тесте: <strong><?= $c['q_count'] ?></strong></p>
            <div class="d-flex gap-2">
                <button class="btn btn-sm btn-outline-primary"
                    onclick='openEdit(<?= $c["id"] ?>, <?= json_encode($c["title"]) ?>, <?= json_encode($c["description"]) ?>, <?= json_encode($c["content"]) ?>)'>
                    <i class="bi bi-pencil"></i> Редактировать
                </button>
                <form method="post" onsubmit="return confirm('Удалить курс и все его данные?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>

<!-- Добавить курс -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Добавить курс</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Название <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Описание</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Содержание (HTML)</label>
                        <textarea name="content" class="form-control" rows="8" placeholder="<h4>Раздел 1</h4><p>Текст...</p>"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                    <button type="submit" class="btn btn-primary">Добавить</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Редактировать курс -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Редактировать курс</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="course_id" id="editId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Название</label>
                        <input type="text" name="title" id="editTitle" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Описание</label>
                        <textarea name="description" id="editDesc" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Содержание (HTML)</label>
                        <textarea name="content" id="editContent" class="form-control" rows="8"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                    <button type="submit" class="btn btn-primary">Сохранить</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openEdit(id, title, desc, content) {
    document.getElementById('editId').value = id;
    document.getElementById('editTitle').value = title;
    document.getElementById('editDesc').value = desc;
    document.getElementById('editContent').value = content;
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>