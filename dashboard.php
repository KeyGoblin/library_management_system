<?php
// dashboard.php — Informācijas panelis
session_start();
require_once __DIR__ . '/config/database.php';
requireAuth();

$db = getDB();
$role = $_SESSION['role'];

// ── KPI данные ─────────────────────────────────────────────
$kpi = [];
if (in_array($role, ['administrator','bibliotekar'])) {
    $kpi['total_books']    = $db->query("SELECT SUM(kolichestvo_vsego) FROM KNIGA")->fetchColumn();
    $kpi['active_loans']   = $db->query("SELECT COUNT(*) FROM VYDACHA WHERE status='aktivna'")->fetchColumn();
    $kpi['overdue']        = $db->query("SELECT COUNT(*) FROM VYDACHA WHERE status='prosrochena'")->fetchColumn();
    $kpi['total_readers']  = $db->query("SELECT COUNT(*) FROM CHITATEL WHERE status='aktiven'")->fetchColumn();
    $kpi['available_books']= $db->query("SELECT SUM(kolichestvo_dostupno) FROM KNIGA")->fetchColumn();
    $kpi['fines_total']    = $db->query("SELECT COALESCE(SUM(summa),0) FROM SHTRAF WHERE status='aktiven'")->fetchColumn();

    // График: займы по месяцам (последние 6 месяцев)
    $stmt = $db->query("
        SELECT DATE_FORMAT(data_vydachi,'%b %Y') AS mesyats, COUNT(*) AS kol
        FROM VYDACHA
        WHERE data_vydachi >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY YEAR(data_vydachi), MONTH(data_vydachi)
        ORDER BY data_vydachi ASC
    ");
    $months = $stmt->fetchAll();

    // Круговая: популярность жанров
    $stmt2 = $db->query("
        SELECT j.nazvanie, COUNT(*) AS kol
        FROM VYDACHA v
        JOIN KNIGA k ON v.kniga_id = k.kniga_id
        JOIN JANR j ON k.janr_id = j.janr_id
        GROUP BY j.janr_id ORDER BY kol DESC LIMIT 8
    ");
    $genres = $stmt2->fetchAll();

    // Последние займы
    $recentLoans = $db->query("
        SELECT v.vydacha_id, k.nazvanie, CONCAT(c.familiya,' ',c.imya) AS chitatel,
               v.data_vydachi, v.data_vozvrata_plan, v.status, v.dni_prosrochki
        FROM VYDACHA v
        JOIN KNIGA k ON v.kniga_id = k.kniga_id
        JOIN CHITATEL c ON v.chitatel_id = c.chitatel_id
        ORDER BY v.vydacha_id DESC LIMIT 10
    ")->fetchAll();

} elseif ($role === 'chitatel') {
    $cid = $_SESSION['chitatel_id'];
    $kpi['my_active'] = $db->prepare("SELECT COUNT(*) FROM VYDACHA WHERE chitatel_id=? AND status IN ('aktivna','prosrochena')");
    $kpi['my_active']->execute([$cid]);
    $kpi['my_active'] = $kpi['my_active']->fetchColumn();

    $stmt = $db->prepare("SELECT COUNT(*) FROM VYDACHA WHERE chitatel_id=? AND status='prosrochena'");
    $stmt->execute([$cid]);
    $kpi['my_overdue'] = $stmt->fetchColumn();

    $stmt = $db->prepare("SELECT COALESCE(SUM(summa),0) FROM SHTRAF WHERE chitatel_id=? AND status='aktiven'");
    $stmt->execute([$cid]);
    $kpi['my_fines'] = $stmt->fetchColumn();

    $stmt = $db->prepare("
        SELECT v.*, k.nazvanie, CONCAT(a.familiya,' ',a.imya) AS avtor
        FROM VYDACHA v JOIN KNIGA k ON v.kniga_id=k.kniga_id
        JOIN AVTOR a ON k.avtor_id=a.avtor_id
        WHERE v.chitatel_id=? AND v.status IN ('aktivna','prosrochena')
        ORDER BY v.data_vozvrata_plan ASC
    ");
    $stmt->execute([$cid]);
    $myBooks = $stmt->fetchAll();
}

$statusMap = [
    'aktivna'      => ['label'=>'Aktīvs',     'cls'=>'status-active'],
    'vozvrashchena'=> ['label'=>'Atgriezta',  'cls'=>'status-returned'],
    'prosrochena'  => ['label'=>'Kavēta',  'cls'=>'status-danger'],
    'poteryano'    => ['label'=>'Pazaudēta',    'cls'=>'status-blocked'],
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Informācijas panelis — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="assets/css/style.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
<?php require_once 'includes/sidebar.php'; ?>

<div class="main-content">
  <div class="page-header">
    <div class="page-title">
      <span class="icon">🏠</span>
      <?= $role === 'chitatel' ? 'Mans personīgais kabinets' : 'Informācijas panelis' ?>
    </div>
    <div style="font-size:13px;color:var(--text-muted)">
      📅 <?= date('d.m.Y') ?> &nbsp;|&nbsp; <?= $roleName ?? '' ?>
    </div>
  </div>

  <?php if (isset($_GET['denied'])): ?>
  <div class="alert alert-danger">⛔ Piekļuve liegta: nepietiekamas tiesības.</div>
  <?php endif; ?>

  <?php if (in_array($role, ['administrator','bibliotekar'])): ?>
  <!-- KPI-карточки -->
  <div class="kpi-grid">
    <div class="kpi-card blue">
      <div class="label">📖 Kopā grāmatu fondā</div>
      <div class="value"><?= number_format($kpi['total_books']) ?></div>
      <div class="sub">Pieejamas: <?= $kpi['available_books'] ?> eks.</div>
    </div>
    <div class="kpi-card green">
      <div class="label">📤 Aktīvie aizdevumi</div>
      <div class="value"><?= $kpi['active_loans'] ?></div>
      <div class="sub">Grāmatas šobrīd pie lasītājiem</div>
    </div>
    <div class="kpi-card <?= $kpi['overdue'] > 0 ? 'red' : 'green' ?>">
      <div class="label">⏰ Kavējumi</div>
      <div class="value"><?= $kpi['overdue'] ?></div>
      <div class="sub"><?= $kpi['overdue'] > 0 ? 'Prasa uzmanību' : 'Viss kārtībā' ?></div>
    </div>
    <div class="kpi-card blue">
      <div class="label">👥 Aktīvie lasītāji</div>
      <div class="value"><?= $kpi['total_readers'] ?></div>
      <div class="sub">Reģistrēti</div>
    </div>
    <?php if ($role === 'administrator'): ?>
    <div class="kpi-card <?= $kpi['fines_total'] > 0 ? 'yellow' : 'green' ?>">
      <div class="label">💰 Aktīvie sodi</div>
      <div class="value"><?= number_format($kpi['fines_total'], 2) ?> €</div>
      <div class="sub">Jāmaksā</div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Графики -->
  <div class="charts-grid" style="margin-bottom:24px">
    <div class="glass-card">
      <h3 style="margin-bottom:16px;font-size:15px">📊 Aizdevumi pa mēnešiem</h3>
      <div class="chart-wrap">
        <canvas id="barChart"></canvas>
      </div>
    </div>
    <div class="glass-card">
      <h3 style="margin-bottom:16px;font-size:15px">📚 Populārie žanri</h3>
      <div class="chart-wrap">
        <canvas id="pieChart"></canvas>
      </div>
    </div>
  </div>

  <!-- Последние займы -->
  <div class="glass-card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
      <h3 style="font-size:15px">🕐 Pēdējās operācijas</h3>
      <a href="borrowings/active.php" class="btn btn-ghost btn-sm">Visi aizdevumi →</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>#</th><th>Grāmata</th><th>Lasītājs</th>
          <th>Izsniegšanas datums</th><th>Jāatgriež līdz</th><th>Statuss</th>
        </tr></thead>
        <tbody>
        <?php foreach ($recentLoans as $loan):
          $s = $statusMap[$loan['status']] ?? ['label'=>$loan['status'],'cls'=>''];
          $rowCls = $loan['status'] === 'prosrochena' ? 'overdue-row' : '';
        ?>
          <tr class="<?= $rowCls ?>">
            <td style="color:var(--text-muted)">#<?= $loan['vydacha_id'] ?></td>
            <td><b><?= clean($loan['nazvanie']) ?></b></td>
            <td><?= clean($loan['chitatel']) ?></td>
            <td><?= date('d.m.Y', strtotime($loan['data_vydachi'])) ?></td>
            <td><?= date('d.m.Y', strtotime($loan['data_vozvrata_plan'])) ?>
              <?php if ($loan['status'] === 'prosrochena' && $loan['dni_prosrochki'] > 0): ?>
                <small style="color:var(--danger)">(+<?= $loan['dni_prosrochki'] ?> д.)</small>
              <?php endif; ?>
            </td>
            <td><span class="status-badge <?= $s['cls'] ?>"><?= $s['label'] ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php elseif ($role === 'chitatel'): ?>
  <!-- ЧИТАТЕЛЬ: панель -->
  <div class="kpi-grid">
    <div class="kpi-card blue">
      <div class="label">📚 Grāmatas uz rokam</div>
      <div class="value"><?= $kpi['my_active'] ?></div>
      <div class="sub">no <?= MAX_BOOKS_PER_READER ?> iespējamiem</div>
    </div>
    <div class="kpi-card <?= $kpi['my_overdue'] > 0 ? 'red' : 'green' ?>">
      <div class="label">⏰ Kavējumi</div>
      <div class="value"><?= $kpi['my_overdue'] ?></div>
      <div class="sub"><?= $kpi['my_overdue'] > 0 ? 'Atgrieziet drīzāk!' : 'Viss laicīgi' ?></div>
    </div>
    <div class="kpi-card <?= $kpi['my_fines'] > 0 ? 'yellow' : 'green' ?>">
      <div class="label">💰 Sodi</div>
      <div class="value"><?= number_format($kpi['my_fines'], 2) ?> €</div>
      <div class="sub">Jāmaksā</div>
    </div>
  </div>

  <div class="glass-card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
      <h3>📖 Manas pašreizējās grāmatas</h3>
      <a href="catalog.php" class="btn btn-primary btn-sm">+ Ņemt jaunu</a>
    </div>
    <?php if (empty($myBooks)): ?>
      <p style="color:var(--text-muted);text-align:center;padding:40px 0">Jums nav grāmatu uz rokām. <a href="catalog.php">Doties uz katalogu →</a></p>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>Grāmata</th><th>Autors</th>
          <th>Izsniegta</th><th>Jāatgriež līdz</th><th>Statuss</th>
        </tr></thead>
        <tbody>
        <?php foreach ($myBooks as $b):
          $days = overdueDays($b['data_vozvrata_plan']);
          $color = $b['status'] === 'prosrochena' ? 'var(--danger)' : ($days <= 3 ? 'var(--warning)' : 'var(--success)');
        ?>
          <tr>
            <td><b><?= clean($b['nazvanie']) ?></b></td>
            <td><?= clean($b['avtor']) ?></td>
            <td><?= date('d.m.Y', strtotime($b['data_vydachi'])) ?></td>
            <td style="color:<?= $color ?>">
              <?= date('d.m.Y', strtotime($b['data_vozvrata_plan'])) ?>
              <?php if ($days > 0): ?>
                <small>(kavējums: <?= $days ?> d.)</small>
              <?php endif; ?>
            </td>
            <td>
              <span class="status-badge <?= $b['status'] === 'prosrochena' ? 'status-danger' : 'status-active' ?>">
                <?= $b['status'] === 'prosrochena' ? 'Kavēta' : 'Aktīvs' ?>
              </span>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

</div><!-- /main-content -->

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script src="assets/js/main.js"></script>
<?php if (in_array($role, ['administrator','bibliotekar']) && isset($months)): ?>
<script>
initBarChart('barChart',
    <?= json_encode(array_column($months, 'mesyats')) ?>,
    <?= json_encode(array_column($months, 'kol')) ?>
);
initPieChart('pieChart',
    <?= json_encode(array_column($genres, 'nazvanie')) ?>,
    <?= json_encode(array_column($genres, 'kol')) ?>
);
</script>
<?php endif; ?>
</body>
</html>
