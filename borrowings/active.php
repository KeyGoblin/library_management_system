<?php
// borrowings/active.php — Visi aktīvie займы
session_start();
require_once __DIR__ . '/../config/database.php';
requireAuth(['administrator','bibliotekar']);

$db = getDB();
$search = clean($_GET['q'] ?? '');
$filter = $_GET['filter'] ?? 'all';

// Автообновление просрочек
$db->query("UPDATE VYDACHA SET status='prosrochena', dni_prosrochki=DATEDIFF(CURDATE(), data_vozvrata_plan) WHERE status='aktivna' AND data_vozvrata_plan < CURDATE()");

$sql = "SELECT v.vydacha_id, k.nazvanie, CONCAT(a.familiya,' ',a.imya) AS avtor,
               CONCAT(c.familiya,' ',c.imya) AS chitatel, c.telefon,
               v.data_vydachi, v.data_vozvrata_plan, v.status, v.dni_prosrochki
        FROM VYDACHA v
        JOIN KNIGA k ON v.kniga_id=k.kniga_id JOIN AVTOR a ON k.avtor_id=a.avtor_id
        JOIN CHITATEL c ON v.chitatel_id=c.chitatel_id
        WHERE v.status IN ('aktivna','prosrochena')";
$params = [];
if ($search) { $sql .= " AND (c.familiya LIKE ? OR k.nazvanie LIKE ?)"; array_push($params,"%$search%","%$search%"); }
if ($filter === 'overdue') $sql .= " AND v.status='prosrochena'";
if ($filter === 'ok')      $sql .= " AND v.status='aktivna'";
$sql .= " ORDER BY v.data_vozvrata_plan ASC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$loans = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Aktīvie aizdevumi — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
</head><body>
<?php require_once '../includes/sidebar.php'; ?>
<div class="main-content">
  <div class="page-header">
    <div class="page-title">
      <span class="icon">📋</span>Aktīvie aizdevumi
      <small style="font-size:14px;font-weight:400;color:var(--text-muted)">(<?= count($loans) ?>)</small>
    </div>
    <div style="display:flex;gap:8px">
      <a href="issue.php" class="btn btn-primary btn-sm">📤 Выдать</a>
      <a href="return.php" class="btn btn-success btn-sm">📥 Atgriešana</a>
    </div>
  </div>
  <form method="GET">
    <div class="search-bar">
      <input type="text" name="q" value="<?= $search ?>" placeholder="🔍 Lasītājs или книга...">
      <select name="filter">
        <option value="all"     <?= $filter==='all'    ?'selected':'' ?>>Visi aktīvie</option>
        <option value="ok"      <?= $filter==='ok'     ?'selected':'' ?>>Laicīgi</option>
        <option value="overdue" <?= $filter==='overdue'?'selected':'' ?>>Kavētie</option>
      </select>
      <button type="submit" class="btn btn-primary">Lietot</button>
      <a href="active.php" class="btn btn-ghost">Atiestatīt</a>
    </div>
  </form>
  <div class="glass-card">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>#</th><th>Grāmata</th><th>Lasītājs</th>
          <th>Izsniegta</th><th>Jāatgriež līdz</th><th>Statuss</th><th>Darbība</th>
        </tr></thead>
        <tbody>
        <?php foreach ($loans as $l):
          $over = (int)$l['dni_prosrochki'];
          $cls  = overdueColor($over);
          $rowCls = $l['status']==='prosrochena' ? 'overdue-row' : '';
        ?>
        <tr class="<?= $rowCls ?>">
          <td style="color:var(--text-muted)">#<?= $l['vydacha_id'] ?></td>
          <td>
            <b><?= clean($l['nazvanie']) ?></b><br>
            <small style="color:var(--text-muted)"><?= clean($l['avtor']) ?></small>
          </td>
          <td>
            <?= clean($l['chitatel']) ?><br>
            <small style="color:var(--text-muted)"><?= clean($l['telefon'] ?? '') ?></small>
          </td>
          <td><?= date('d.m.Y', strtotime($l['data_vydachi'])) ?></td>
          <td style="color:<?= $over>0?'var(--danger)':'var(--text-primary)' ?>">
            <?= date('d.m.Y', strtotime($l['data_vozvrata_plan'])) ?>
            <?= $over>0 ? "<br><small style='color:var(--danger)'>+{$over} d.</small>" : '' ?>
          </td>
          <td>
            <?php if ($l['status']==='prosrochena'): ?>
            <span class="status-badge <?= $cls ?>"><?= $over ?> d.</span>
            <?php else: ?>
            <span class="status-badge status-active">Aktīvs</span>
            <?php endif; ?>
          </td>
          <td><a href="return.php?id=<?= $l['vydacha_id'] ?>" class="btn btn-success btn-sm">📥</a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="../assets/js/main.js"></script>
</body></html>
