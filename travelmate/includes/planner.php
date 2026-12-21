<?php
/**
 * Trip planning engine used by the Smart Trip Planner and Marlin AI.
 * Every recommendation is built from database rows (attractions, hotels, restaurants, transport, packages, guides).
 * Anything not backed by a record is labelled source = "estimate" or "suggestion".
 */
function plan_item(string $time, string $kind, string $title, array $o = []): array {
    return array_merge(['time' => $time, 'kind' => $kind, 'title' => $title, 'cost' => 0, 'source' => 'database', 'ref_type' => null, 'ref_id' => null, 'lat' => null, 'lng' => null, 'note' => ''], $o);
}
function pick_tier(array $list, string $pref) {
    if (!$list) return null;
    return $pref === 'budget' ? $list[0] : ($pref === 'luxury' ? $list[count($list) - 1] : $list[intdiv(count($list), 2)]);
}
function normalize_params(array $p): array {
    $s = $p['start_date'] ?? ''; $e = $p['end_date'] ?? '';
    if (valid_date($s) && valid_date($e) && $e >= $s) $p['days'] = days_between($s, $e) + 1;
    return $p;
}

function plan_trip(array $p, int $seed = 0): array {
    $p = normalize_params($p);
    $dest = q('SELECT * FROM destinations WHERE id=?', [(int)($p['destination_id'] ?? 0)])->fetch();
    if (!$dest) return ['error' => 'Please choose a destination.'];
    $d = (int)$dest['id']; $days = max(1, min(14, (int)($p['days'] ?? 3))); $nights = $days - 1;
    $n = max(1, min(50, (int)($p['travelers'] ?? 1))); $budget = max(0, (float)($p['budget'] ?? 0));
    $int = array_values(array_intersect((array)($p['interests'] ?? []), INTERESTS));
    $pref = in_array($p['hotel_pref'] ?? '', ['budget', 'mid', 'luxury'], true) ? $p['hotel_pref'] : 'mid';
    $origin = trim((string)($p['origin'] ?? '')) ?: 'Dhaka'; $notes = [];
    $params = ['destination_id' => $d, 'destination' => $dest['name'], 'days' => $days, 'travelers' => $n, 'budget' => $budget, 'interests' => $int, 'hotel_pref' => $pref, 'origin' => $origin, 'guide' => !empty($p['guide']), 'start_date' => valid_date($p['start_date'] ?? '') ? $p['start_date'] : '', 'end_date' => valid_date($p['end_date'] ?? '') ? $p['end_date'] : ''];

    // --- Attractions ranked by interest match then dynamic rating
    $att = q('SELECT a.*,(SELECT AVG(rating) FROM reviews r WHERE r.target_type="attraction" AND r.target_id=a.id AND r.status="visible") rt FROM attractions a WHERE destination_id=?', [$d])->fetchAll();
    if ($seed) { mt_srand($seed); shuffle($att); }
    usort($att, fn($a, $b) => (in_array($b['category'], $int, true) <=> in_array($a['category'], $int, true)) ?: (($b['rt'] ?? 0) <=> ($a['rt'] ?? 0)));

    // --- Hotel: cheapest suitable room per hotel, must fit ~45% of budget (if a budget is given)
    $hotel = null;
    if ($nights >= 1) {
        $rows = q('SELECT h.id hid,h.name,h.star,h.phone,r.id rid,r.type,r.price,r.capacity FROM hotels h JOIN hotel_rooms r ON r.hotel_id=h.id WHERE h.destination_id=?', [$d])->fetchAll();
        $best = [];
        foreach ($rows as $r) {
            $r['rooms'] = (int)ceil($n / $r['capacity']); $r['total'] = $r['price'] * $r['rooms'] * $nights;
            if (!isset($best[$r['hid']]) || $r['total'] < $best[$r['hid']]['total']) $best[$r['hid']] = $r;
        }
        $c = array_values($best); usort($c, fn($a, $b) => $a['total'] <=> $b['total']);
        $fit = $budget > 0 ? array_values(array_filter($c, fn($x) => $x['total'] <= $budget * 0.45)) : $c;
        $pool = $fit ?: array_slice($c, 0, 1);
        if (!$fit && $c) $notes[] = 'No hotel fits about 45% of your budget, so the cheapest available option is shown.';
        if ($pool) { $h = pick_tier($pool, $pref); $hotel = ['hotel_id' => (int)$h['hid'], 'room_id' => (int)$h['rid'], 'name' => $h['name'], 'room' => $h['type'], 'star' => (int)$h['star'], 'price' => (float)$h['price'], 'rooms' => $h['rooms'], 'nights' => $nights, 'total' => (float)$h['total'], 'phone' => $h['phone'], 'source' => 'database']; }
        else $notes[] = 'No hotel records exist for this destination yet, so accommodation cost is not included.';
    }

    // --- Transport (round trip assumed; ticket price is per person)
    $legs = []; $alts = [];
    if (stripos($dest['name'], $origin) !== false || stripos($dest['city'], $origin) !== false) $notes[] = "You are already in $origin, so no inter-city transport is added.";
    else {
        $routes = q('SELECT * FROM transportation WHERE to_destination_id=? AND from_place LIKE ? AND type IN ("bus","train","air") ORDER BY price', [$d, "$origin%"])->fetchAll();
        if ($routes) {
            $r = pick_tier($routes, $pref); $alts = $routes;
            $legs[] = ['id' => (int)$r['id'], 'provider' => $r['provider'], 'type' => $r['type'], 'route' => $r['from_place'] . ' → ' . $r['to_place'], 'price' => (float)$r['price'], 'time' => substr((string)$r['departure_time'], 0, 5), 'seats' => $r['seats_available']];
            if ($r['seats_available'] !== null && (int)$r['seats_available'] < $n) $notes[] = 'Selected transport currently shows fewer seats than travelers.';
            if ($f = q('SELECT * FROM transportation WHERE to_destination_id=? AND type="ferry" ORDER BY price LIMIT 1', [$d])->fetch())
                $legs[] = ['id' => (int)$f['id'], 'provider' => $f['provider'], 'type' => 'ferry', 'route' => $f['from_place'] . ' → ' . $f['to_place'], 'price' => (float)$f['price'], 'time' => substr((string)$f['departure_time'], 0, 5), 'seats' => $f['seats_available']];
        } else $notes[] = "No transport records from $origin to {$dest['name']} yet, so transport cost is not included.";
    }
    $local = q('SELECT id,provider,price,description FROM transportation WHERE to_destination_id=? AND type="car_rental"', [$d])->fetchAll();

    // --- Restaurants (tier preference), then day-wise itinerary
    $rests = q('SELECT * FROM restaurants WHERE destination_id=? ORDER BY avg_cost', [$d])->fetchAll();
    if ($pref === 'luxury') $rests = array_reverse($rests);
    if ($seed) { mt_srand($seed + 7); shuffle($rests); }
    $ai = 0; $ri = 0; $dayArr = [];
    $meal = function (string $time, string $label) use (&$ri, $rests) {
        if (!$rests) return plan_item($time, 'meal', "$label: local restaurant (estimate)", ['cost' => 300, 'source' => 'estimate', 'note' => 'No restaurant records for this destination; estimated per-person cost.']);
        $r = $rests[$ri++ % count($rests)];
        return plan_item($time, 'meal', "$label at {$r['name']}", ['cost' => (float)$r['avg_cost'], 'ref_type' => 'restaurants', 'ref_id' => (int)$r['id'], 'lat' => $r['latitude'], 'lng' => $r['longitude'], 'note' => $r['cuisine'] . ' · per person']);
    };
    $sight = function (string $time) use (&$ai, $att) {
        if ($ai >= count($att)) return plan_item($time, 'free', 'Free time / explore locally (suggestion)', ['source' => 'suggestion', 'note' => 'No more attraction records for this destination.']);
        $a = $att[$ai++];
        return plan_item($time, 'attraction', $a['name'], ['cost' => (float)$a['entry_fee'], 'ref_type' => 'attractions', 'ref_id' => (int)$a['id'], 'lat' => $a['latitude'], 'lng' => $a['longitude'], 'note' => ucfirst($a['category']) . ' · entry fee per person']);
    };
    for ($i = 1; $i <= $days; $i++) {
        $it = [];
        if ($i === 1) {
            $it[] = $legs ? plan_item('06:00', 'transfer', 'Travel: ' . $legs[0]['provider'] . ' (' . $legs[0]['route'] . ')', ['ref_type' => 'transport', 'ref_id' => $legs[0]['id'], 'note' => 'Cost counted in the transport total']) : plan_item('08:00', 'transfer', "Arrive in {$dest['name']} (transport not in database)", ['source' => 'suggestion']);
            if ($hotel) $it[] = plan_item('14:00', 'stay', 'Check in: ' . $hotel['name'], ['ref_type' => 'hotels', 'ref_id' => $hotel['hotel_id'], 'note' => $hotel['room']]);
        }
        $slots = $days === 1 ? ['09:30', '15:30'] : ($i === 1 ? ['16:00'] : ($i === $days ? ['09:30'] : ['09:30', '15:30']));
        if ($i === 1 && $days > 1) $slots = ['16:30'];
        foreach ($slots as $k => $t) {
            $it[] = $sight($t);
            if ($k === 0 && !($i === 1 && $days > 1)) $it[] = $meal('13:00', 'Lunch');
        }
        if ($i < $days || $days === 1) $it[] = $meal('19:30', 'Dinner');
        if ($i === $days && $hotel) $it[] = plan_item('11:30', 'stay', 'Check out: ' . $hotel['name'], ['ref_type' => 'hotels', 'ref_id' => $hotel['hotel_id']]);
        usort($it, fn($a, $b) => strcmp($a['time'], $b['time']));
        $dayArr[] = ['day' => $i, 'title' => $i === 1 ? 'Arrival and first impressions' : ($i === $days ? 'Last day and departure' : 'Explore ' . $dest['name']), 'items' => $it];
    }

    // --- Optional guide
    $guide = null;
    if (!empty($p['guide']) && ($g = q('SELECT * FROM tour_guides WHERE destination_id=? AND available=1 ORDER BY daily_charge LIMIT 1', [$d])->fetch()))
        $guide = ['id' => (int)$g['id'], 'name' => $g['name'], 'languages' => $g['languages'], 'daily' => (float)$g['daily_charge'], 'total' => (float)$g['daily_charge'] * $days];

    $pk = q('SELECT id,name,days,nights,price_per_person,category FROM packages WHERE destination_id=?', [$d])->fetchAll();
    usort($pk, fn($a, $b) => abs($a['days'] - $days) <=> abs($b['days'] - $days));
    $plan = ['params' => $params, 'hotel' => $hotel, 'transport' => ['legs' => $legs, 'local_options' => $local, 'alternatives' => count($alts)], 'guide' => $guide, 'days' => $dayArr, 'packages' => array_slice($pk, 0, 3), 'notes' => $notes];
    return plan_totals($plan);
}

