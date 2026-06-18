<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/db.php';

$msg = '';

// Добавить пользователя
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $lastName   = trim($_POST['last_name'] ?? '');
    $firstName  = trim($_POST['first_name'] ?? '');
    $middleName = trim($_POST['middle_name'] ?? '');
    $position   = trim($_POST['position'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $role       = $_POST['role'] ?? 'employee';

    if ($lastName && $firstName && $email && $password) {
        try {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO users (last_name,first_name,middle_name,position,department,email,password_hash,role) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->execute([$lastName, $firstName, $middleName, $position, $department, $email, $hash, $role]);
            $newId = $pdo->lastInsertId();

            // Назначаем курсы сотруднику
            if ($role === 'employee') {
                $courses = $pdo->query("SELECT id FROM courses")->fetchAll();
                $ins = $pdo->prepare("INSERT IGNORE INTO enrollments (user_id, course_id) VALUES (?,?)");
                foreach ($courses as $c) { $ins->execute([$newId, $c['id']]); }
            }
            $msg = '<div class="alert alert-success">Пользователь добавлен. Курсы назначены автоматически.</div>';
        } catch (PDOException $e) {
            $msg = '<div class="alert alert-danger">Ошибка: пользователь с таким email уже существует.</div>';
        }
    } else {
        $msg = '<div class="alert alert-warning">Заполните все обязательные поля.</div>';
    }
}

// Удалить пользователя
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $delId = (int)$_POST['user_id'];
    if ($delId !== (int)$_SESSION['user_id']) {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$delId]);
        $msg = '<div class="alert alert-success">Пользователь удалён.</div>';
    } else {
        $msg = '<div class="alert alert-danger">Нельзя удалить собственный аккаунт.</div>';
    }
}

$users = $pdo->query("SELECT * FROM users ORDER BY role, last_name")->fetchAll();
$roleLabels = ['admin'=>'Администратор','curator'=>'Куратор','employee'=>'Сотрудник'];
$roleBadges = ['admin'=>'danger','curator'=>'warning','employee'=>'success'];

$pageTitle = 'Управление пользователями';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <h4 class="mb-0">Пользователи</h4>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="bi bi-person-plus me-1"></i>Добавить
    </button>
</div>

<?= $msg ?>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>ФИО</th><th>Email</th><th>Должность</th><th>Роль</th><th>Дата</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($u['last_name'] . ' ' . $u['first_name'] . ' ' . $u['middle_name']) ?></strong></td>
                    <td class="small text-muted"><?= htmlspecialchars($u['email']) ?></td>
                    <td class="small"><?= htmlspecialchars($u['position'] ?: '—') ?></td>
                    <td><span class="badge bg-<?= $roleBadges[$u['role']] ?>"><?= $roleLabels[$u['role']] ?></span></td>
                    <td class="small"><?= date('d.m.Y', strtotime($u['created_at'])) ?></td>
                    <td>
                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                        <form method="post" onsubmit="return confirm('Удалить пользователя?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Модальное окно добавления -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Добавить пользователя</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Фамилия <span class="text-danger">*</span></label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Имя <span class="text-danger">*</span></label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Отчество</label>
                            <input type="text" name="middle_name" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Должность</label>
                            <input type="text" name="position" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Подразделение</label>
                            <input type="text" name="department" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Пароль <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Роль</label>
                            <select name="role" class="form-select">
                                <option value="employee">Сотрудник</option>
                                <option value="curator">Куратор</option>
                                <option value="admin">Администратор</option>
                            </select>
                        </div>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
