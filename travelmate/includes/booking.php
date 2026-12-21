<?php
/** Booking engine: price calculation, availability, status transitions (transactional), cancellation/refund rules. */
function refund_pct(string $travel): int { $d = days_between(date('Y-m-d'), $travel); return $d >= 7 ? 100 : ($d >= 3 ? 50 : 0); }

/** Returns an error string if the service is not available, else null. $lock=true uses SELECT ... FOR UPDATE (inside a transaction). */
function booking_availability(string $type, int $sid, ?int $room, string $from, string $to, int $n, bool $lock = false): ?string {
    $L = $lock ? ' FOR UPDATE' : '';
    switch ($type) {
        case 'hotel':
            $r = q('SELECT * FROM hotel_rooms WHERE id=?' . $L, [$room])->fetch();
            if (!$r) return 'Room type not found.';
            $need = (int)ceil($n / $r['capacity']);
            $used = (int)q('SELECT COALESCE(SUM(CEIL(b.travelers/r.capacity)),0) FROM bookings b JOIN hotel_rooms r ON r.id=b.room_id WHERE b.room_id=? AND b.status="confirmed" AND b.travel_date<? AND b.end_date>?', [$room, $to, $from])->fetchColumn();
            return $used + $need > (int)$r['total_rooms'] ? 'No rooms of this type are free for those dates.' : null;
        case 'transport':
            $t = q('SELECT seats_available FROM transportation WHERE id=?' . $L, [$sid])->fetch();
            if (!$t) return 'Service not found.';
            return ($t['seats_available'] !== null && (int)$t['seats_available'] < $n) ? 'Only ' . (int)$t['seats_available'] . ' seat(s) left.' : null;
        case 'guide':
            $g = q('SELECT available FROM tour_guides WHERE id=?' . $L, [$sid])->fetch();
            if (!$g || !$g['available']) return 'This guide is not accepting requests right now.';
            $busy = q('SELECT COUNT(*) FROM bookings WHERE service_type="guide" AND service_id=? AND status="confirmed" AND travel_date<=? AND end_date>=?', [$sid, $to, $from])->fetchColumn();
            $off = q('SELECT COUNT(*) FROM guide_availability WHERE guide_id=? AND status="unavailable" AND date_from<=? AND date_to>=?', [$sid, $to, $from])->fetchColumn();
            return ($busy || $off) ? 'The guide is not available on those dates.' : null;
        case 'package':
            return q('SELECT id FROM packages WHERE id=?', [$sid])->fetch() ? null : 'Package not found.';
    }
    return 'Unsupported service.';
}

/** Creates a PENDING booking. Total is always computed on the server from database prices. Returns [ok, bookingId|message]. */
function create_booking(int $uid, string $type, int $sid, array $d): array {
    if (!in_array($type, ['hotel', 'transport', 'guide', 'package'], true)) return [false, 'Unsupported service.'];
    $n = max(1, (int)($d['travelers'] ?? 1)); $from = (string)($d['travel_date'] ?? ''); $to = (string)($d['end_date'] ?? ''); $room = null;
    if ($n > 50) return [false, 'Maximum 50 travelers per booking.'];
    if (!valid_date($from) || $from < date('Y-m-d')) return [false, 'Choose a valid travel date (today or later).'];
    if ($type === 'hotel') {
        $room = q('SELECT * FROM hotel_rooms WHERE id=? AND hotel_id=?', [(int)($d['room_id'] ?? 0), $sid])->fetch();
        if (!$room) return [false, 'Please select a room type.'];
        if (!valid_date($to) || $to <= $from) return [false, 'Check-out must be after check-in.'];
        $total = $room['price'] * days_between($from, $to) * (int)ceil($n / $room['capacity']); $end = $to; $room = (int)$room['id'];
    } elseif ($type === 'transport') {
        $t = q('SELECT price FROM transportation WHERE id=?', [$sid])->fetch(); if (!$t) return [false, 'Service not found.'];
        $total = $t['price'] * $n; $end = $from;
    } elseif ($type === 'guide') {
        $g = q('SELECT daily_charge FROM tour_guides WHERE id=?', [$sid])->fetch(); if (!$g) return [false, 'Guide not found.'];
        if (!valid_date($to) || $to < $from) return [false, 'Choose a valid end date.'];
        $total = $g['daily_charge'] * (days_between($from, $to) + 1); $end = $to;
    } elseif ($type === 'package') {
        $p = q('SELECT price_per_person,days FROM packages WHERE id=?', [$sid])->fetch(); if (!$p) return [false, 'Package not found.'];
        $total = $p['price_per_person'] * $n; $end = date('Y-m-d', strtotime("$from +" . ((int)$p['days'] - 1) . ' days'));
    } else return [false, 'Unsupported service.'];
    if ($err = booking_availability($type, $sid, $room, $from, $end, $n)) return [false, $err];
    $ref = 'TM' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
    q('INSERT INTO bookings(booking_ref,user_id,service_type,service_id,room_id,travel_date,end_date,travelers,total_amount) VALUES(?,?,?,?,?,?,?,?,?)', [$ref, $uid, $type, $sid, $room, $from, $end, $n, $total]);
    $id = (int)db()->lastInsertId();
    notify($uid, "Booking $ref received and is pending confirmation.");
    if ($type === 'guide' && ($gu = q('SELECT user_id FROM tour_guides WHERE id=?', [$sid])->fetchColumn())) notify((int)$gu, "New guide request $ref for $from.");
    return [true, $id];
}

