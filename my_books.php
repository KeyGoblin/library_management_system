<?php
// my_books.php — Mani aizdevumi (читатель)
session_start();
require_once __DIR__ . '/config/database.php';
requireAuth(['chitatel']);

$db  = getDB();
$cid = $_SESSION['chitatel_id'];

$active = $db->prepare("
    SELECT v.*, k.nazvanie, CONCAT(a.familiya,' ',a.imya) AS avtor, j.nazvanie AS janr
    FROM VYDACHA v JOIN KNIGA k ON v.kniga_id=k.kniga_id
    JOIN AVTOR a ON k.avtor_id=a.avtor_id JOIN JANR j ON k.janr_id=j.janr_id
    WHERE v.chitatel_id=? AND v.status IN ('aktivna','prosrochena')
    ORDER BY v.data_vozvrata_plan
");
$active->execute([$cid]); $active = $active->fetchAll();

$history = $db->prepare("
    SELECT v.*, k.nazvanie, CONCAT(a.familiya,' ',a.imya) AS avtor
    FROM VYDACHA v JOIN KNIGA k ON v.kniga_id=k.kniga_id JOIN AVTOR a ON k.avtor_id=a.avtor_id
    WHERE v.chitatel_id=? AND v.status='vozvrashchena'
    ORDER BY v.vydacha_id DESC LIMIT 20
");
$history->execute([$cid]); $history = $history->fetchAll();

$fines = $db->prepare("SELECT SUM(summa) FROM SHTRAF WHERE chitatel_id=? AND status='aktiven'");
$fines->execute([$cid]); $totalFine = $fines->fetchColumn();
?>
<!DOCTYPE html>
<html lang="ru"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Мои книги — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head><body>
<?php require_once 'includes/sidebar.php'; ?>
<div class="main-content">
  <div class="page-header">
    <div class="page-title"><span class="icon">📚</span>Mani aizdevumi</div>
    <a href="catalog.php" class="btn btn-primary btn-sm">🔍 Meklēt книгу</a>
  </div>

  <?php if ($totalFine > 0): ?>
  <div class="alert alert-danger">⚠️ Jums ir aktīvi sodi summas apmērā <b><?= number_format($totalFine,2) ?> €</b>. Пожалуйста, погасите их при следующем вnoите в библиотеку.</div>
  <?php endif; ?>

  <!-- Текущие книги -->
  <div class="glass-card" style="margin-bottom:20px">
    <h3 style="font-size:15px;margin-bottom:16px">📖 Grāmatas uz rokām (<?= count($active) ?>/<?= MAX_BOOKS_PER_READER ?>)</h3>
    <?php if (empty($active)): ?>
    <div style="text-align:center;padding:40px;color:var(--text-muted)">
      Jums nav grāmatu uz rokām. <a href="catalog.php" style="color:var(--accent-light)">Doties uz katalogu →</a>
    </div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Grāmata</th><th>Autors</th><th>Žanrs</th><th>Ņemta</th><th>Jāatgriež līdz</th><th>Statuss</th></tr></thead>
        <tbody>
        <?php foreach ($active as $b):
          $days = overdueDays($b['data_vozvrata_plan']);
          $daysLeft = (int)floor((strtotime($b['data_vozvrata_plan']) - time()) / 86400);
        ?>
        <tr class="<?= $b['status']==='prosrochena'?'overdue-row':'' ?>">
          <td><b><?= clean($b['nazvanie']) ?></b></td>
          <td><?= clean($b['avtor']) ?></td>
          <td><?= clean($b['janr']) ?></td>
          <td><?= date('d.m.Y', strtotime($b['data_vydachi'])) ?></td>
          <td>
            <?php if ($days > 0): ?>
            <span style="color:var(--danger)">⚠️ Kavēti <?= $days ?> d.</span>
            <?php elseif ($daysLeft <= 3): ?>
            <span style="color:var(--warning)">⏰ <?= date('d.m.Y', strtotime($b['data_vozvrata_plan'])) ?> (atlikušas <?= $daysLeft ?> d.)</span>
            <?php else: ?>
            <span style="color:var(--success)"><?= date('d.m.Y', strtotime($b['data_vozvrata_plan'])) ?></span>
            <?php endif; ?>
          </td>
          <td>
            <span class="status-badge <?= $b['status']==='prosrochena'?'status-danger':'status-active' ?>">
              <?= $b['status']==='prosrochena' ? 'Kavēta' : 'Aktīvs' ?>
            </span>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- История -->
  <?php if (!empty($history)): ?>
  <div class="glass-card">
    <h3 style="font-size:15px;margin-bottom:16px">📋 Atgriezto grāmatu vēsture</h3>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Grāmata</th><th>Autors</th><th>Ņemta</th><th>Atgriezta</th></tr></thead>
        <tbody>
        <?php foreach ($history as $h): ?>
        <tr>
          <td><?= clean($h['nazvanie']) ?></td>
          <td style="color:var(--text-muted)"><?= clean($h['avtor']) ?></td>
          <td><?= date('d.m.Y', strtotime($h['data_vydachi'])) ?></td>
          <td style="color:var(--success)"><?= $h['data_vozvrata_fact'] ? date('d.m.Y', strtotime($h['data_vozvrata_fact'])) : '—' ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>
</div>
<script src="assets/js/main.js"></script>
</body></html>
