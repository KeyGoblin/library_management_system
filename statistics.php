<?php
// statistics.php — Analītika un statistika
session_start();
require_once __DIR__ . '/config/database.php';
requireAuth(['administrator','bibliotekar']);

$db = getDB();

// Топ-10 книг по выдачам
$top10 = $db->query("
    SELECT k.nazvanie, CONCAT(a.familiya,' ',a.imya) AS avtor, COUNT(*) AS vyd
    FROM VYDACHA v JOIN KNIGA k ON v.kniga_id=k.kniga_id JOIN AVTOR a ON k.avtor_id=a.avtor_id
    GROUP BY v.kniga_id ORDER BY vyd DESC LIMIT 10
")->fetchAll();

// Aizdevumi pa mēnešiem (12 мес.)
$byMonth = $db->query("
    SELECT DATE_FORMAT(data_vydachi,'%b %Y') AS m, COUNT(*) AS c
    FROM VYDACHA WHERE data_vydachi >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY YEAR(data_vydachi),MONTH(data_vydachi) ORDER BY data_vydachi
")->fetchAll();

// По жанрам
$byGenre = $db->query("
    SELECT j.nazvanie, COUNT(*) AS c
    FROM VYDACHA v JOIN KNIGA k ON v.kniga_id=k.kniga_id JOIN JANR j ON k.janr_id=j.janr_id
    GROUP BY j.janr_id ORDER BY c DESC
")->fetchAll();

// Общая сводка
$summary = $db->query("
    SELECT
        (SELECT COUNT(*) FROM KNIGA) AS knig,
        (SELECT SUM(kolichestvo_vsego) FROM KNIGA) AS ekz_vsego,
        (SELECT SUM(kolichestvo_dostupno) FROM KNIGA) AS ekz_dostupno,
        (SELECT COUNT(*) FROM CHITATEL WHERE status='aktiven') AS chitatelej,
        (SELECT COUNT(*) FROM VYDACHA) AS vydach_vsego,
        (SELECT COUNT(*) FROM VYDACHA WHERE status='aktivna') AS aktivnykh,
        (SELECT COUNT(*) FROM VYDACHA WHERE status='prosrochena') AS prosrocheno,
        (SELECT COALESCE(SUM(summa),0) FROM SHTRAF WHERE status='aktiven') AS shtrafy
")->fetch();
?>
<!DOCTYPE html>
<html lang="ru"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Статистика — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head><body>
<?php require_once 'includes/sidebar.php'; ?>

<div class="main-content">
  <div class="page-header">
    <div class="page-title"><span class="icon">📊</span>Analītika un statistika</div>
    <a href="export.php?type=stats" class="btn btn-ghost btn-sm">⬇️ Eksportēt CSV</a>
  </div>

  <!-- Сводка KPI -->
  <div class="kpi-grid" style="margin-bottom:24px">
    <div class="kpi-card blue">
      <div class="label">📚 Unikāli nosaukumi</div>
      <div class="value"><?= $summary['knig'] ?></div>
      <div class="sub">Eksemplāri kopā: <?= $summary['ekz_vsego'] ?></div>
    </div>
    <div class="kpi-card green">
      <div class="label">📤 Aizdevumi kopā</div>
      <div class="value"><?= $summary['vydach_vsego'] ?></div>
      <div class="sub">Aktīvi šobrīd: <?= $summary['aktivnykh'] ?></div>
    </div>
    <div class="kpi-card <?= $summary['prosrocheno'] > 0 ? 'red' : 'green' ?>">
      <div class="label">⏰ Kavēti</div>
      <div class="value"><?= $summary['prosrocheno'] ?></div>
    </div>
    <div class="kpi-card blue">
      <div class="label">👥 Lasītāji</div>
      <div class="value"><?= $summary['chitatelej'] ?></div>
    </div>
    <div class="kpi-card yellow">
      <div class="label">💰 Sodi к оплате</div>
      <div class="value"><?= number_format($summary['shtrafy'], 2) ?> €</div>
    </div>
  </div>

  <!-- Графики -->
  <div class="charts-grid" style="margin-bottom:24px">
    <div class="glass-card">
      <h3 style="margin-bottom:16px;font-size:15px">📈 Aizdevumi pa mēnešiem (12 мес.)</h3>
      <div class="chart-wrap"><canvas id="monthChart"></canvas></div>
    </div>
    <div class="glass-card">
      <h3 style="margin-bottom:16px;font-size:15px">📚 Žanru popularitāte</h3>
      <div class="chart-wrap"><canvas id="genreChart"></canvas></div>
    </div>
  </div>

  <!-- Топ книг -->
  <div class="glass-card">
    <h3 style="margin-bottom:16px;font-size:15px">🏆 Top-10 populārākās grāmatas</h3>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Vieta</th><th>Название</th><th>Autors</th><th>Izsniegts reizes</th></tr></thead>
        <tbody>
        <?php foreach ($top10 as $i => $b): ?>
        <tr>
          <td style="font-weight:700;color:<?= $i < 3 ? 'var(--warning)' : 'var(--text-muted)' ?>">
            <?= ['🥇','🥈','🥉'][$i] ?? '#'.($i+1) ?>
          </td>
          <td><b><?= clean($b['nazvanie']) ?></b></td>
          <td><?= clean($b['avtor']) ?></td>
          <td>
            <div style="display:flex;align-items:center;gap:8px">
              <div style="height:6px;background:var(--accent);border-radius:3px;width:<?= min(($b['vyd'] / max(array_column($top10,'vyd'))) * 120, 120) ?>px"></div>
              <b><?= $b['vyd'] ?></b>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script src="assets/js/main.js"></script>
<script>
initBarChart('monthChart', <?= json_encode(array_column($byMonth,'m')) ?>, <?= json_encode(array_column($byMonth,'c')) ?>, 'Aizdevumi');
initPieChart('genreChart', <?= json_encode(array_column($byGenre,'nazvanie')) ?>, <?= json_encode(array_column($byGenre,'c')) ?>);
</script>
</body></html>
