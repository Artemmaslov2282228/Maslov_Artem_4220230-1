<?php
session_start();
if (!empty($_SESSION['user_id'])) {
    $redirects = ['admin' => 'admin/index.php', 'curator' => 'curator/index.php', 'employee' => 'employee/index.php'];
    header('Location: /ggu_training/' . ($redirects[$_SESSION['role']] ?? ''));
    exit;
}

require_once __DIR__ . '/config/db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['last_name'] . ' ' . $user['first_name'];
            $_SESSION['role']      = $user['role'];
            $_SESSION['email']     = $user['email'];

            $redirects = ['admin' => 'admin/index.php', 'curator' => 'curator/index.php', 'employee' => 'employee/index.php'];
            header('Location: /ggu_training/' . $redirects[$user['role']]);
            exit;
        } else {
            $error = 'Неверный email или пароль.';
        }
    } else {
        $error = 'Заполните все поля.';
    }
}
$pageTitle = 'Вход в систему — ГГУ';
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
<body class="bg-light d-flex align-items-center" style="min-height:100vh;">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="text-center mb-4">
                <div class="mb-3">
                    <i class="bi bi-shield-check text-primary" style="font-size:3rem;"></i>
                </div>
                <h4 class="fw-bold">ГГУ — Охрана труда</h4>
                <p class="text-muted small">Система обучения сотрудников</p>
            </div>

            <div class="card p-4">
                <h5 class="mb-3">Вход в систему</h5>

                <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 py-2">
                    <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>

                <form method="post" novalidate>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" name="email" class="form-control"
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                   placeholder="example@ggu.ru" required autofocus>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Пароль</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" name="password" class="form-control"
                                   placeholder="••••••••" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Войти
                    </button>
                </form>

                <div class="text-center mt-3"><a href="/ggu_training/register.php" class="btn btn-outline-secondary w-100"><i class="bi bi-person-plus me-1"></i>Зарегистрироваться</a></div><hr class="my-3">
                <div class="text-muted small">
                    <p class="mb-1"><strong>Тестовые аккаунты</strong> (пароль: <code>password</code>)</p>
                    <p class="mb-1"><i class="bi bi-person-gear text-danger"></i> admin@ggu.ru — Администратор</p>
                    <p class="mb-1"><i class="bi bi-person-badge text-warning"></i> curator@ggu.ru — Куратор</p>
                    <p class="mb-0"><i class="bi bi-person text-success"></i> petrov@ggu.ru — Сотрудник</p>
                </div>
            </div>
            <p class="text-center text-muted small mt-3">
                &copy; <?= date('Y') ?> ГАОУ ВО ЛО «ГГУ»
            </p>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
