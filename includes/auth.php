<?php
/* ---------- Session ---------- */
function sifarti_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('SIFARTI_SESS');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();

    // Idle timeout: 2 hours.
    if (!empty($_SESSION['last_active']) && time() - $_SESSION['last_active'] > 7200) {
        session_unset();
        session_destroy();
        session_start();
    }
    $_SESSION['last_active'] = time();
}

/* ---------- Current user ---------- */
function current_user(): ?array
{
    return $_SESSION['auth'] ?? null;
}

function is_staff(): bool
{
    $u = current_user();
    return $u && in_array($u['role'], ['admin', 'employee'], true);
}

function is_admin(): bool
{
    $u = current_user();
    return $u && $u['role'] === 'admin';
}

function login_session(string $role, int $id, string $name): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf'], $_SESSION['login_fail'], $_SESSION['login_lock']);
    $_SESSION['auth'] = ['role' => $role, 'id' => $id, 'name' => $name];
}

function logout_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function home_for(string $role): string
{
    return $role === 'visitor' ? 'visitor/dashboard.php' : 'admin/dashboard.php';
}

/**
 * Role-based access control. Roles: admin, employee, visitor.
 */
function require_role(array $roles): void
{
    $u = current_user();
    if (!$u) {
        flash('warning', 'يرجى تسجيل الدخول للمتابعة.');
        redirect('auth/login.php');
    }
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        $pageTitle = 'غير مصرّح';
        $area = 'auth';
        require ROOT_PATH . '/includes/header.php';
        echo '<div class="card auth-card text-center p-4"><h4 class="mb-3">403 — غير مصرّح</h4>';
        echo '<p class="text-muted">ليست لديك صلاحية الوصول إلى هذه الصفحة.</p>';
        echo '<a class="btn btn-primary" href="' . e(url(home_for($u['role']))) . '">العودة إلى لوحتي</a></div>';
        require ROOT_PATH . '/includes/footer.php';
        exit;
    }
}

function require_staff(): void { require_role(['admin', 'employee']); }
function require_admin(): void { require_role(['admin']); }
function require_visitor(): void { require_role(['visitor']); }
