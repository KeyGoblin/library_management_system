<?php
// audit_log.php — Audita žurnāls (только администратор)
session_start();
require_once __DIR__ . '/config/database.php';
requireAuth(['administrator']);

$db = getDB();
$page  = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$offset  = ($page - 1) * $perPage;
$search  = clean($_GET['q'] ?? '');

$sql = "SELECT l.*, p.rol FROM AUDIT_LOG l LEFT JOIN POLZOVATEL p ON l.polzovatel_id=p.polzovatel_id WHERE 1=1";
$params = [];
if ($search) { $sql .= " AND (l.login LIKE ? OR l.deystvie LIKE ? OR l.ip_adres LIKE ?)"; array_push($params,"%$search%","%$search%","%$search%"); }
$total = $db->prepare(str_replace('SELECT l.*, p.rol','SELECT COUNT(*)',$sql));
$total->execute($params);
$totalRows = $total->fetchColumn();
$pages = ceil($totalRows / $perPage);

$sql .= " ORDER BY l.data_vremya DESC LIMIT $perPage OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$rolColors = ['administrator'=>'status-danger','bibliotekar'=>'status-warning','chitatel'=>'status-active'];
?>
<!DOCTYPE html>
<html lang="ru"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Audita žurnāls — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head><body>
<?php require_once 'includes/sidebar.php'; ?>

<div class="main-content">
  <div class="page-header">
    <div class="page-title"><span class="icon">🔒</span>Audita žurnāls</div>
    <div style="font-size:13px;color:var(--text-muted)">Visiго записей: <?= number_format($totalRows) ?></div>
  </div>

  <form method="GET" style="margin-bottom:16px">
    <div class="search-bar">
      <input type="text" name="q" value="<?= $search ?>" placeholder="🔍 Meklēt pēc pieteikumvārda, darbības, IP...">
      <button type="submit" class="btn btn-primary">Meklēt</button>
      <a href="audit_log.php" class="btn btn-ghost">Atiestatīt</a>
    </div>
  </form>

  <div class="glass-card">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>#</th><th>Datums / Laiks</th><th>Pieteikumvārds</th><th>Loma</th><th>Darbība</th><th>IP adrese</th>
        </tr></thead>
        <tbody>
        <?php foreach ($logs as $l): ?>
        <tr>
          <td style="color:var(--text-muted)"><?= $l['log_id'] ?></td>
          <td style="white-space:nowrap;font-size:12px"><?= date('d.m.Y H:i:s', strtotime($l['data_vremya'])) ?></td>
          <td><b><?= clean($l['login'] ?? 'system') ?></b></td>
          <td><span class="status-badge <?= $rolColors[$l['rol'] ?? ''] ?? 'status-blocked' ?>"><?= clean($l['rol'] ?? '—') ?></span></td>
          <td style="max-width:400px;font-size:13px"><?= clean($l['deystvie']) ?></td>
          <td style="font-family:monospace;font-size:12px;color:var(--text-muted)"><?= clean($l['ip_adres'] ?? '—') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Пагинация -->
    <?php if ($pages > 1): ?>
    <div style="display:flex;gap:6px;margin-top:16px;justify-content:center;flex-wrap:wrap">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
      <a href="?page=<?= $i ?>&q=<?= urlencode($search) ?>"
         class="btn btn-sm <?= $i === $page ? 'btn-primary' : 'btn-ghost' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<script src="assets/js/main.js"></script>
</body></html>
