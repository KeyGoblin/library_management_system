<?php
// readers/reader_profile.php — Profils читателя
session_start();
require_once __DIR__ . '/../config/database.php';
requireAuth(['administrator','bibliotekar']);

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$reader = $db->prepare("SELECT * FROM CHITATEL WHERE chitatel_id=?");
$reader->execute([$id]);
$reader = $reader->fetch();
if (!$reader) { header('Location: readers.php'); exit; }

$history = $db->prepare("
    SELECT v.vydacha_id, k.nazvanie, CONCAT(a.familiya,' ',a.imya) AS avtor,
           j.nazvanie AS janr, v.data_vydachi, v.data_vozvrata_plan,
           v.data_vozvrata_fact, v.status, v.dni_prosrochki,
           COALESCE(sh.summa,0) AS shtraf
    FROM VYDACHA v
    JOIN KNIGA k ON v.kniga_id=k.kniga_id
    JOIN AVTOR a ON k.avtor_id=a.avtor_id
    JOIN JANR j ON k.janr_id=j.janr_id
    LEFT JOIN SHTRAF sh ON sh.vydacha_id=v.vydacha_id
    WHERE v.chitatel_id=? ORDER BY v.vydacha_id DESC
");
$history->execute([$id]);
$history = $history->fetchAll();

$active   = array_filter($history, fn($r) => in_array($r['status'],['aktivna','prosrochena']));
$returned = array_filter($history, fn($r) => $r['status']==='vozvrashchena');
$totalFine = array_sum(array_column($history, 'shtraf'));

$statusMap = [
    'aktivna'=>['label'=>'Aktīvs','cls'=>'status-active'],
    'vozvrashchena'=>['label'=>'Atgriezta','cls'=>'status-returned'],
    'prosrochena'=>['label'=>'Kavēta','cls'=>'status-danger'],
];
?>
<!DOCTYPE html>
<html lang="ru"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= clean($reader['familiya'].' '.$reader['imya']) ?> — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
</head><body>
<?php require_once '../includes/sidebar.php'; ?>

<div class="main-content">
  <div class="page-header">
    <div class="page-title"><span class="icon">👤</span>lasītaja profils</div>
    <div style="display:flex;gap:8px">
      <a href="readers.php" class="btn btn-ghost btn-sm">← Visi lasītaji</a>
      <a href="../borrowings/issue.php?reader=<?= $id ?>" class="btn btn-primary btn-sm">📤 Izsniegt grāmatu</a>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 2fr;gap:20px;margin-bottom:20px">
    <!-- Карточка читателя -->
    <div class="glass-card">
      <div style="text-align:center;margin-bottom:20px">
        <div style="width:72px;height:72px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-size:24px;font-weight:700;margin:0 auto 12px">
          <?= mb_strtoupper(mb_substr($reader['familiya'],0,1) . mb_substr($reader['imya'],0,1)) ?>
        </div>
        <h2 style="font-size:18px"><?= clean($reader['familiya'].' '.$reader['imya']) ?></h2>
        <p style="color:var(--text-muted);font-size:13px"><?= clean($reader['otchestvo'] ?? '') ?></p>
        <span class="status-badge <?= $reader['status']==='aktiven'?'status-active':'status-blocked' ?>" style="margin-top:8px;display:inline-block">
          <?= $reader['status']==='aktiven' ? '✓ Aktīvs' : '✗ Bloķēts' ?>
        </span>
      </div>

      <div style="display:flex;flex-direction:column;gap:10px;font-size:13px">
        <div><span style="color:var(--text-muted)">📋 Pase:</span><br><b><?= clean($reader['pasport']) ?></b></div>
        <?php if ($reader['data_rozhdeniya']): ?>
        <div><span style="color:var(--text-muted)">🎂 Dzimšanas datums:</span><br><b><?= date('d.m.Y', strtotime($reader['data_rozhdeniya'])) ?></b></div>
        <?php endif; ?>
        <?php if ($reader['telefon']): ?>
        <div><span style="color:var(--text-muted)">📞 Telefons:</span><br><b><?= clean($reader['telefon']) ?></b></div>
        <?php endif; ?>
        <?php if ($reader['email']): ?>
        <div><span style="color:var(--text-muted)">✉️ E-pasts:</span><br><b><?= clean($reader['email']) ?></b></div>
        <?php endif; ?>
        <?php if ($reader['adres']): ?>
        <div><span style="color:var(--text-muted)">📍 Adrese:</span><br><b><?= clean($reader['adres']) ?></b></div>
        <?php endif; ?>
        <div><span style="color:var(--text-muted)">📅 Bibliotēkā kopš:</span><br>
          <b><?= date('d.m.Y', strtotime($reader['data_registratsii'])) ?></b></div>
      </div>
    </div>

    <!-- Статистика читателя -->
    <div>
      <div class="kpi-grid" style="margin-bottom:16px">
        <div class="kpi-card blue">
          <div class="label">📚 Aizdevumi kopā</div>
          <div class="value"><?= count($history) ?></div>
        </div>
        <div class="kpi-card <?= count($active)>0?'green':'blue' ?>">
          <div class="label">📤 Uz rokām</div>
          <div class="value"><?= count($active) ?></div>
        </div>
        <div class="kpi-card <?= $totalFine>0?'yellow':'green' ?>">
          <div class="label">💰 Sods</div>
          <div class="value"><?= number_format($totalFine, 2) ?> €</div>
        </div>
      </div>

      <!-- Текущие книги -->
      <?php if (!empty($active)): ?>
      <div class="glass-card" style="margin-bottom:16px">
        <h3 style="font-size:14px;margin-bottom:12px;color:var(--accent-light)">📖 Grāmatas uz rokām</h3>
        <?php foreach ($active as $b):
          $days = overdueDays($b['data_vozvrata_plan']);
        ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid rgba(255,255,255,0.05);font-size:13px">
          <div>
            <b><?= clean($b['nazvanie']) ?></b><br>
            <small style="color:var(--text-muted)"><?= clean($b['avtor']) ?></small>
          </div>
          <div style="text-align:right">
            <span style="color:<?= $days>0?'var(--danger)':'var(--success)' ?>">
              <?= $days > 0 ? "Kavējums: {$days} d." : 'Līdz: '.date('d.m.Y', strtotime($b['data_vozvrata_plan'])) ?>
            </span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Полная история -->
  <div class="glass-card">
    <h3 style="font-size:15px;margin-bottom:16px">📋 Aizdevumu vēsture (<?= count($history) ?>)</h3>
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>#</th><th>Grāmata</th><th>Žanrs</th>
          <th>Ņemta</th><th>Jāatgriež</th><th>Atgriezta</th>
          <th>Kavējums</th><th>Sods</th><th>Statuss</th>
        </tr></thead>
        <tbody>
        <?php foreach ($history as $h):
          $s = $statusMap[$h['status']] ?? ['label'=>$h['status'],'cls'=>''];
        ?>
        <tr class="<?= $h['status']==='prosrochena'?'overdue-row':'' ?>">
          <td style="color:var(--text-muted)">#<?= $h['vydacha_id'] ?></td>
          <td>
            <b><?= clean($h['nazvanie']) ?></b><br>
            <small style="color:var(--text-muted)"><?= clean($h['avtor']) ?></small>
          </td>
          <td><?= clean($h['janr']) ?></td>
          <td><?= date('d.m.Y', strtotime($h['data_vydachi'])) ?></td>
          <td><?= date('d.m.Y', strtotime($h['data_vozvrata_plan'])) ?></td>
          <td><?= $h['data_vozvrata_fact'] ? date('d.m.Y', strtotime($h['data_vozvrata_fact'])) : '—' ?></td>
          <td>
            <?php if ($h['dni_prosrochki'] > 0): ?>
            <b style="color:var(--danger)"><?= $h['dni_prosrochki'] ?> d.</b>
            <?php else: ?><span style="color:var(--success)">—</span><?php endif; ?>
          </td>
          <td>
            <?php if ($h['shtraf'] > 0): ?>
            <b style="color:var(--warning)"><?= number_format($h['shtraf'],2) ?> €</b>
            <?php else: ?><span style="color:var(--text-muted)">—</span><?php endif; ?>
          </td>
          <td><span class="status-badge <?= $s['cls'] ?>"><?= $s['label'] ?></span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="../assets/js/main.js"></script>
</body></html>
