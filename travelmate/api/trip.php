<?php
/** Save a generated plan to the user's account, or convert it into PENDING bookings (re-priced from the database). */
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/booking.php'; api_post(); $u = api_user(); $in = body();
$plan = $in['plan'] ?? null; $a = $in['action'] ?? '';
if (!is_array($plan) || !isset($plan['params'], $plan['days']) || strlen(json_encode($plan)) > 300000) json_out(['error' => 'Invalid plan.'], 422);
$p = $plan['params']; $title = mb_substr(trim((string)($in['title'] ?? '')) ?: 'My trip', 0, 150);
$start = valid_date($in['start_date'] ?? '') ? $in['start_date'] : null; $src = ($in['source'] ?? '') === 'ai' ? 'ai' : 'planner';
if ($start) $plan['params']['start_date'] = $start;
$id = (int)($in['id'] ?? 0);
if ($id && !q('SELECT 1 FROM trips WHERE id=? AND user_id=?', [$id, $u['id']])->fetch()) $id = 0;
$json = json_encode($plan, JSON_UNESCAPED_UNICODE);
if ($id) q('UPDATE trips SET title=?,destination_id=?,start_date=?,travelers=?,budget=?,plan_json=? WHERE id=?', [$title, (int)$p['destination_id'], $start, (int)$p['travelers'], (float)$p['budget'], $json, $id]);
else { q('INSERT INTO trips(user_id,title,destination_id,start_date,travelers,budget,plan_json,source) VALUES(?,?,?,?,?,?,?,?)', [$u['id'], $title, (int)$p['destination_id'], $start, (int)$p['travelers'], (float)$p['budget'], $json, $src]); $id = (int)db()->lastInsertId(); }
if ($a === 'save') json_out(['id' => $id, 'message' => 'Trip saved.']);
if ($a !== 'convert') json_out(['error' => 'Unknown action.'], 422);
if (!$start || $start < date('Y-m-d')) json_out(['error' => 'Pick a start date (today or later) before converting the plan into bookings.', 'id' => $id], 422);
$n = (int)$p['travelers']; $days = (int)$p['days']; $res = [];
$end = date('Y-m-d', strtotime("$start +" . ($days - 1) . ' days'));
$try = function (string $label, string $type, int $sid, array $d) use ($u, &$res) { [$ok, $m] = create_booking((int)$u['id'], $type, $sid, $d); $res[] = ['service' => $label, 'ok' => $ok, 'msg' => $ok ? 'Pending booking created (awaiting confirmation).' : $m]; return $ok; };
$okAny = false;
if (!empty($plan['hotel'])) $okAny |= $try('Hotel: ' . $plan['hotel']['name'], 'hotel', (int)$plan['hotel']['hotel_id'], ['room_id' => (int)$plan['hotel']['room_id'], 'travel_date' => $start, 'end_date' => $end, 'travelers' => $n]);
foreach ($plan['transport']['legs'] ?? [] as $l) $okAny |= $try('Transport: ' . $l['provider'], 'transport', (int)$l['id'], ['travel_date' => $start, 'travelers' => $n]);
if (!empty($plan['guide'])) $okAny |= $try('Guide: ' . $plan['guide']['name'], 'guide', (int)$plan['guide']['id'], ['travel_date' => $start, 'end_date' => $end, 'travelers' => $n]);
if ($okAny) q('UPDATE trips SET status="booked" WHERE id=?', [$id]);
$res[] = ['service' => 'Return journey', 'ok' => true, 'msg' => 'Book the return ticket separately from the Transportation page (dates not fixed in the plan).'];
json_out(['id' => $id, 'results' => $res]);
