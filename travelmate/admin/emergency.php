<?php
$title = 'Emergency contacts'; require __DIR__ . '/../includes/header.php'; need_role(['admin']);
if (is_post()) {
  if (isset($_POST['del'])) q('DELETE FROM emergency_contacts WHERE id=?', [(int)$_POST['del']]);
  elseif (isset($_POST['verify'])) q('UPDATE emergency_contacts SET verified_on=CURDATE() WHERE id=?', [(int)$_POST['verify']]);
  else { $n = trim($_POST['name'] ?? ''); if ($n === '') flash('Name is required.', 'danger'); else { q('INSERT INTO emergency_contacts(destination_id,category,name,phone,address,latitude,longitude) VALUES(?,?,?,?,?,?,?)', [($_POST['destination_id'] ?? '') ?: null, $_POST['category'], $n, trim($_POST['phone'] ?? '') ?: null, trim($_POST['address'] ?? ''), ($_POST['latitude'] ?? '') !== '' ? $_POST['latitude'] : null, ($_POST['longitude'] ?? '') !== '' ? $_POST['longitude'] : null]); flash('Added.', 'success'); } }
  redirect('admin/emergency.php'); }
$rows = q('SELECT c.*,d.name dname FROM emergency_contacts c LEFT JOIN destinations d ON d.id=c.destination_id ORDER BY c.id DESC')->fetchAll(); $dests = q('SELECT id,name FROM destinations ORDER BY name')->fetchAll();
?>
<h2>Emergency contacts</h2><?= admin_nav() ?>
<form method="post" class="card card-body mb-3"><?= csrf_field() ?><div class="row g-2"><div class="col-md-3"><input name="name" class="form-control" placeholder="Name" required></div><div class="col-md-2"><select name="category" class="form-select"><?php foreach (['national', 'hospital', 'police', 'pharmacy', 'transport', 'embassy'] as $c): ?><option><?= $c ?></option><?php endforeach; ?></select></div>
<div class="col-md-2"><select name="destination_id" class="form-select"><option value="">Nationwide</option><?php foreach ($dests as $d): ?><option value="<?= $d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?></select></div><div class="col-md-2"><input name="phone" class="form-control" placeholder="Phone"></div><div class="col-md-3"><input name="address" class="form-control" placeholder="Address"></div>
<div class="col-md-2"><input name="latitude" type="number" step="any" class="form-control" placeholder="Lat"></div><div class="col-md-2"><input name="longitude" type="number" step="any" class="form-control" placeholder="Lng"></div><div class="col-md-2 d-grid"><button class="btn btn-primary">Add</button></div></div></form>
<table class="table table-sm bg-white"><tr><th>Name</th><th>Type</th><th>Area</th><th>Phone</th><th>Verified</th><th></th></tr><?php foreach ($rows as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($r['category']) ?></td><td><?= e($r['dname'] ?? 'Nationwide') ?></td><td><?= e($r['phone']) ?></td><td><?= e($r['verified_on'] ?? 'No') ?></td>
<td><form method="post" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-outline-success" name="verify" value="<?= $r['id'] ?>">Mark verified today</button> <button class="btn btn-sm btn-outline-danger" name="del" value="<?= $r['id'] ?>" onclick="return confirm('Delete?')">Delete</button></form></td></tr><?php endforeach; ?></table>
<?php require __DIR__ . '/../includes/footer.php'; ?>
