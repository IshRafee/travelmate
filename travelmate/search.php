<?php
$title = 'Search'; require __DIR__ . '/includes/header.php';
$s = trim($_GET['q'] ?? ''); $found = 0;
?>
<h2 class="mb-3">Search results for “<?= e($s) ?>”</h2>
<?php if ($s === ''): ?><div class="alert alert-info">Type something to search destinations, hotels, restaurants, attractions, guides and transport.</div><?php else:
foreach (ents() as $type => $cfg) {
    if ($type === 'packages') continue;
    $parts = []; $p = []; foreach ($cfg['search'] as $c) { $parts[] = "$c LIKE ?"; $p[] = "%$s%"; }
    $rows = q(base_select($type) . ' WHERE ' . implode(' OR ', $parts) . ' LIMIT 6', $p)->fetchAll();
    if (!$rows) continue; $found += count($rows); ?>
 <div class="d-flex justify-content-between align-items-end mt-4 mb-2"><h4><i class="fa-solid <?= $cfg['icon'] ?> text-primary me-2"></i><?= e($cfg['label']) ?></h4><a href="<?= url('list.php?type=' . $type . '&q=' . urlencode($s)) ?>">See all</a></div>
 <div class="row g-3"><?php foreach ($rows as $r) echo card($type, $r); ?></div>
<?php } if (!$found): ?><div class="alert alert-warning">Nothing matched “<?= e($s) ?>”. Check the spelling or try a broader word such as a division (Sylhet, Chattogram) or an interest (beach, hill).</div><?php endif; endif;
require __DIR__ . '/includes/footer.php'; ?>