/** Recomputes the cost breakdown from the plan's current items (used after edits). */
function plan_totals(array $plan): array {
    $n = (int)$plan['params']['travelers']; $days = (int)$plan['params']['days']; $budget = (float)$plan['params']['budget']; $basis = [];
    $trans = 0; foreach ($plan['transport']['legs'] as $l) $trans += $l['price'] * $n * 2;
    $food = 0; $fee = 0; $est = false;
    foreach ($plan['days'] as $dy) foreach ($dy['items'] as $it) {
        if ($it['kind'] === 'meal') { $food += $it['cost'] * $n; if ($it['source'] === 'estimate') $est = true; }
        if ($it['kind'] === 'attraction') $fee += $it['cost'] * $n;
    }
    $breakfast = 150 * $days * $n; $food += $breakfast;
    $costs = ['transport' => $trans, 'accommodation' => $plan['hotel']['total'] ?? 0, 'food' => $food, 'attractions' => $fee, 'guide' => $plan['guide']['total'] ?? 0, 'other' => 0];
    $total = array_sum($costs);
    $plan['costs'] = array_map('round', $costs); $plan['total'] = round($total); $plan['per_person'] = round($total / max(1, $n));
    $plan['remaining'] = $budget > 0 ? round($budget - $total) : null; $plan['within_budget'] = $budget > 0 ? $total <= $budget : null;
    $plan['basis'] = ['transport' => 'Database ticket prices × travelers, round trip assumed', 'accommodation' => 'Database room price × rooms × nights', 'food' => 'Database restaurant average costs for planned meals, plus an ESTIMATED ৳150/person/day for breakfast' . ($est ? ' and estimated meals where no restaurant record exists' : ''), 'attractions' => 'Database entry fees × travelers', 'guide' => 'Database daily charge × days (per group)', 'other' => 'Not estimated: souvenirs, local rides, tips'];
    foreach ($plan['packages'] as &$pk) { $pk['total'] = round($pk['price_per_person'] * $n); $pk['diff'] = round($pk['total'] - $total); $pk['fits_budget'] = $budget > 0 ? $pk['total'] <= $budget : null; } unset($pk);
    return $plan;
}

