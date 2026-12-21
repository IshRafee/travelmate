<?php
require __DIR__ . '/../includes/bootstrap.php'; api_post(); $u = api_user(); $in = body();
$type = (string)($in['type'] ?? ''); $id = (int)($in['id'] ?? 0);
if (!in_array($type, ['destination', 'hotel', 'restaurant', 'attraction', 'guide', 'package'], true) || $id < 1) json_out(['error' => 'Invalid item.'], 422);
if (q('SELECT 1 FROM wishlists WHERE user_id=? AND target_type=? AND target_id=?', [$u['id'], $type, $id])->fetch()) { q('DELETE FROM wishlists WHERE user_id=? AND target_type=? AND target_id=?', [$u['id'], $type, $id]); json_out(['saved' => false]); }
q('INSERT INTO wishlists(user_id,target_type,target_id) VALUES(?,?,?)', [$u['id'], $type, $id]); json_out(['saved' => true]);
