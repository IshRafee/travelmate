<?php
/**
 * Marlin AI: a rule-based travel assistant that works fully offline. It understands plain-English requests
 * (destination, days, travelers, budget in tk/k/lakh, interests, hotel tier), then builds the plan from the database
 * using includes/planner.php. To use an LLM instead, replace parse_message() with an API call that returns the same
 * parameter array. Prices always come from the database, never from the model.
 */
require __DIR__ . '/../includes/bootstrap.php'; require __DIR__ . '/../includes/planner.php'; api_post();
$in = body(); $msg = trim((string)($in['message'] ?? ''));
$P = is_array($in['params'] ?? null) ? $in['params'] : []; $plan = is_array($in['plan'] ?? null) ? $in['plan'] : null;
if ($msg === '') json_out(['error' => 'Type a message first.'], 422);
$low = mb_strtolower(str_replace(["'", '’'], '', $msg)); $changed = []; $dests = q('SELECT id,name,city FROM destinations')->fetchAll();

function find_dest(array $dests, string $low, string $skip = ''): ?array {
    foreach ($dests as $d) {
        $n = mb_strtolower(str_replace("'", '', $d['name'])); $nd = [$n, mb_strtolower($d['city']), explode(' ', $n)[0]];
        if (str_contains($n, 'saint martin')) $nd[] = 'st martin'; if (str_contains($n, 'sundarban')) $nd[] = 'sundarban'; if ($n === 'srimangal') $nd[] = 'sreemangal';
        foreach ($nd as $x) if (strlen($x) >= 4 && $x !== $skip && preg_match('/\b' . preg_quote($x, '/') . '/u', $low)) return $d;
    }
    return null;
}
$skip = ''; if (preg_match('/\bfrom\s+([a-z]+)/', $low, $m)) { $skip = $m[1]; $P['origin'] = ucfirst($m[1]); $changed[] = 'origin'; }
if ($d = find_dest($dests, $low, $skip)) { if (($P['destination_id'] ?? 0) != $d['id']) { $P['destination_id'] = $d['id']; $changed[] = 'destination'; } }
if (preg_match('/(\d+)\s*[- ]?\s*nights?/', $low, $m)) { $P['days'] = (int)$m[1] + 1; $changed[] = 'days'; }
elseif (preg_match('/(\d+)\s*[- ]?\s*(?:days?|din)\b/', $low, $m)) { $P['days'] = (int)$m[1]; $changed[] = 'days'; }
elseif (str_contains($low, 'weekend')) { $P['days'] = 3; $changed[] = 'days'; } elseif (preg_match('/\bweek\b/', $low)) { $P['days'] = 7; $changed[] = 'days'; }
if (preg_match('/(\d+)\s*(?:people|persons?|travell?ers?|pax|adults?|friends|members|of us)/', $low, $m)) { $P['travelers'] = (int)$m[1]; $changed[] = 'travelers'; }
elseif (preg_match('/\b(solo|alone|myself)\b/', $low)) { $P['travelers'] = 1; $changed[] = 'travelers'; }
elseif (preg_match('/\b(couple|honeymoon|wife|husband)\b/', $low)) { $P['travelers'] = 2; $changed[] = 'travelers'; }
elseif (preg_match('/\bfamily\b/', $low) && empty($P['travelers'])) { $P['travelers'] = 4; $changed[] = 'travelers'; }
$mult = fn($u) => in_array($u, ['k', 'thousand'], true) ? 1000 : (in_array($u, ['lakh', 'lac'], true) ? 100000 : 1);
$bm = null;
if (preg_match('/([\d][\d,]*(?:\.\d+)?)\s*(k|thousand|lakh|lac)?\s*(?:tk|taka|bdt)\b/', $low, $m) || preg_match('/৳\s*([\d,]+)\s*(k|thousand|lakh|lac)?/u', $msg, $m)
  || preg_match('/(?:budget|spend|under|around|within|upto|up to|max)\D{0,12}?([\d][\d,]*(?:\.\d+)?)\s*(k|thousand|lakh|lac)?(?!\s*(?:days?|nights?|people|persons?|travell?ers?))/', $low, $m)) $bm = (float)str_replace(',', '', $m[1]) * $mult($m[2] ?? '');
