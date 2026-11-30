<?php
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_staff();

$from = get('from'); $to = get('to');
if (!valid_date($from) || !valid_date($to)) { redirect('admin/reports/index.php'); }

$st = db()->prepare('SELECT b.booking_id, u.name, u.nationality, b.phone, b.booking_type, b.trip_type, b.num_people, b.start_date, b.end_date, b.status, b.room_type, b.transport_type, b.campaign_code
    FROM bookings b JOIN users u ON u.user_id = b.user_id WHERE b.start_date BETWEEN ? AND ? ORDER BY b.start_date');
$st->execute([$from, $to]);

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="sifarti_bookings_' . $from . '_' . $to . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");                                   // BOM so Excel reads Arabic correctly
fputcsv($out, ['رقم الحجز', 'الزائر', 'الجنسية', 'الجوال', 'النوع', 'الرحلة', 'الأشخاص', 'من', 'إلى', 'الحالة', 'الغرفة', 'النقل', 'الحملة'], ',', '"', '\\');
$safe = static fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v;   // CSV formula-injection guard
foreach ($st as $r) {
    fputcsv($out, [$r['booking_id'], $safe($r['name']), $safe($r['nationality']), "\t" . $r['phone'], lbl('booking_type', $r['booking_type']), lbl('trip_type', $r['trip_type']),
        $r['num_people'], $r['start_date'], $r['end_date'], lbl('booking_status', $r['status']), lbl('room_type', $r['room_type']), lbl('transport_type', $r['transport_type']), $r['campaign_code']], ',', '"', '\\');
}
fclose($out);