/** Changes a booking status inside a DB transaction (seat/room re-check, refund handling). */
function set_status(int $id, string $new): array {
    $pdo = db(); $pdo->beginTransaction();
    try {
        $b = q('SELECT * FROM bookings WHERE id=? FOR UPDATE', [$id])->fetch();
        if (!$b) throw new Exception('Booking not found.');
        $ok = ['pending' => ['confirmed', 'cancelled'], 'confirmed' => ['completed', 'cancelled']];
        if (!in_array($new, $ok[$b['status']] ?? [], true)) throw new Exception("A {$b['status']} booking cannot become $new.");
        if ($new === 'confirmed') {
            if ($err = booking_availability($b['service_type'], (int)$b['service_id'], $b['room_id'] ? (int)$b['room_id'] : null, $b['travel_date'], $b['end_date'], (int)$b['travelers'], true)) throw new Exception($err);
            if ($b['service_type'] === 'transport') q('UPDATE transportation SET seats_available=seats_available-? WHERE id=? AND seats_available IS NOT NULL', [$b['travelers'], $b['service_id']]);
        }
        if ($new === 'completed' && $b['end_date'] > date('Y-m-d')) throw new Exception('A booking can be completed only after its travel end date.');
        if ($new === 'cancelled') {
            if ($b['status'] === 'confirmed' && $b['service_type'] === 'transport') q('UPDATE transportation SET seats_available=seats_available+? WHERE id=? AND seats_available IS NOT NULL', [$b['travelers'], $b['service_id']]);
            $pct = refund_pct($b['travel_date']);
            $paid = q('SELECT * FROM payments WHERE booking_id=? AND status="verified"', [$id])->fetchAll();
            foreach ($paid as $p) q('UPDATE payments SET refund_status=?,refund_amount=? WHERE id=?', [$pct > 0 ? 'requested' : 'not_eligible', round($p['amount'] * $pct / 100, 2), $p['id']]);
            q('UPDATE payments SET status="cancelled" WHERE booking_id=? AND status="pending"', [$id]);
            q('UPDATE bookings SET payment_status=? WHERE id=?', [$paid ? ($pct > 0 ? 'refund_requested' : 'paid') : 'unpaid', $id]);
        }
        q('UPDATE bookings SET status=? WHERE id=?', [$new, $id]);
        notify((int)$b['user_id'], "Booking {$b['booking_ref']} is now $new.");
        $pdo->commit();
        return [true, "Booking {$b['booking_ref']} marked $new."];
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); return [false, $e->getMessage()]; }
}

function cancel_booking(int $id, int $uid): array {
    $b = q('SELECT * FROM bookings WHERE id=? AND user_id=?', [$id, $uid])->fetch();
    if (!$b) return [false, 'Booking not found.'];
    return set_status($id, 'cancelled');
}
