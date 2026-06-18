<?php
session_start();
if (!empty($_SESSION['user_id'])) {
    $redirects = ['admin' => 'admin/index.php', 'curator' => 'curator/index.php', 'employee' => 'employee/index.php'];
    header('Location: /ggu_training/' . ($redirects[$_SESSION['role']] ?? ''));
    exit;
}

require_once __DIR__ . '/config/db.php';
$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lastName   = trim($_POST['last_name']   ?? '');
    $firstName  = trim($_POST['first_name']  ?? '');
    $middleName = trim($_POST['middle_name'] ?? '');
    $position   = trim($_POST['position']    ?? '');
    $department = trim($_POST['department']  ?? '');
    $email      = trim($_POST['email']       ?? '');
    $password   = $_POST['password']         ?? '';
    $password2  = $_POST['password2']        ?? '';

    if (!$lastName || !$firstName || !$email || !$password) {
        $error = 'Заполните все обязательные поля.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Введите корректный адрес электронной почты.';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен содержать не менее 6 символов.';
    } elseif ($password !== $password2) {
        $error = 'Пароли не совпадают.';
    } else {
        try {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO users (last_name,first_name,middle_name,position,department,email,password_hash,role) VALUES (?,?,?,?,?,?,?,'employee')");
            $stmt->execute([$lastName, $firstName, $middleName, $position, $department, $email, $hash]);
            $newId = $pdo->lastInsertId();

            // Назначаем все курсы автоматически
            $courses = $pdo->query("SELECT id FROM courses")->fetchAll();
            $ins = $pdo->prepare("INSERT IGNORE INTO enrollments (user_id, course_id) VALUES (?,?)");
            foreach ($courses as $c) { $ins->execute([$newId, $c['id']]); }

            $success = true;
        } catch (PDOException $e) {
            $error = 'Пользователь с таким email уже зарегистрирован.';
        }
    }
}

$pageTitle = 'Регистрация — ГГУ';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $pageTitle ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/ggu_training/assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center py-5" style="min-height:100vh;">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">

            <div class="text-center mb-4">
                <i class="bi bi-shield-check text-primary" style="font-size:3rem;"></i>
                <h4 class="fw-bold mt-2">ГГУ — Охрана труда</h4>
                <p class="text-muted small">Регистрация нового сотрудника</p>
            </div>

            <?php if ($success): ?>
            <div class="card p-4 text-center">
                <i class="bi bi-check-circle-fill text-success" style="font-size:3rem;"></i>
                <h5 class="mt-3">Регистрация прошла успешно!</h5>
                <p class="text-muted">Вам автоматически назначены все обязательные курсы по охране труда.</p>
                <a href="/ggu_training/login.php" class="btn btn-primary mt-2">
                    <i class="bi bi-box-arrow-in-right me-1"></i>Войти в систему
                </a>
            </div>
            <?php else: ?>

            <div class="card p-4">
                <h5 class="mb-4">Создать аккаунт</h5>

                <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 py-2">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>

                <form method="post" novalidate id="regForm">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Фамилия <span class="text-danger">*</span></label>
                            <input type="text" name="last_name" class="form-control"
                                   value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Имя <span class="text-danger">*</span></label>
                            <input type="text" name="first_name" class="form-control"
                                   value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Отчество</label>
                            <input type="text" name="middle_name" class="form-control"
                                   value="<?= htmlspecialchars($_POST['middle_name'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Должность</label>
                            <input type="text" name="position" class="form-control"
                                   value="<?= htmlspecialchars($_POST['position'] ?? '') ?>"
                                   placeholder="Например: Доцент">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Подразделение</label>
                            <input type="text" name="department" class="form-control"
                                   value="<?= htmlspecialchars($_POST['department'] ?? '') ?>"
                                   placeholder="Например: ИТФ">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" name="email" class="form-control"
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                   placeholder="example@ggu.ru" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Пароль <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password" id="password"
                                       class="form-control" placeholder="Минимум 6 символов" required>
                                <button type="button" class="btn btn-outline-secondary" id="togglePass">
                                    <i class="bi bi-eye" id="eyeIcon"></i>
                                </button>
                            </div>
                            <div id="passStrength" class="mt-1"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Повторите пароль <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                <input type="password" name="password2" id="password2"
                                       class="form-control" placeholder="Повторите пароль" required>
                            </div>
                            <div id="passMatch" class="mt-1 small"></div>
                        </div>
                    </div>

                    <div class="alert alert-info py-2 small mb-4">
                        <i class="bi bi-info-circle me-1"></i>
                        После регистрации вам будут автоматически назначены все обязательные курсы по охране труда.
                    </div>

                    <button type="submit" class="btn btn-primary w-100" id="submitBtn">
                        <i class="bi bi-person-check me-1"></i>Зарегистрироваться
                    </button>
                </form>
            </div>

            <?php endif; ?>

            <p class="text-center text-muted small mt-3">
                Уже есть аккаунт? <a href="/ggu_training/login.php">Войти</a>
            </p>
            <p class="text-center text-muted small">&copy; <?= date('Y') ?> ГАОУ ВО ЛО «ГГУ»</p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Показать/скрыть пароль
document.getElementById('togglePass').addEventListener('click', function() {
    const p = document.getElementById('password');
    const icon = document.getElementById('eyeIcon');
    if (p.type === 'password') {
        p.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        p.type = 'password';
        icon.className = 'bi bi-eye';
    }
});

// Индикатор надёжности пароля
document.getElementById('password').addEventListener('input', function() {
    const val = this.value;
    const el  = document.getElementById('passStrength');
    if (!val) { el.innerHTML = ''; return; }
    let strength = 0;
    if (val.length >= 6)  strength++;
    if (val.length >= 10) strength++;
    if (/[A-Z]/.test(val)) strength++;
    if (/[0-9]/.test(val)) strength++;
    if (/[^A-Za-z0-9]/.test(val)) strength++;
    const labels = ['', 'Очень слабый', 'Слабый', 'Средний', 'Хороший', 'Отличный'];
    const colors = ['', 'danger', 'danger', 'warning', 'info', 'success'];
    el.innerHTML = `<div class="progress" style="height:4px;">
        <div class="progress-bar bg-${colors[strength]}" style="width:${strength*20}%"></div>
    </div>
    <small class="text-${colors[strength]}">${labels[strength]}</small>`;
});

// Проверка совпадения паролей
document.getElementById('password2').addEventListener('input', function() {
    const p1  = document.getElementById('password').value;
    const el  = document.getElementById('passMatch');
    if (!this.value) { el.innerHTML = ''; return; }
    if (this.value === p1) {
        el.innerHTML = '<span class="text-success"><i class="bi bi-check-circle me-1"></i>Пароли совпадают</span>';
    } else {
        el.innerHTML = '<span class="text-danger"><i class="bi bi-x-circle me-1"></i>Пароли не совпадают</span>';
    }
});

// Валидация перед отправкой
document.getElementById('regForm').addEventListener('submit', function(e) {
    const p1 = document.getElementById('password').value;
    const p2 = document.getElementById('password2').value;
    if (p1 !== p2) {
        e.preventDefault();
        document.getElementById('passMatch').innerHTML =
            '<span class="text-danger"><i class="bi bi-x-circle me-1"></i>Пароли не совпадают</span>';
    }
    if (p1.length < 6) {
        e.preventDefault();
        document.getElementById('passStrength').innerHTML =
            '<small class="text-danger">Пароль слишком короткий (минимум 6 символов)</small>';
    }
});
</script>
</body>
</html>
