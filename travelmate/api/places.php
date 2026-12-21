<?php
/** GeoJSON-like feed for the interactive map: every record that has latitude/longitude. */
require __DIR__ . '/../includes/bootstrap.php'; header('Cache-Control: no-store');
$out = [];
foreach (ents() as $type => $c) {
    if (empty($c['geo'])) continue; [$la, $lo] = $c['geo'];
    $price = $c['price'];
    foreach (q("SELECT t.id, t.{$c['title']} name, t.$la lat, t.$lo lng, {$c['sub']} sub, $price price FROM {$c['table']} t WHERE t.$la IS NOT NULL AND t.$lo IS NOT NULL")->fetchAll() as $r)
        $out[] = ['type' => $type, 'id' => (int)$r['id'], 'name' => $r['name'], 'lat' => (float)$r['lat'], 'lng' => (float)$r['lng'], 'sub' => $r['sub'], 'price' => $r['price'] !== null ? (float)$r['price'] : null];
}
foreach (q('SELECT id,name,category,address,latitude lat,longitude lng FROM emergency_contacts WHERE latitude IS NOT NULL')->fetchAll() as $r)
    $out[] = ['type' => 'emergency', 'id' => (int)$r['id'], 'name' => $r['name'], 'lat' => (float)$r['lat'], 'lng' => (float)$r['lng'], 'sub' => ucfirst($r['category']) . ' · ' . $r['address'], 'price' => null];
json_out($out);
