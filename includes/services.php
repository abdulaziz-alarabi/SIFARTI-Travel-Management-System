<?php
/**
 * Shared business logic: booking validation, room availability, transport assignment.
 */

/** Validate and normalise booking input (shared by visitor and staff forms). */
function booking_input(array $src, array &$errors): array
{
    $g = static fn(string $k): string => isset($src[$k]) && is_string($src[$k]) ? trim($src[$k]) : '';

    $d = [
        'booking_type'   => $g('booking_type'),
        'trip_type'      => $g('trip_type'),
        'campaign_code'  => $g('campaign_code') !== '' ? $g('campaign_code') : null,
        'hotel_id'       => (int) $g('hotel_id') > 0 ? (int) $g('hotel_id') : null,
        'num_people'     => (int) $g('num_people'),
        'start_date'     => $g('start_date'),
        'end_date'       => $g('end_date'),
        'room_type'      => $g('room_type'),
        'transport_type' => $g('transport_type'),
        'phone'          => $g('phone'),
        'extra_services' => $g('extra_services'),
    ];

    if (!isset(labels('booking_type')[$d['booking_type']])) $errors['booking_type'] = 'اختر نوع الحجز.';
    if (!isset(labels('trip_type')[$d['trip_type']])) $errors['trip_type'] = 'اختر نوع الرحلة.';
    if ($d['num_people'] < 1 || $d['num_people'] > 500) $errors['num_people'] = 'عدد الأشخاص بين 1 و 500.';
    if (!valid_date($d['start_date'])) $errors['start_date'] = 'تاريخ البداية غير صالح.';
    if (!valid_date($d['end_date'])) $errors['end_date'] = 'تاريخ النهاية غير صالح.';
    if (!isset($errors['start_date']) && !isset($errors['end_date']) && $d['end_date'] < $d['start_date']) {
        $errors['end_date'] = 'يجب أن يكون تاريخ النهاية بعد تاريخ البداية.';
    }
    if (!isset(labels('room_type')[$d['room_type']])) $errors['room_type'] = 'اختر نوع الغرفة.';
    if (!isset(labels('transport_type')[$d['transport_type']])) $errors['transport_type'] = 'اختر نوع النقل.';
    if (!valid_phone($d['phone'])) $errors['phone'] = 'رقم الجوال غير صالح (9–15 رقماً).';
    if (strlen_u($d['extra_services']) > 1000) $errors['extra_services'] = 'الخدمات الإضافية طويلة جداً.';

    if ($d['campaign_code'] !== null) {
        $st = db()->prepare('SELECT 1 FROM campaigns WHERE campaign_code = ?');
        $st->execute([$d['campaign_code']]);
        if (!$st->fetchColumn()) $errors['campaign_code'] = 'الحملة غير موجودة.';
    }
    if ($d['hotel_id'] !== null) {
        $st = db()->prepare('SELECT 1 FROM hotels WHERE hotel_id = ?');
        $st->execute([$d['hotel_id']]);
        if (!$st->fetchColumn()) $errors['hotel_id'] = 'الفندق غير موجود.';
    }
    return $d;
}

/** Rooms of a given type still free for a date range (conservative overlap sum). */
function room_free(int $roomId, string $start, string $end, int $excludeAlloc = 0): int
{
    $st = db()->prepare(
        'SELECT r.total_rooms - COALESCE((
            SELECT SUM(rb.rooms_count) FROM rooms_booking rb
            JOIN bookings b ON b.booking_id = rb.booking_id
            WHERE rb.room_id = r.room_id AND b.status <> \'cancelled\'
              AND rb.start_date <= :e AND rb.end_date >= :s AND rb.room_booking_id <> :x
         ), 0) AS free_rooms
         FROM rooms r WHERE r.room_id = :id'
    );
    $st->execute([':e' => $end, ':s' => $start, ':x' => $excludeAlloc, ':id' => $roomId]);
    $v = $st->fetchColumn();
    return $v === false ? 0 : (int) $v;
}

/** Assign vehicles to a booking. Returns error message or null on success. */
function transport_assign(int $bookingId, int $transportId, int $count, ?int $employeeId, string $notes = ''): ?string
{
    if ($count < 1) return 'عدد المركبات يجب أن يكون 1 على الأقل.';
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $b = $pdo->prepare('SELECT status FROM bookings WHERE booking_id = ?');
        $b->execute([$bookingId]);
        $status = $b->fetchColumn();
        if ($status === false) { $pdo->rollBack(); return 'الحجز غير موجود.'; }
        if (in_array($status, ['cancelled', 'completed'], true)) { $pdo->rollBack(); return 'لا يمكن تعيين نقل لحجز ملغي أو مكتمل.'; }

        $t = $pdo->prepare('SELECT available_count FROM transport WHERE transport_id = ? FOR UPDATE');
        $t->execute([$transportId]);
        $avail = $t->fetchColumn();
        if ($avail === false) { $pdo->rollBack(); return 'المركبة غير موجودة.'; }
        if ((int) $avail < $count) { $pdo->rollBack(); return 'العدد المتاح (' . (int) $avail . ') أقل من المطلوب.'; }

        $pdo->prepare('INSERT INTO transport_assignments (booking_id, transport_id, vehicles_count, assigned_by, notes) VALUES (?,?,?,?,?)')
            ->execute([$bookingId, $transportId, $count, $employeeId, $notes !== '' ? $notes : null]);
        $pdo->prepare('UPDATE transport SET available_count = available_count - ? WHERE transport_id = ?')
            ->execute([$count, $transportId]);
        $pdo->commit();
        return null;
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return 'تعذّر تنفيذ التعيين.';
    }
}

/** Remove one assignment and give the vehicles back to availability. */
function transport_unassign(int $assignmentId): bool
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $s = $pdo->prepare('SELECT transport_id, vehicles_count FROM transport_assignments WHERE assignment_id = ? FOR UPDATE');
        $s->execute([$assignmentId]);
        $row = $s->fetch();
        if (!$row) { $pdo->rollBack(); return false; }
        $pdo->prepare('DELETE FROM transport_assignments WHERE assignment_id = ?')->execute([$assignmentId]);
        $pdo->prepare('UPDATE transport SET available_count = LEAST(total_count, available_count + ?) WHERE transport_id = ?')
            ->execute([(int) $row['vehicles_count'], (int) $row['transport_id']]);
        $pdo->commit();
        return true;
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return false;
    }
}

/** Release every vehicle held by a booking (used on cancel / complete / delete). */
function transport_release_booking(int $bookingId): void
{
    $s = db()->prepare('SELECT assignment_id FROM transport_assignments WHERE booking_id = ?');
    $s->execute([$bookingId]);
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $aid) {
        transport_unassign((int) $aid);
    }
}

/** id => "name" maps for <select> lists. */
function lookup_hotels(): array
{
    return db()->query('SELECT hotel_id, CONCAT(name, " — ", location) AS t FROM hotels ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
}

function lookup_campaigns(): array
{
    return db()->query('SELECT campaign_code, CONCAT(campaign_code, " — ", campaign_name) AS t FROM campaigns ORDER BY start_date DESC')->fetchAll(PDO::FETCH_KEY_PAIR);
}
