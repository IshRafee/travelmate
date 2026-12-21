<?php
/** Generic admin CRUD driven by includes/entities.php (add/edit/delete + image upload + child rows). */
$title = 'Manage'; require __DIR__ . '/../includes/header.php'; need_role(['admin']);
$type = $_GET['type'] ?? 'destinations'; $cfg = ents()[$type] ?? null; if (!$cfg) { http_response_code(404); exit('Unknown section'); }
$tbl = $cfg['table']; $id = (int)($_GET['id'] ?? 0); $new = isset($_GET['new']);
function coerce(array $f, $v) { return ($v === '' && in_array($f[2], ['number', 'dest', 'guide', 'date', 'time'], true)) ? null : (is_string($v) ? trim($v) : $v); }
if (is_post()) {
    try {
        if (isset($_POST['delete'])) { q("DELETE FROM $tbl WHERE id=?", [(int)$_POST['delete']]); flash('Deleted.', 'success'); redirect("admin/manage.php?type=$type"); }
        if (isset($_POST["child_add"]) && !empty($cfg["child"])) {
            $ch = $cfg['child']; $cols = [$ch['fk']]; $vals = [$id]; foreach ($ch['fields'] as $f) { $cols[] = $f[0]; $vals[] = coerce($f, $_POST['c_' . $f[0]] ?? ''); }
            q("INSERT INTO {$ch['table']}(" . implode(',', $cols) . ') VALUES(' . implode(',', array_fill(0, count($cols), '?')) . ')', $vals); flash('Row added.', 'success'); redirect("admin/manage.php?type=$type&id=$id");
        }
        if (isset($_POST['child_del'])) { q("DELETE FROM {$cfg['child']['table']} WHERE id=? AND {$cfg['child']['fk']}=?", [(int)$_POST['child_del'], $id]); flash('Row removed.', 'success'); redirect("admin/manage.php?type=$type&id=$id"); }
        $cols = []; $vals = []; foreach ($cfg['fields'] as $f) { $cols[] = $f[0]; $vals[] = coerce($f, $_POST[$f[0]] ?? ''); }
        if ($type !== 'guides') { if (($up = save_upload('image')) !== null) { $cols[] = 'image_url'; $vals[] = $up; } elseif (isset($_POST['image_url']) && $_POST['image_url'] !== '') { $cols[] = 'image_url'; $vals[] = trim($_POST['image_url']); } }
        if ($id) { q("UPDATE $tbl SET " . implode('=?,', $cols) . '=? WHERE id=?', array_merge($vals, [$id])); flash('Saved.', 'success'); redirect("admin/manage.php?type=$type&id=$id"); }
        q("INSERT INTO $tbl(" . implode(',', $cols) . ') VALUES(' . implode(',', array_fill(0, count($cols), '?')) . ')', $vals); $nid = (int)db()->lastInsertId();
        flash('Created. You can now add related rows below.', 'success'); redirect("admin/manage.php?type=$type&id=$nid");
    } catch (PDOException $x) { flash('Database refused this change (missing/invalid value or record still in use).', 'danger'); } catch (RuntimeException $x) { flash($x->getMessage(), 'danger'); }
}
$row = $id ? q("SELECT * FROM $tbl WHERE id=?", [$id])->fetch() : null;
$dests = q('SELECT id,name FROM destinations ORDER BY name')->fetchAll(); $guides = q('SELECT id,name FROM tour_guides ORDER BY name')->fetchAll();
?>
<h2><?= e($cfg['label']) ?></h2><?= admin_nav() ?>
<?php if ($id || $new): ?>
<a href="?type=<?= e($type) ?>">&larr; Back to list</a>
<form method="post" enctype="multipart/form-data" class="card card-body mt-2 mb-4"><?= csrf_field() ?><div class="row g-2">
<?php foreach ($cfg['fields'] as $f): [$n, $l, $t] = $f; $v = $row[$n] ?? ''; ?><div class="col-md-<?= $t === 'textarea' ? 12 : 4 ?>"><label class="form-label small mb-0"><?= e($l) ?></label>
 <?php if ($t === 'textarea'): ?><textarea name="<?= $n ?>" class="form-control" rows="3"><?= e($v) ?></textarea>
 <?php elseif ($t === 'dest' || $t === 'guide'): ?><select name="<?= $n ?>" class="form-select"><option value="">—</option><?php foreach ($t === 'dest' ? $dests : $guides as $o): ?><option value="<?= $o['id'] ?>" <?= (string)$v === (string)$o['id'] ? 'selected' : '' ?>><?= e($o['name']) ?></option><?php endforeach; ?></select>
 <?php elseif ($t === 'select'): ?><select name="<?= $n ?>" class="form-select"><?php foreach ($f[3] as $o): ?><option <?= $v === $o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select>
 <?php else: ?><input name="<?= $n ?>" type="<?= in_array($t, ['number', 'date', 'time', 'email'], true) ? $t : 'text' ?>" <?= $t === 'number' ? 'step="any"' : '' ?> class="form-control" value="<?= e($v) ?>"><?php endif; ?></div><?php endforeach; ?>