if ($bm && $bm >= 500) { $P['budget'] = $bm; $changed[] = 'budget'; }
$map = ['adventure' => '/adventur|trek|hik|thrill|jeep/', 'nature' => '/nature|forest|wildlife|waterfall|hill|green|tea|lake|mangrove/', 'historical' => '/histor|heritage|mosque|fort|museum|ancient|archaeolog/', 'beach' => '/beach|sea\b|island|coast|sunset|coral/', 'cultural' => '/cultur|tribal|local life|festival|temple/'];
$ints = []; foreach ($map as $k => $re) if (preg_match($re, $low)) $ints[] = $k; if ($ints) { $P['interests'] = $ints; $changed[] = 'interests'; }
if (preg_match('/cheap|budget hotel|affordable|economy|low cost|save money|cheaper/', $low)) { $P['hotel_pref'] = 'budget'; $changed[] = 'hotel'; }
elseif (preg_match('/luxury|premium|5.?star|upgrade|best hotel|fancy/', $low)) { $P['hotel_pref'] = 'luxury'; $changed[] = 'hotel'; }
if (str_contains($low, 'guide')) { $P['guide'] = !preg_match('/no guide|without (a )?guide/', $low); $changed[] = 'guide'; }
if (preg_match('/(\d{4}-\d{2}-\d{2})/', $low, $m) && valid_date($m[1]) && $m[1] >= date('Y-m-d')) { $P['start_date'] = $m[1]; $changed[] = 'date'; }
if (in_array('days', $changed, true)) unset($P['end_date']);

