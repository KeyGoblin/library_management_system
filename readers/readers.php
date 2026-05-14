<?php
// readers/readers.php — Lasītāju bāze
session_start();
require_once __DIR__ . '/../config/database.php';
requireAuth(['administrator','bibliotekar']);

$db = getDB();
$search = clean($_GET['q'] ?? '');
$status = $_GET['status'] ?? 'aktiven';

$sql = "SELECT c.*, p.login,
               (SELECT COUNT(*) FROM VYDACHA v WHERE v.chitatel_id=c.chitatel_id AND v.status IN ('aktivna','prosrochena')) AS active_loans,
               (SELECT COUNT(*) FROM VYDACHA v WHERE v.chitatel_id=c.chitatel_id AND v.status='prosrochena') AS overdue_count,
               (SELECT COALESCE(SUM(sh.summa),0) FROM SHTRAF sh WHERE sh.chitatel_id=c.chitatel_id AND sh.status='aktiven') AS fines
        FROM CHITATEL c
        LEFT JOIN POLZOVATEL p ON p.chitatel_id=c.chitatel_id
        WHERE 1=1";
$params = [];
if ($search) {
    $sql .= " AND (c.familiya LIKE ? OR c.imya LIKE ? OR c.pasport LIKE ? OR c.telefon LIKE ?)";
    array_push($params, "%$search%", "%$search%", "%$search%", "%$search%");
}
if ($status !== 'all') { $sql .= " AND c.status=?"; $params[] = $status; }
$sql .= " ORDER BY c.familiya, c.imya";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$readers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Lasītaji — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
</head><body>
<?php require_once '../includes/sidebar.php'; ?>

<div class="main-content">
  <div class="page-header">
    <div class="page-title">
      <span class="icon">👥</span>Lasītāju bāze
      <small style="font-size:14px;font-weight:400;color:var(--text-muted)">(<?= count($readers) ?>)</small>
    </div>
    <a href="add_reader.php" class="btn btn-primary">➕ Jauns lasītājs</a>
  </div>

  <form method="GET">
    <div class="search-bar">
      <input type="text" name="q" value="<?= $search ?>" placeholder="🔍 Vārds, pase, telefons...">
      <select name="status">
        <option value="aktiven" <?= $status==='aktiven'?'selected':'' ?>>Aktīvie</option>
        <option value="zablokirovan" <?= $status==='zablokirovan'?'selected':'' ?>>Bloķētie</option>
        <option value="all" <?= $status==='all'?'selected':'' ?>>Visi</option>
      </select>
      <button type="submit" class="btn btn-primary">Meklēt</button>
      <a href="readers.php" class="btn btn-ghost">Atiestatīt</a>
    </div>
  </form>

  <div class="glass-card">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>#</th><th>FIO</th><th>Pase</th><th>Tālrunis</th>
          <th>Aizdevumi šobrīd</th><th>Kavējumi</th><th>Sodi</th><th>Statuss</th><th>Darbības</th>
        </tr></thead>
        <tbody>
        <?php foreach ($readers as $r): ?>
        <tr>
          <td style="color:var(--text-muted)">#<?= $r['chitatel_id'] ?></td>
          <td>
            <b><?= clean($r['familiya'] . ' ' . $r['imya']) ?></b>
            <?php if ($r['otchestvo']): ?><br><small><?= clean($r['otchestvo']) ?></small><?php endif; ?>
          </td>
          <td style="font-family:monospace;font-size:12px"><?= clean($r['pasport']) ?></td>
          <td><?= clean($r['telefon'] ?? '—') ?></td>
          <td style="text-align:center">
            <?php if ($r['active_loans'] > 0): ?>
            <b style="color:var(--accent-light)"><?= $r['active_loans'] ?></b>
            <?php else: ?><span style="color:var(--text-muted)">—</span><?php endif; ?>
          </td>
          <td style="text-align:center">
            <?php if ($r['overdue_count'] > 0): ?>
            <b style="color:var(--danger)"><?= $r['overdue_count'] ?></b>
            <?php else: ?><span style="color:var(--success)">—</span><?php endif; ?>
          </td>
          <td>
            <?php if ($r['fines'] > 0): ?>
            <b style="color:var(--warning)"><?= number_format($r['fines'],2) ?> €</b>
            <?php else: ?><span style="color:var(--text-muted)">—</span><?php endif; ?>
          </td>
          <td>
            <span class="status-badge <?= $r['status']==='aktiven' ? 'status-active' : 'status-blocked' ?>">
              <?= $r['status']==='aktiven' ? 'Aktīvs' : 'Bloķēts' ?>
            </span>
          </td>
          <td style="display:flex;gap:4px;flex-wrap:wrap">
            <a href="reader_profile.php?id=<?= $r['chitatel_id'] ?>" class="btn btn-ghost btn-sm">👁 Profils</a>
            <a href="../borrowings/issue.php?reader=<?= $r['chitatel_id'] ?>" class="btn btn-primary btn-sm">📤</a>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="../assets/js/main.js"></script>
</body></html>
