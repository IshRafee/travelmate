<?php
require __DIR__ . '/includes/bootstrap.php'; require __DIR__ . '/includes/ui.php';
$type = $_GET['type'] ?? 'destinations'; $cfg = ents()[$type] ?? null;
if (!$cfg) { http_response_code(404); exit('Unknown section'); }
$title = $cfg['label']; $w = ['1=1']; $p = [];
if (($s = trim($_GET['q'] ?? '')) !== '') { $parts = []; foreach ($cfg['search'] as $c) { $parts[] = "$c LIKE ?"; $p[] = "%$s%"; } $w[] = '(' . implode(' OR ', $parts) . ')'; }
foreach ($cfg['filters'] as $col => $f) {
    $param = $col === 'type' ? 'transport_type' : $col;
    $v = trim($_GET[$param] ?? ''); if ($v === '') continue;
    if ($f[1] === 'like') { $w[] = "t.$col LIKE ?"; $p[] = "%$v%"; }
    elseif ($f[1] === 'max') { $w[] = "t.$col<=?"; $p[] = (float)$v; }
    elseif ($f[1] === 'min') { $w[] = "t.$col>=?"; $p[] = (float)$v; }
    else { $w[] = "t.$col=?"; $p[] = $v; }
}
if (is_numeric($_GET['min'] ?? '')) { $w[] = '(' . $cfg['price'] . ')>=?'; $p[] = (float)$_GET['min']; }
if (is_numeric($_GET['max'] ?? '')) { $w[] = '(' . $cfg['price'] . ')<=?'; $p[] = (float)$_GET['max']; }
if (is_numeric($_GET['rating'] ?? '') && !empty($cfg['rtype'])) { $w[] = '(' . rating_sql($type) . ')>=?'; $p[] = (float)$_GET['rating']; }
$sk = $_GET['sort'] ?? array_key_first($cfg['sorts']); if (!isset($cfg['sorts'][$sk])) $sk = array_key_first($cfg['sorts']);
$per = 9; $page = max(1, (int)($_GET['page'] ?? 1));
$total = (int)q("SELECT COUNT(*) FROM {$cfg['table']} t WHERE " . implode(' AND ', $w), $p)->fetchColumn();
$pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages);
$rows = q(base_select($type) . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY ' . $cfg['sorts'][$sk][1] . ' LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), $p)->fetchAll();
require __DIR__ . '/includes/header.php';
$qs = $_GET; unset($qs['page']);
?>
<h2 class="mb-3"><i class="fa-solid <?= $cfg['icon'] ?> text-primary me-2"></i><?= e($cfg['label']) ?></h2>
<form class="card card-body shadow-sm mb-4"><input type="hidden" name="type" value="<?= e($type) ?>"><div class="row g-2">
 <div class="col-md-4"><input class="form-control" name="q" value="<?= e($s) ?>" placeholder="Search <?= e(strtolower($cfg['label'])) ?>…"></div>
 <?php foreach ($cfg['filters'] as $col => $f):
   if ($f[1] === 'dest') $opts = q('SELECT id v,name l FROM destinations ORDER BY name')->fetchAll();
   elseif ($f[1] === 'max' || $f[1] === 'min') $opts = null;
   elseif (isset($f[2])) $opts = array_map(fn($x) => ['v' => $x, 'l' => ucfirst(str_replace('_', ' ', $x))], $f[2]);
   else $opts = array_map(fn($x) => ['v' => $x, 'l' => $x], q("SELECT DISTINCT $col FROM {$cfg['table']} WHERE $col IS NOT NULL ORDER BY 1")->fetchAll(PDO::FETCH_COLUMN)); ?>
  <?php $param = $col === 'type' ? 'transport_type' : $col; ?>
  <div class="col-md-2"><?php if ($opts === null): ?><input type="number" class="form-control" name="<?= e($param) ?>" value="<?= e($_GET[$param] ?? '') ?>" placeholder="<?= e($f[0]) ?>" min="1">
   <?php else: ?><select class="form-select" name="<?= e($param) ?>"><option value=""><?= e($f[0]) ?>: all</option><?php foreach ($opts as $o): ?><option value="<?= e($o['v']) ?>" <?= ($_GET[$param] ?? '') == $o['v'] ? 'selected' : '' ?>><?= e($o['l']) ?></option><?php endforeach; ?></select><?php endif; ?></div>
 <?php endforeach; ?>
 <div class="col-md-2"><input type="number" class="form-control" name="min" value="<?= e($_GET['min'] ?? '') ?>" placeholder="Min ৳"></div>
 <div class="col-md-2"><input type="number" class="form-control" name="max" value="<?= e($_GET['max'] ?? '') ?>" placeholder="Max ৳"></div>
 <?php if (!empty($cfg['rtype'])): ?><div class="col-md-2"><select class="form-select" name="rating"><option value="">Any rating</option><?php foreach ([3, 4, 4.5] as $r): ?><option value="<?= $r ?>" <?= ($_GET['rating'] ?? '') == $r ? 'selected' : '' ?>><?= $r ?>+ stars</option><?php endforeach; ?></select></div><?php endif; ?>
 <div class="col-md-2"><select class="form-select" name="sort"><?php foreach ($cfg['sorts'] as $k => $sv): ?><option value="<?= $k ?>" <?= $sk === $k ? 'selected' : '' ?>><?= e($sv[0]) ?></option><?php endforeach; ?></select></div>
 <div class="col-md-2 d-grid"><button class="btn btn-primary">Apply</button></div></div></form>
<p class="text-muted"><?= $total ?> result(s)</p>
<?php if (!$rows): ?><div class="alert alert-info">No <?= e(strtolower($cfg['label'])) ?> match your search. Try removing a filter or <a href="?type=<?= e($type) ?>">reset everything</a>.</div>
<?php else: ?><div class="row g-3"><?php foreach ($rows as $r) echo card($type, $r); ?></div><div class="mt-4"><?= paginate($page, $pages, $qs) ?></div><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