function summary(array $pl): string {
    $p = $pl['params']; $t = "Here is a {$p['days']}-day plan for {$p['destination']} for {$p['travelers']} traveler(s).\n";
    $t .= '**Estimated total: ' . money($pl['total']) . ' (' . money($pl['per_person']) . ' per person).**';
    if ($pl['within_budget'] === true) $t .= ' That is within your ' . money($p['budget']) . ' budget, with ' . money($pl['remaining']) . ' left.';
    elseif ($pl['within_budget'] === false) $t .= ' That is ' . money(-$pl['remaining']) . ' over your ' . money($p['budget']) . ' budget. Say "make it cheaper" or "2 days" to bring it down, or compare the packages on the right.';
    else $t .= ' You have not set a budget yet; tell me one (for example "budget 25000 tk") and I will check the fit.';
    if ($pl['hotel']) $t .= "\nStay: {$pl['hotel']['name']} ({$pl['hotel']['room']}, " . money($pl['hotel']['price']) . '/night, from the hotel records).';
    if ($pl['transport']['legs']) $t .= "\nTravel: " . implode(' + ', array_map(fn($l) => "{$l['provider']} ({$l['type']}, " . money($l['price']) . ' pp)', $pl['transport']['legs'])) . '.';
    $t .= "\nPrices come from the platform's records. Anything marked estimate or suggestion is my assumption, not a confirmed price. Edit days with the buttons, then Save Trip.";
    foreach ($pl['notes'] as $n) $t .= "\nNote: $n";
    return $t;
}
function chips_for(array $dests): array { return array_map(fn($d) => "Plan 3 days in {$d['name']} for 2 people, budget 20000 tk", array_slice($dests, 0, 3)); }
$reply = ''; $chips = [];
if (preg_match('/(?:regenerate|redo|refresh|change|swap|different|shuffle)\D{0,25}day\s*(\d+)/', $low, $m) && $plan) {
    $plan = plan_regen_day($plan, (int)$m[1] - 1, random_int(1, 99999));
    json_out(['reply' => "I swapped the activities and meals on day {$m[1]} for other places from the database. Totals are updated.\nEstimated total: " . money($plan['total']) . '.', 'params' => $P, 'plan' => $plan, 'chips' => ['Make it cheaper', 'Add a guide', 'Show packages']]);
}
if (empty($P['destination_id'])) {
    if (preg_match('/^(hi|hello|hey|salam|assalam)/', $low) || !$changed) $reply = "Hi, I'm Marlin AI, your travel planner for Bangladesh. Tell me where you want to go, for how many days, how many people and your budget. For example:\n“4 days in Sylhet for 3 people, budget 25000 tk, nature and tea gardens”.";
    else $reply = 'Which destination should I plan for? I currently have: ' . implode(', ', array_column($dests, 'name')) . '.';
    json_out(['reply' => $reply, 'params' => $P, 'plan' => null, 'chips' => chips_for($dests)]);
}
$needPlan = $changed || !$plan;
if (!$needPlan) {
    if (preg_match('/package/', $low)) { $rows = $plan['packages']; $reply = $rows ? "Ready-made packages for {$plan['params']['destination']}:\n" . implode("\n", array_map(fn($k) => "• {$k['name']}: " . money($k['total']) . " for your group (" . ($k['diff'] <= 0 ? money(-$k['diff']) . ' cheaper' : money($k['diff']) . ' more') . ' than your custom plan)', $rows)) : 'There are no packages for this destination in the database yet.'; }
    elseif (preg_match('/hotel|stay|accommodation|resort/', $low)) $reply = $plan['hotel'] ? "I picked {$plan['hotel']['name']} ({$plan['hotel']['room']}) at " . money($plan['hotel']['price']) . '/night. Say "make it cheaper" or "luxury hotel" to switch tier.' : 'There is no hotel record for this destination yet.';
    elseif (preg_match('/transport|bus|train|flight|air|reach|get there|car/', $low)) $reply = $plan['transport']['legs'] ? "Suggested transport (round trip assumed):\n" . implode("\n", array_map(fn($l) => "• {$l['provider']} ({$l['type']}) {$l['route']}, departs {$l['time']}, " . money($l['price']) . ' per person one way', $plan['transport']['legs'])) : 'I have no transport records for this route yet, so transport is not in the total.';
    elseif (preg_match('/restaurant|food|eat|dinner|lunch/', $low)) { $meals = []; foreach ($plan['days'] as $dy) foreach ($dy['items'] as $it) if ($it['kind'] === 'meal') $meals[] = '• Day ' . $dy['day'] . ' ' . $it['time'] . ': ' . $it['title'] . ' (' . money($it['cost']) . ' pp)'; $reply = $meals ? "Planned meals:\n" . implode("\n", $meals) : 'No meals planned.'; }
    elseif (preg_match('/save|book/', $low)) $reply = 'Use the Save trip button to store this plan in your account, or Convert to booking plan to create pending bookings (after you set a start date).';
    else $reply = 'You can ask me to change the budget, days, number of people, interests ("more adventure"), hotel tier ("cheaper"/"luxury"), "add a guide", show "packages", "hotel", "transport", or "regenerate day 2".';
    json_out(['reply' => $reply, 'params' => $P, 'plan' => $plan, 'chips' => ['Make it cheaper', 'Luxury hotel', 'Regenerate day 2', 'Show packages']]);
}
$P['travelers'] = $P['travelers'] ?? 2; $P['days'] = $P['days'] ?? 3; $assumed = [];
if (!in_array('travelers', $changed, true) && !$plan) $assumed[] = $P['travelers'] . ' travelers';
if (!in_array('days', $changed, true) && !$plan) $assumed[] = $P['days'] . ' days';
$new = plan_trip($P);
if (isset($new['error'])) json_out(['reply' => $new['error'], 'params' => $P, 'plan' => $plan, 'chips' => chips_for($dests)]);
$reply = summary($new) . ($assumed ? "\nI assumed " . implode(' and ', $assumed) . ' because you did not say; tell me to change it.' : '');
json_out(['reply' => $reply, 'params' => $new['params'], 'plan' => $new, 'chips' => ['Make it cheaper', 'Add a guide', 'Regenerate day 2', 'Show packages']]);