<?php if ($type !== 'guides'): ?><div class="col-md-4"><label class="form-label small mb-0">Upload image (JPG/PNG/WEBP, 2 MB)</label><input type="file" name="image" accept="image/*" class="form-control"></div><div class="col-md-4"><label class="form-label small mb-0">…or image URL</label><input name="image_url" class="form-control" value="<?= e($row['image_url'] ?? '') ?>"></div><?php endif; ?>
</div><button class="btn btn-primary mt-3 align-self-start"><?= $id ? 'Save changes' : 'Create' ?></button></form>
<?php if ($id && !empty($cfg['child'])): $ch = $cfg['child']; $kids = q("SELECT * FROM {$ch['table']} WHERE {$ch['fk']}=? ORDER BY id", [$id])->fetchAll(); ?>
<h5><?= e($ch['label']) ?></h5><table class="table table-sm bg-white"><tr><?php foreach ($ch['fields'] as $f): ?><th><?= e($f[1]) ?></th><?php endforeach; ?><th></th></tr>
<?php foreach ($kids as $k): ?><tr><?php foreach ($ch['fields'] as $f): ?><td><?= e($k[$f[0]]) ?></td><?php endforeach; ?><td><form method="post"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" name="child_del" value="<?= $k['id'] ?>">Remove</button></form></td></tr><?php endforeach; ?>
<tr><?php foreach ($ch['fields'] as $f): ?><td><?php if ($f[2] === 'select'): ?><select form="addrow" name="c_<?= $f[0] ?>" class="form-select form-select-sm"><?php foreach ($f[3] as $o): ?><option><?= e($o) ?></option><?php endforeach; ?></select><?php else: ?><input form="addrow" name="c_<?= $f[0] ?>" type="<?= in_array($f[2], ['number', 'date'], true) ? $f[2] : 'text' ?>" step="any" class="form-control form-control-sm" required><?php endif; ?></td><?php endforeach; ?><td><button form="addrow" class="btn btn-sm btn-primary" name="child_add" value="1">Add</button></td></tr></table><form id="addrow" method="post"><?= csrf_field() ?></form><?php endif; ?>
<?php else: $rows = q("SELECT t.id, t.{$cfg['title']} title, {$cfg['sub']} sub FROM $tbl t ORDER BY t.id DESC")->fetchAll(); ?>
<a class="btn btn-primary mb-3" href="?type=<?= e($type) ?>&new=1"><i class="fa-solid fa-plus"></i> Add new</a>
<table class="table table-hover bg-white"><tr><th>#</th><th>Name</th><th>Details</th><th></th></tr><?php foreach ($rows as $r): ?><tr><td><?= $r['id'] ?></td><td><?= e($r['title']) ?></td><td class="text-muted small"><?= e($r['sub']) ?></td>
<td class="text-end"><a class="btn btn-sm btn-outline-primary" href="?type=<?= e($type) ?>&id=<?= $r['id'] ?>">Edit</a> <form method="post" class="d-inline" onsubmit="return confirm('Delete this record?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" name="delete" value="<?= $r['id'] ?>">Delete</button></form></td></tr><?php endforeach; ?></table><?php endif;
require __DIR__ . '/../includes/footer.php'; ?>
