<?php
// catalog.php — Каталог для читателей
session_start();
require_once __DIR__ . '/config/database.php';
requireAuth(['chitatel']);

$db = getDB();
$search  = clean($_GET['q']    ?? '');
$janrId  = (int)($_GET['janr'] ?? 0);
$janry   = $db->query("SELECT * FROM JANR ORDER BY nazvanie")->fetchAll();

$sql = "SELECT k.kniga_id, k.nazvanie, k.opisanie, k.god_izdaniya, k.kolichestvo_dostupno,
               CONCAT(a.familiya,' ',a.imya) AS avtor, j.nazvanie AS janr, kt.nazvanie AS kategoriya
        FROM KNIGA k
        JOIN AVTOR a ON k.avtor_id=a.avtor_id
        JOIN JANR j ON k.janr_id=j.janr_id
        JOIN KATEGORIYA kt ON k.kategoriya_id=kt.kategoriya_id
        WHERE 1=1";
$params = [];
if ($search) { $sql .= " AND (k.nazvanie LIKE ? OR a.familiya LIKE ? OR a.imya LIKE ?)"; array_push($params,"%$search%","%$search%","%$search%"); }
if ($janrId) { $sql .= " AND k.janr_id=?"; $params[] = $janrId; }
$sql .= " ORDER BY k.nazvanie";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Каталог — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head><body>
<?php require_once 'includes/sidebar.php'; ?>
<div class="main-content">
  <div class="page-header">
    <div class="page-title"><span class="icon">🔍</span>Grāmatu katalogs</div>
    <a href="my_books.php" class="btn btn-ghost btn-sm">📚 Mani aizdevumi</a>
  </div>
  <form method="GET">
    <div class="search-bar">
      <input type="text" name="q" value="<?= $search ?>" placeholder="🔍 Nosaukums vai autors...">
      <select name="janr">
        <option value="">Visi žanri</option>
        <?php foreach ($janry as $j): ?>
        <option value="<?= $j['janr_id'] ?>" <?= $janrId==$j['janr_id']?'selected':'' ?>><?= clean($j['nazvanie']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary">Meklēt</button>
      <a href="catalog.php" class="btn btn-ghost">Atiestatīt</a>
    </div>
  </form>

  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px">
    <?php foreach ($books as $b):
      $available = (int)$b['kolichestvo_dostupno'];
      $color = $available===0?'var(--danger)':($available<=1?'var(--warning)':'var(--success)');
    ?>
    <div class="glass-card" style="display:flex;flex-direction:column;gap:12px">
      <div style="font-size:40px;text-align:center;padding:12px 0">📖</div>
      <div>
        <h3 style="font-size:15px;margin-bottom:4px"><?= clean($b['nazvanie']) ?></h3>
        <div style="font-size:13px;color:var(--text-secondary)"><?= clean($b['avtor']) ?></div>
        <div style="margin-top:6px;display:flex;gap:6px;flex-wrap:wrap">
          <span class="status-badge status-active" style="font-size:11px"><?= clean($b['janr']) ?></span>
          <span style="font-size:11px;color:var(--text-muted)"><?= $b['god_izdaniya'] ?? '' ?></span>
        </div>
      </div>
      <?php if ($b['opisanie']): ?>
      <p style="font-size:12px;color:var(--text-muted);line-height:1.5"><?= clean(mb_substr($b['opisanie'],0,120)) ?>...</p>
      <?php endif; ?>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-top:auto;padding-top:8px;border-top:1px solid rgba(255,255,255,0.08)">
        <span style="font-size:12px;color:<?= $color ?>">
          <?= $available > 0 ? "Pieejamas: {$available}" : '❌ Nav pieejama' ?>
        </span>
        <?php if ($available > 0): ?>
        <a href="book_reserve.php?id=<?= $b['kniga_id'] ?>" class="btn btn-primary btn-sm">🔖 Rezervēt</a>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php if (empty($books)): ?>
  <div style="text-align:center;padding:80px;color:var(--text-muted)">
    <div style="font-size:48px">📭</div>
    <p style="margin-top:16px">По вашему запросу ничего не atrasts.</p>
  </div>
  <?php endif; ?>
</div>
<script src="assets/js/main.js"></script>
</body></html>
