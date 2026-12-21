<?php
/** Review rules: 1-5 rating, one review per user per item, booking-based services need a COMPLETED booking. */
require __DIR__ . '/../includes/bootstrap.php'; api_post(); $u = api_user(); $in = body();
$type = (string)($in['type'] ?? ''); $id = (int)($in['id'] ?? 0); $rating = (int)($in['rating'] ?? 0); $comment = trim((string)($in['comment'] ?? ''));
$tables = ['destination' => 'destinations', 'hotel' => 'hotels', 'restaurant' => 'restaurants', 'attraction' => 'attractions', 'guide' => 'tour_guides', 'package' => 'packages'];
if (!isset($tables[$type])) json_out(['error' => 'This item cannot be reviewed.'], 422);
if (!q("SELECT id FROM {$tables[$type]} WHERE id=?", [$id])->fetch()) json_out(['error' => 'Item not found.'], 404);
if ($rating < 1 || $rating > 5) json_out(['error' => 'Choose a rating from 1 to 5.'], 422);
if (mb_strlen($comment) < 5 || mb_strlen($comment) > 1000) json_out(['error' => 'Write between 5 and 1000 characters.'], 422);
if (in_array($type, ['hotel', 'guide', 'package'], true) && !q('SELECT 1 FROM bookings WHERE user_id=? AND service_type=? AND service_id=? AND status="completed" LIMIT 1', [$u['id'], $type, $id])->fetch())
    json_out(['error' => 'Only guests with a completed booking can review this service.'], 403);
if (q('SELECT 1 FROM reviews WHERE user_id=? AND target_type=? AND target_id=?', [$u['id'], $type, $id])->fetch()) json_out(['error' => 'You have already reviewed this item.'], 409);
q('INSERT INTO reviews(user_id,target_type,target_id,rating,comment) VALUES(?,?,?,?,?)', [$u['id'], $type, $id, $rating, $comment]);
json_out(['message' => 'Thanks! Your review is published.']);
