<?php
/* ---------- Output / routing ---------- */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return rtrim((string) cfg('base_url'), '/') . '/' . ltrim($path, '/');
}

function redirect(string $path)
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/* ---------- Input ---------- */
function post(string $key, string $default = ''): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : $default;
}

function get(string $key, string $default = ''): string
{
    return isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : $default;
}

function valid_date(string $d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

function valid_phone(string $p): bool
{
    return (bool) preg_match('/^\+?[0-9]{9,15}$/', $p);
}

function strlen_u(string $s): int
{
    return mb_strlen($s, 'UTF-8');
}

/* ---------- Flash messages ---------- */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(419);
        exit('انتهت صلاحية الجلسة أو الطلب غير صالح. يرجى العودة وإعادة المحاولة.');
    }
}

/* ---------- Labels (Arabic UI) ---------- */
function labels(string $group): array
{
    static $L = [
        'booking_status' => ['pending' => 'قيد المراجعة', 'confirmed' => 'مؤكد', 'in_progress' => 'قيد التنفيذ', 'completed' => 'مكتمل', 'cancelled' => 'ملغي'],
        'booking_type'   => ['umrah' => 'عمرة', 'hajj' => 'حج', 'visit' => 'زيارة المدينة'],
        'trip_type'      => ['individual' => 'فردي', 'group' => 'مجموعة'],
        'transport_type' => ['none' => 'بدون نقل', 'bus' => 'حافلة', 'car' => 'سيارة', 'van' => 'فان'],
        'vehicle_type'   => ['bus' => 'حافلة', 'car' => 'سيارة', 'van' => 'فان'],
        'room_type'      => ['single' => 'فردية', 'double' => 'ثنائية', 'triple' => 'ثلاثية', 'quad' => 'رباعية', 'suite' => 'جناح'],
        'complaint_type' => ['accommodation' => 'السكن', 'transport' => 'النقل', 'service' => 'الخدمة', 'staff' => 'الموظفون', 'other' => 'أخرى'],
        'complaint_status' => ['new' => 'جديدة', 'in_review' => 'قيد المراجعة', 'resolved' => 'تم الحل', 'rejected' => 'مرفوضة'],
        'campaign_status' => ['planned' => 'مخططة', 'active' => 'جارية', 'closed' => 'منتهية'],
        'city'           => ['madinah' => 'المدينة المنورة', 'makkah' => 'مكة المكرمة'],
        'role'           => ['admin' => 'مدير النظام', 'employee' => 'موظف'],
    ];
    return $L[$group] ?? [];
}

function lbl(string $group, ?string $value): string
{
    return labels($group)[$value] ?? (string) $value;
}

function badge(string $group, ?string $value): string
{
    $map = [
        'pending' => 'warning', 'confirmed' => 'primary', 'in_progress' => 'info', 'completed' => 'success', 'cancelled' => 'secondary',
        'new' => 'danger', 'in_review' => 'warning', 'resolved' => 'success', 'rejected' => 'secondary',
        'planned' => 'info', 'active' => 'success', 'closed' => 'secondary',
    ];
    $cls = $map[$value] ?? 'light';
    return '<span class="badge badge-soft bg-' . $cls . '-subtle text-' . $cls . '-emphasis">' . e(lbl($group, $value)) . '</span>';
}

function options(string $group, ?string $selected = null, bool $blank = false, string $blankText = '— اختر —'): string
{
    $h = $blank ? '<option value="">' . e($blankText) . '</option>' : '';
    foreach (labels($group) as $k => $v) {
        $h .= '<option value="' . e($k) . '"' . ((string) $selected === (string) $k ? ' selected' : '') . '>' . e($v) . '</option>';
    }
    return $h;
}

/** Build <option> list from DB rows [id => text]. */
function options_from(array $rows, $selected = null, bool $blank = true, string $blankText = '— اختر —'): string
{
    $h = $blank ? '<option value="">' . e($blankText) . '</option>' : '';
    foreach ($rows as $id => $text) {
        $h .= '<option value="' . e($id) . '"' . ((string) $selected === (string) $id ? ' selected' : '') . '>' . e($text) . '</option>';
    }
    return $h;
}

function fmt_date(?string $d): string
{
    return $d ? date('Y/m/d', strtotime($d)) : '—';
}

function err(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<div class="invalid-feedback d-block">' . e($errors[$field]) . '</div>' : '';
}

function nationalities(): array
{
    return ['السعودية', 'مصر', 'باكستان', 'إندونيسيا', 'الهند', 'بنغلاديش', 'ماليزيا', 'تركيا', 'السودان', 'المغرب', 'اليمن', 'الأردن', 'نيجيريا', 'أخرى'];
}
