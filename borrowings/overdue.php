<?php
// borrowings/overdue.php — Kavētie aizdevumi
session_start();
require_once __DIR__ . '/../config/database.php';
requireAuth(['administrator','bibliotekar']);

$db = getDB();

// Обновить статусы просрочки
$db->query("UPDATE VYDACHA SET status='prosrochena', dni_prosrochki=DATEDIFF(CURDATE(), data_vozvrata_plan)
            WHERE status='aktivna' AND data_vozvrata_plan < CURDATE()");

$filter = $_GET['filter'] ?? 'all';
$search = clean($_GET['q'] ?? '');

$sql = "SELECT v.vydacha_id, k.nazvanie, CONCAT(a.familiya,' ',a.imya) AS avtor,
               CONCAT(c.familiya,' ',c.imya) AS chitatel_name, c.telefon, c.email,
               v.data_vydachi, v.data_vozvrata_plan, v.dni_prosrochki,
               v.chitatel_id, k.kniga_id,
               COALESCE(sh.summa, v.dni_prosrochki * ?) AS shtraf_summa
        FROM VYDACHA v
        JOIN KNIGA k ON v.kniga_id=k.kniga_id
        JOIN AVTOR a ON k.avtor_id=a.avtor_id
        JOIN CHITATEL c ON v.chitatel_id=c.chitatel_id
        LEFT JOIN SHTRAF sh ON sh.vydacha_id=v.vydacha_id AND sh.status='aktiven'
        WHERE v.status='prosrochena'";

$params = [FINE_PER_DAY];

if (!empty($search)) {
    $sql .= " AND (c.familiya LIKE ? OR c.imya LIKE ? OR k.nazvanie LIKE ?)";
    array_push($params, "%$search%", "%$search%", "%$search%");
}
if ($filter === '30plus') $sql .= " AND v.dni_prosrochki > 30";
if ($filter === 'week')   $sql .= " AND v.dni_prosrochki <= 7";

$sql .= " ORDER BY v.dni_prosrochki DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$loans = $stmt->fetchAll();

$totalFines = array_sum(array_column($loans, 'shtraf_summa'));
?>
<!DOCTYPE html>
<html lang="ru"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kavētie aizdevumi — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
</head><body>
<?php require_once '../includes/sidebar.php'; ?>

<div class="main-content">
  <div class="page-header">
    <div class="page-title">
      <span class="icon">⏰</span>Kavētie aizdevumi
      <?php if (count($loans) > 0): ?>
      <span class="badge" style="position:relative;top:-2px;margin-left:8px"><?= count($loans) ?></span>
      <?php endif; ?>
    </div>
    <div style="display:flex;gap:8px">
      <a href="active.php" class="btn btn-ghost btn-sm">📋 Visi aizdevumi</a>
      <a href="issue.php" class="btn btn-primary btn-sm">📤 Izsniegt grāmatu</a>
    </div>
  </div>

  <!-- Filtrsы -->
  <div class="search-bar">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;width:100%">
      <input type="text" name="q" value="<?= $search ?>" placeholder="🔍 Meklēt pēc lasītāja vai grāmatas...">
      <select name="filter">
        <option value="all"    <?= $filter==='all'    ?'selected':'' ?>>Visi kavējumi</option>
        <option value="week"   <?= $filter==='week'   ?'selected':'' ?>>До 7 dienas</option>
        <option value="30plus" <?= $filter==='30plus' ?'selected':'' ?>>Более 30 dienas</option>
      </select>
      <button type="submit" class="btn btn-primary">Filtrs</button>
      <a href="overdue.php" class="btn btn-ghost">Atiestatīt</a>
    </form>
  </div>

  <!-- Итог штрафов -->
  <?php if (count($loans) > 0): ?>
  <div class="kpi-grid" style="margin-bottom:20px">
    <div class="kpi-card red">
      <div class="label">⏰ Kavētie aizdevumi</div>
      <div class="value"><?= count($loans) ?></div>
    </div>
    <div class="kpi-card yellow">
      <div class="label">💰 Kopējā sodu summa</div>
      <div class="value"><?= number_format($totalFines, 2) ?> €</div>
    </div>
  </div>
  <?php endif; ?>

  <div class="glass-card">
    <?php if (empty($loans)): ?>
    <div style="text-align:center;padding:60px;color:var(--success)">
      <div style="font-size:48px;margin-bottom:12px">✅</div>
      <h3>Kavētie aizdevumi нет!</h3>
      <p style="color:var(--text-muted);margin-top:8px">Visas grāmatas tiek atgrieztas laicīgi.</p>
    </div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>#</th><th>Grāmata</th><th>Lasītājs</th>
          <th>Izsniegšanas datums</th><th>Bija jāatgriež</th>
          <th>Kavējums</th><th>Sods</th><th>Darbības</th>
        </tr></thead>
        <tbody>
        <?php foreach ($loans as $l):
          $days = (int)$l['dni_prosrochki'];
          $cls  = overdueColor($days);
          $rowCls = $days > 30 ? 'overdue-row' : ($days > 7 ? 'warn-row' : '');
        ?>
        <tr class="<?= $rowCls ?>">
          <td style="color:var(--text-muted)">#<?= $l['vydacha_id'] ?></td>
          <td>
            <b><?= clean($l['nazvanie']) ?></b><br>
            <small style="color:var(--text-muted)"><?= clean($l['avtor']) ?></small>
          </td>
          <td>
            <b><?= clean($l['chitatel_name']) ?></b><br>
            <small style="color:var(--text-muted)"><?= clean($l['telefon']) ?></small>
          </td>
          <td><?= date('d.m.Y', strtotime($l['data_vydachi'])) ?></td>
          <td style="color:var(--danger)"><?= date('d.m.Y', strtotime($l['data_vozvrata_plan'])) ?></td>
          <td>
            <span class="status-badge <?= $cls ?>">
              <?= $days ?> d.
            </span>
          </td>
          <td style="color:var(--warning);font-weight:700">
            <?= number_format($l['shtraf_summa'], 2) ?> €
          </td>
          <td>
            <a href="return.php?id=<?= $l['vydacha_id'] ?>" class="btn btn-success btn-sm">📥 Atgriešana</a>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Легенда -->
    <div style="margin-top:16px;display:flex;gap:16px;font-size:12px">
      <span><span class="status-badge status-warning">1–7 d.</span> Agrīns kavējums</span>
      <span><span class="status-badge status-orange">8–30 d.</span> Ievērojams</span>
      <span><span class="status-badge status-danger">>30 d.</span> Kritisks</span>
    </div>
    <?php endif; ?>
  </div>
</div>

<script src="../assets/js/main.js"></script>
</body></html>