function plan_remove_item(array $plan, int $day, int $idx): array {
    if (isset($plan['days'][$day]['items'][$idx]) && in_array($plan['days'][$day]['items'][$idx]['kind'], ['attraction', 'meal', 'free'], true)) {
        array_splice($plan['days'][$day]['items'], $idx, 1);
    }
    return plan_totals($plan);
}

/** Replaces the attractions and restaurants of one day with different database records. */
function plan_regen_day(array $plan, int $day, int $seed): array {
    if (!isset($plan['days'][$day])) return $plan;
    $d = (int)$plan['params']['destination_id']; $used = [];
    foreach ($plan['days'] as $k => $dy) if ($k !== $day) foreach ($dy['items'] as $it) if ($it['ref_id'] && in_array($it['kind'], ['attraction', 'meal'], true)) $used[$it['ref_type'] . $it['ref_id']] = 1;
    $att = array_values(array_filter(q('SELECT * FROM attractions WHERE destination_id=?', [$d])->fetchAll(), fn($a) => !isset($used['attractions' . $a['id']])));
    $res = array_values(array_filter(q('SELECT * FROM restaurants WHERE destination_id=?', [$d])->fetchAll(), fn($r) => !isset($used['restaurants' . $r['id']])));
    mt_srand($seed); shuffle($att); shuffle($res); $int = $plan['params']['interests'];
    usort($att, fn($a, $b) => in_array($b['category'], $int, true) <=> in_array($a['category'], $int, true));
    $ai = 0; $ri = 0;
    foreach ($plan['days'][$day]['items'] as &$it) {
        if (in_array($it['kind'], ['attraction', 'free'], true) && isset($att[$ai])) { $a = $att[$ai++]; $it = plan_item($it['time'], 'attraction', $a['name'], ['cost' => (float)$a['entry_fee'], 'ref_type' => 'attractions', 'ref_id' => (int)$a['id'], 'lat' => $a['latitude'], 'lng' => $a['longitude'], 'note' => ucfirst($a['category']) . ' · entry fee per person']); }
        elseif ($it['kind'] === 'meal' && isset($res[$ri])) { $r = $res[$ri++]; $lbl = (int)substr($it['time'], 0, 2) < 16 ? 'Lunch' : 'Dinner'; $it = plan_item($it['time'], 'meal', "$lbl at {$r['name']}", ['cost' => (float)$r['avg_cost'], 'ref_type' => 'restaurants', 'ref_id' => (int)$r['id'], 'lat' => $r['latitude'], 'lng' => $r['longitude'], 'note' => $r['cuisine'] . ' · per person']); }
    } unset($it);
    return plan_totals($plan);
}
