<?php
$title = 'Emergency information'; require __DIR__ . '/includes/header.php';
$dest = (int)($_GET['destination_id'] ?? 0); $cat = $_GET['category'] ?? ''; $s = trim($_GET['q'] ?? '');
$w = ['(destination_id IS NULL' . ($dest ? ' OR destination_id=?' : '') . ')']; $p = $dest ? [$dest] : [];
$w = $dest ? ['(destination_id=? OR destination_id IS NULL)'] : ['1=1'];
if (in_array($cat, ['national', 'hospital', 'police', 'pharmacy', 'transport', 'embassy'], true)) { $w[] = 'category=?'; $p[] = $cat; }
if ($s !== '') { $w[] = '(name LIKE ? OR address LIKE ?)'; $p[] = "%$s%"; $p[] = "%$s%"; }
$rows = q('SELECT c.*,d.name dname FROM emergency_contacts c LEFT JOIN destinations d ON d.id=c.destination_id WHERE ' . implode(' AND ', $w) . ' ORDER BY FIELD(category,"national","hospital","police","pharmacy","transport","embassy"),name', $p)->fetchAll();
$dests = q('SELECT id,name FROM destinations ORDER BY name')->fetchAll();
$ic = ['national' => 'fa-phone-volume', 'hospital' => 'fa-hospital', 'police' => 'fa-shield-halved', 'pharmacy' => 'fa-prescription-bottle-medical', 'transport' => 'fa-truck-medical', 'embassy' => 'fa-flag'];
?>
<h2><i class="fa-solid fa-triangle-exclamation text-danger me-2"></i>Emergency information</h2>
<div class="alert alert-danger"><strong>In an emergency call 999 first.</strong> Numbers and facility details below are sample records. They must be verified and regularly updated; entries without a “verified” date have not been checked.</div>
<form class="row g-2 mb-4"><div class="col-md-4"><select name="destination_id" class="form-select"><option value="">All destinations</option><?php foreach ($dests as $d): ?><option value="<?= $d['id'] ?>" <?= $dest === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><select name="category" class="form-select"><option value="">All types</option><?php foreach ($ic as $k => $_): ?><option value="<?= $k ?>" <?= $cat === $k ? 'selected' : '' ?>><?= ucfirst($k) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><input name="q" class="form-control" value="<?= e($s) ?>" placeholder="Search name or address"></div><div class="col-md-2 d-grid"><button class="btn btn-primary">Search</button></div></form>
<?php if (!$rows): ?><div class="alert alert-info">No emergency records found for this search.</div><?php endif; ?>
<div class="row g-3"><?php foreach ($rows as $r): ?><div class="col-md-6 col-lg-4"><div class="card h-100 shadow-sm"><div class="card-body"><div class="d-flex justify-content-between"><span class="badge text-bg-<?= $r['category'] === 'national' ? 'danger' : 'secondary' ?>"><i class="fa-solid <?= $ic[$r['category']] ?> me-1"></i><?= ucfirst($r['category']) ?></span><small class="text-muted"><?= e($r['dname'] ?? 'Nationwide') ?></small></div>
<h6 class="mt-2"><?= e($r['name']) ?></h6><?php if ($r['phone']): ?><div class="fs-5 fw-bold"><a class="text-decoration-none" href="tel:<?= e($r['phone']) ?>"><?= e($r['phone']) ?></a></div><?php else: ?><div class="text-muted small">Phone not listed. Ask locally.</div><?php endif; ?>
<div class="small text-muted"><?= e($r['address']) ?></div><div class="small mt-1"><?= $r['verified_on'] ? '<span class="text-success">Verified ' . e($r['verified_on']) . '</span>' : '<span class="text-warning-emphasis">Not verified yet</span>' ?></div>
<?php if ($r['latitude']): ?><a class="small" target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=<?= (float)$r['latitude'] ?>&mlon=<?= (float)$r['longitude'] ?>#map=16/<?= (float)$r['latitude'] ?>/<?= (float)$r['longitude'] ?>">Open on map</a><?php endif; ?></div></div></div><?php endforeach; ?></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
