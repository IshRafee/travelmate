<?php
/** Shared UI helpers: SQL builders, cards, stars, pagination. */
function rating_sql(string $type): string {
    $c = ents()[$type];
    return !empty($c['rtype']) ? "(SELECT ROUND(AVG(rv.rating),1) FROM reviews rv WHERE rv.target_type='{$c['rtype']}' AND rv.target_id=t.id AND rv.status='visible')" : 'NULL';
}
/** Standard SELECT used by listings, detail pages, related lists, search and the planner. */
function base_select(string $type): string {
    $c = ents()[$type];
    return "SELECT t.*, {$c['sub']} AS subtitle, {$c['price']} AS price, " . rating_sql($type) . " AS avg_rating FROM {$c['table']} t";
}
/** Use stored photos when present, with bundled demo photos for older databases that have empty image_url fields. */
function entity_image(string $type, array $r): ?string {
    if ($type === 'guides') return null;
    if (!empty($r['image_url'])) return img($r['image_url']);
    $destinations = [
        1 => 'assets/images/inani-beach.jpg', 2 => 'assets/images/hiron-point.jpg',
        3 => 'assets/images/jaflong.jpg', 4 => 'assets/images/bandarban.jpg',
        5 => 'assets/images/rangamati.jpg', 6 => 'assets/images/saint-martins.jpg',
        7 => 'assets/images/kuakata.jpg', 8 => 'assets/images/srimangal.jpg',
        9 => 'assets/images/dhaka.jpg', 10 => 'assets/images/bagerhat.jpg',
        11 => 'assets/images/sajek.jpg',
        12 => 'https://upload.wikimedia.org/wikipedia/commons/4/42/Paharpur_Buddhist_Bihar.jpg',
    ];
    $attractionImages = [
        'Inani Beach' => 'assets/images/inani-beach.jpg',
        'Himchari National Park' => 'assets/images/himchari-national-park.jpg',
        'Ramu Buddhist Temples' => 'assets/images/ramu-buddhist-temple.webp',
        'Karamjal Wildlife Centre' => 'assets/images/karamjal.jpg',
        'Kotka Beach' => 'assets/images/katka-beach.jpg',
        'Hiron Point (Nilkamal)' => 'assets/images/hiron-point.jpg',
        'Ratargul Swamp Forest' => 'assets/images/ratargul.jpg',
        'Jaflong' => 'assets/images/jaflong.jpg',
    ];
    $id = (int)($r['id'] ?? 0);
    $destinationId = (int)($r['destination_id'] ?? 0);
    $asset = match ($type) {
        'destinations' => $destinations[$id] ?? null,
        'attractions' => $attractionImages[$r['name'] ?? ''] ?? $destinations[$destinationId] ?? null,
        'packages' => $destinations[$destinationId] ?? 'assets/images/kathmandu.jpg',
        'hotels' => 'assets/images/hotel-' . (($id - 1) % 4 + 1) . '.jpg',
        'restaurants' => 'assets/images/restaurant-' . (($id - 1) % 4 + 1) . '.jpg',
        'transport' => 'assets/images/transport-' . match ($r['type'] ?? '') {
            'bus' => 'bus', 'train' => 'train', 'air' => 'air', 'ferry' => 'ferry', default => 'car',
        } . '.jpg',
        default => null,
    };
    return $asset ? img($asset) : null;
}
function stars(?float $r): string {
    if ($r === null) return '<span class="small text-muted">No reviews yet</span>';
    $h = '';
    for ($i = 1; $i <= 5; $i++) $h .= '<i class="fa-' . ($r >= $i - 0.25 ? 'solid fa-star' : ($r >= $i - 0.75 ? 'solid fa-star-half-stroke' : 'regular fa-star')) . ' text-warning"></i>';
    return $h . ' <span class="small text-muted">' . number_format($r, 1) . '</span>';
}
function price_text(array $c, $p): string { return ((float)$p == 0 && ($c['unit'] ?? '') === ' entry') ? 'Free entry' : money($p) . '<small class="text-muted">' . e($c['unit']) . '</small>'; }
function card(string $type, array $r, string $col = 'col-md-6 col-lg-4'): string {
    $c = ents()[$type]; $im = entity_image($type, $r);
    $top = $im ? '<img src="' . e($im) . '" class="card-img-top" alt="' . e($r[$c['title']]) . '" loading="lazy">' : '<div class="ph"><i class="fa-solid ' . $c['icon'] . '"></i></div>';
    return '<div class="' . $col . '"><div class="card h-100 shadow-sm tm-card">' . $top . '<div class="card-body d-flex flex-column">'
        . '<h5 class="card-title mb-1">' . e($r[$c['title']]) . '</h5><div class="small text-muted mb-2">' . e($r['subtitle'] ?? '') . '</div>'
        . '<div class="mb-1">' . stars(isset($r['avg_rating']) ? (float)$r['avg_rating'] : null) . '</div>'
        . '<div class="fw-semibold text-primary mb-2">' . price_text($c, $r['price'] ?? 0) . '</div>'
        . '<a class="btn btn-sm btn-outline-primary mt-auto stretched-link" href="' . url("view.php?type=$type&id={$r['id']}") . '">View details</a></div></div></div>';
}
function paginate(int $page, int $pages, array $qs): string {
    if ($pages <= 1) return '';
    $h = '<nav><ul class="pagination justify-content-center">';
    for ($i = 1; $i <= $pages; $i++) { $qs['page'] = $i; $h .= '<li class="page-item' . ($i === $page ? ' active' : '') . '"><a class="page-link" href="?' . e(http_build_query($qs)) . '">' . $i . '</a></li>'; }
    return $h . '</ul></nav>';
}
function badge_status(string $s): string {
    $m = ['pending' => 'warning', 'confirmed' => 'primary', 'completed' => 'success', 'cancelled' => 'secondary', 'paid' => 'success', 'unpaid' => 'danger', 'partial' => 'info', 'verified' => 'success', 'rejected' => 'danger', 'refunded' => 'dark', 'refund_requested' => 'warning', 'requested' => 'warning', 'processed' => 'dark', 'not_eligible' => 'secondary', 'none' => 'light'];
    return '<span class="badge text-bg-' . ($m[$s] ?? 'light') . '">' . e(str_replace('_', ' ', $s)) . '</span>';
}
function service_name(string $type, int $id): string {
    $map = ['hotel' => ['hotels', 'name'], 'transport' => ['transportation', 'provider'], 'guide' => ['tour_guides', 'name'], 'package' => ['packages', 'name']];
    if (!isset($map[$type])) return 'Unknown service';
    [$t, $c] = $map[$type];
    return (string)(q("SELECT $c FROM $t WHERE id=?", [$id])->fetchColumn() ?: 'Removed service');
}
function admin_nav(): string {
    $items = ['index.php' => 'Dashboard', 'bookings.php' => 'Bookings', 'payments.php' => 'Payments', 'reviews.php' => 'Reviews', 'users.php' => 'Users', 'emergency.php' => 'Emergency'];
    foreach (ents() as $k => $c) $items["manage.php?type=$k"] = $c['label'];
    $cur = basename($_SERVER['SCRIPT_NAME']) . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '');
    $h = '<div class="d-flex flex-wrap gap-1 mb-4">';
    foreach ($items as $f => $l) $h .= '<a class="btn btn-sm ' . ($cur === $f || (basename($_SERVER['SCRIPT_NAME']) === $f) ? 'btn-primary' : 'btn-outline-primary') . '" href="' . url("admin/$f") . '">' . e($l) . '</a>';
    return $h . '</div>';
}
