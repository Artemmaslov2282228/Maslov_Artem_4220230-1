<?php
function requireLogin() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user_id'])) {
        header('Location: /ggu_training/login.php');
        exit;
    }
}

function requireRole(string $role) {
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        $redirects = [
            'admin'    => '/ggu_training/admin/index.php',
            'curator'  => '/ggu_training/curator/index.php',
            'employee' => '/ggu_training/employee/index.php',
        ];
        header('Location: ' . ($redirects[$_SESSION['role']] ?? '/ggu_training/login.php'));
        exit;
    }
}

function currentUser(): array {
    return [
        'id'         => $_SESSION['user_id']   ?? 0,
        'name'       => $_SESSION['user_name'] ?? '',
        'role'       => $_SESSION['role']       ?? '',
        'email'      => $_SESSION['email']      ?? '',
    ];
}

function statusLabel(string $status): string {
    return match($status) {
        'not_started' => '<span class="badge bg-secondary">Не начат</span>',
        'in_progress' => '<span class="badge bg-warning text-dark">В процессе</span>',
        'passed'      => '<span class="badge bg-success">Пройден</span>',
        'failed'      => '<span class="badge bg-danger">Не пройден</span>',
        default       => '<span class="badge bg-light text-dark">—</span>',
    };
}

function deadlineClass(?string $date): string {
    if (!$date) return '';
    $diff = (new DateTime($date))->diff(new DateTime())->days;
    $past = (new DateTime($date)) < new DateTime();
    if ($past) return 'table-danger';
    if ($diff <= 30) return 'table-warning';
    return '';
}
