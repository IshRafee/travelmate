<?php
/**
 * Payment module (development mode): cash / manual verification only. No card data is ever stored.
 * To add a real gateway later, implement PaymentGateway and switch gateway() to return it.
 */
interface PaymentGateway {
    /** Create a payment attempt; returns the payment reference. */
    public function initiate(array $booking, float $amount, string $method, string $note): string;
    /** Confirm a payment by reference (a real gateway would call its API/webhook here). */
    public function verify(string $reference, int $adminId): bool;
}
class ManualGateway implements PaymentGateway {
    public function initiate(array $booking, float $amount, string $method, string $note): string {
        $ref = 'TXN' . date('ymd') . strtoupper(bin2hex(random_bytes(4)));
        q('INSERT INTO payments(booking_id,user_id,amount,method,reference,note) VALUES(?,?,?,?,?,?)', [$booking['id'], $booking['user_id'], $amount, $method, $ref, mb_substr($note, 0, 250)]);
        return $ref;
    }
    public function verify(string $reference, int $adminId): bool {
        return q('UPDATE payments SET status="verified",verified_by=?,verified_at=NOW() WHERE reference=? AND status="pending"', [$adminId, $reference])->rowCount() === 1;
    }
}
function gateway(): PaymentGateway { return new ManualGateway(); }

function outstanding(array $b): float {
    $s = (float)q('SELECT COALESCE(SUM(amount),0) FROM payments WHERE booking_id=? AND status IN ("pending","verified")', [$b['id']])->fetchColumn();
    return max(0, round($b['total_amount'] - $s, 2));
}
function recompute_payment_status(int $bid): void {
    $b = q('SELECT * FROM bookings WHERE id=?', [$bid])->fetch();
    if (!$b || $b['status'] === 'cancelled') return;
    $v = (float)q('SELECT COALESCE(SUM(amount),0) FROM payments WHERE booking_id=? AND status="verified"', [$bid])->fetchColumn();
    $p = (int)q('SELECT COUNT(*) FROM payments WHERE booking_id=? AND status="pending"', [$bid])->fetchColumn();
    $s = $v >= $b['total_amount'] ? 'paid' : ($v > 0 ? 'partial' : ($p ? 'pending' : 'unpaid'));
    q('UPDATE bookings SET payment_status=? WHERE id=?', [$s, $bid]);
}
function submit_payment(array $user, int $bid, string $method, float $amount, string $note): array {
    $b = q('SELECT * FROM bookings WHERE id=? AND user_id=?', [$bid, $user['id']])->fetch();
    if (!$b) return [false, 'Booking not found.'];
    if (in_array($b['status'], ['cancelled', 'completed'], true)) return [false, 'This booking can no longer receive payments.'];
    if (!in_array($method, ['cash', 'bank_transfer', 'mobile_banking'], true)) return [false, 'Choose a payment method.'];
    $due = outstanding($b);
    if ($amount <= 0 || $amount > $due) return [false, 'Enter an amount between 1 and ' . money($due) . '.'];
    $ref = gateway()->initiate($b, $amount, $method, $note);
    recompute_payment_status($bid);
    return [true, "Payment recorded (ref $ref). It will be confirmed after verification by our team."];
}
function review_payment(int $pid, bool $ok, int $admin): array {
    $pdo = db(); $pdo->beginTransaction();
    try {
        $p = q('SELECT * FROM payments WHERE id=? FOR UPDATE', [$pid])->fetch();
        if (!$p || $p['status'] !== 'pending') throw new Exception('Only pending payments can be reviewed.');
        if ($ok) gateway()->verify($p['reference'], $admin); else q('UPDATE payments SET status="rejected",verified_by=?,verified_at=NOW() WHERE id=?', [$admin, $pid]);
        recompute_payment_status((int)$p['booking_id']);
        notify((int)$p['user_id'], 'Payment ' . $p['reference'] . ($ok ? ' verified.' : ' was rejected.'));
        $pdo->commit(); return [true, 'Payment ' . ($ok ? 'verified' : 'rejected') . '.'];
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); return [false, $e->getMessage()]; }
}
function process_refund(int $pid): array {
    $p = q('SELECT * FROM payments WHERE id=?', [$pid])->fetch();
    if (!$p || $p['refund_status'] !== 'requested') return [false, 'No refund request on this payment.'];
    q('UPDATE payments SET refund_status="processed",status="refunded" WHERE id=?', [$pid]);
    q('UPDATE bookings SET payment_status="refunded" WHERE id=?', [$p['booking_id']]);
    notify((int)$p['user_id'], 'Refund of ' . money($p['refund_amount']) . ' for ' . $p['reference'] . ' has been processed (return the money manually).');
    return [true, 'Refund marked processed.'];
}
