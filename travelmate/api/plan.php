<?php
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/planner.php'; api_post(); $in = body(); $a = $in['action'] ?? '';
$plan = $in['plan'] ?? null;
if ($a === 'generate') {
    $pr = is_array($in['params'] ?? null) ? $in['params'] : [];
    if (!empty($pr['start_date']) && !empty($pr['end_date']) && (!valid_date($pr['start_date']) || !valid_date($pr['end_date']) || $pr['end_date'] < $pr['start_date'])) json_out(['error' => 'Return date must be on or after the departure date.'], 422);
    if (!empty($pr['start_date']) && $pr['start_date'] < date('Y-m-d')) json_out(['error' => 'Departure date cannot be in the past.'], 422);
    if ((int)($pr['travelers'] ?? 0) < 1) json_out(['error' => 'Enter the number of travelers.'], 422);
    $r = plan_trip($pr); json_out($r, isset($r['error']) ? 422 : 200);
}
if (!is_array($plan) || !isset($plan['params'], $plan['days'], $plan['transport'])) json_out(['error' => 'No plan to edit.'], 422);
if ($a === 'regen_day') json_out(plan_regen_day($plan, (int)($in['day'] ?? 0), (int)($in['seed'] ?? 1)));
if ($a === 'remove_item') json_out(plan_remove_item($plan, (int)($in['day'] ?? 0), (int)($in['i'] ?? 0)));
json_out(['error' => 'Unknown action.'], 422);
