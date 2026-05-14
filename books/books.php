<?php
// books/books.php — Grāmatu katalogs
session_start();
require_once __DIR__ . '/../config/database.php';
requireAuth();

$db = getDB();
$role = $_SESSION['role'];

$search   = clean($_GET['q']    ?? '');
$janrId   = (int)($_GET['janr']  ?? 0);
$katId    = (int)($_GET['kat']   ?? 0);
$avtorId  = (int)($_GET['avtor'] ?? 0);

$sql = "SELECT k.kniga_id, k.nazvanie, k.isbn, k.god_izdaniya, k.kolichestvo_vsego, k.kolichestvo_dostupno,
               CONCAT(a.familiya,' ',a.imya) AS avtor, j.nazvanie AS janr, kt.nazvanie AS kategoriya
        FROM KNIGA k
        JOIN AVTOR a ON k.avtor_id=a.avtor_id
        JOIN JANR j ON k.janr_id=j.janr_id
        JOIN KATEGORIYA kt ON k.kategoriya_id=kt.kategoriya_id
        WHERE 1=1";
$params = [];
if ($search)  { $sql .= " AND (k.nazvanie LIKE ? OR a.familiya LIKE ? OR a.imya LIKE ? OR k.isbn=?)"; array_push($params,"%$search%","%$search%","%$search%",$search); }
if ($janrId)  { $sql .= " AND k.janr_id=?";       $params[] = $janrId; }
if ($katId)   { $sql .= " AND k.kategoriya_id=?"; $params[] = $katId; }
if ($avtorId) { $sql .= " AND k.avtor_id=?";      $params[] = $avtorId; }
$sql .= " ORDER BY k.nazvanie";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$janry   = $db->query("SELECT * FROM JANR ORDER BY nazvanie")->fetchAll();
$kats    = $db->query("SELECT * FROM KATEGORIYA ORDER BY nazvanie")->fetchAll();
$avtory  = $db->query("SELECT avtor_id, CONCAT(familiya,' ',imya) AS fio FROM AVTOR ORDER BY familiya")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Grāmatu katalogs — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
</head><body>
<?php require_once '../includes/sidebar.php'; ?>

<div class="main-content">
  <div class="page-header">
    <div class="page-title"><span class="icon">📖</span>Grāmatu katalogs
      <small style="font-size:14px;font-weight:400;color:var(--text-muted)">(<?= count($books) ?> atrasts)</small>
    </div>
    <?php if (in_array($role, ['administrator','bibliotekar'])): ?>
    <a href="add_book.php" class="btn btn-primary">➕ Pievienot grāmatu</a>
    <?php endif; ?>
  </div>

  <form method="GET">
    <div class="search-bar">
      <input type="text" name="q" value="<?= $search ?>" placeholder="🔍 Nosaukums, autors vai ISBN...">
      <select name="janr">
        <option value="">Visi žanri</option>
        <?php foreach ($janry as $j): ?>
        <option value="<?= $j['janr_id'] ?>" <?= $janrId==$j['janr_id']?'selected':'' ?>><?= clean($j['nazvanie']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="kat">
        <option value="">Visas kategorijas</option>
        <?php foreach ($kats as $k): ?>
        <option value="<?= $k['kategoriya_id'] ?>" <?= $katId==$k['kategoriya_id']?'selected':'' ?>><?= clean($k['nazvanie']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="avtor">
        <option value="">Visi autori</option>
        <?php foreach ($avtory as $a): ?>
        <option value="<?= $a['avtor_id'] ?>" <?= $avtorId==$a['avtor_id']?'selected':'' ?>><?= clean($a['fio']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary">Meklēt</button>
      <a href="books.php" class="btn btn-ghost">Atiestatīt</a>
    </div>
  </form>

  <div class="glass-card">
    <?php if (empty($books)): ?>
    <div style="text-align:center;padding:60px;color:var(--text-muted)">
      <div style="font-size:48px">📭</div>
      <p style="margin-top:12px">Grāmatas nav atrastas.</p>
    </div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>#</th><th>Название</th><th>Autors</th>
          <th>Žanrs</th><th>Gads</th>
          <th>Visiго eks.</th><th>Pieejami</th>
          <?php if (in_array($role, ['administrator','bibliotekar'])): ?><th>Darbības</th><?php endif; ?>
        </tr></thead>
        <tbody id="booksTable">
        <?php foreach ($books as $b):
          $avail = (int)$b['kolichestvo_dostupno'];
          $availColor = $avail === 0 ? 'var(--danger)' : ($avail <= 1 ? 'var(--warning)' : 'var(--success)');
        ?>
        <tr>
          <td style="color:var(--text-muted)">#<?= $b['kniga_id'] ?></td>
          <td>
            <b><?= clean($b['nazvanie']) ?></b><br>
            <small style="color:var(--text-muted)">ISBN: <?= clean($b['isbn'] ?? '—') ?></small>
          </td>
          <td><?= clean($b['avtor']) ?></td>
          <td>
            <span class="status-badge status-active" style="font-size:11px"><?= clean($b['janr']) ?></span><br>
            <small style="color:var(--text-muted)"><?= clean($b['kategoriya']) ?></small>
          </td>
          <td><?= $b['god_izdaniya'] ?? '—' ?></td>
          <td style="text-align:center"><?= $b['kolichestvo_vsego'] ?></td>
          <td style="text-align:center;color:<?= $availColor ?>;font-weight:700">
            <?= $avail ?>
            <?= $avail === 0 ? '<small>(нет)</small>' : '' ?>
          </td>
          <?php if (in_array($role, ['administrator','bibliotekar'])): ?>
          <td>
            <a href="edit_book.php?id=<?= $b['kniga_id'] ?>" class="btn btn-ghost btn-sm">✏️</a>
            <?php if ($avail > 0): ?>
            <a href="../borrowings/issue.php?book=<?= $b['kniga_id'] ?>" class="btn btn-primary btn-sm">📤</a>
            <?php endif; ?>
          </td>
          <?php endif; ?>
          <?php if ($role === 'chitatel' && $avail > 0): ?>
          <td><a href="../book_reserve.php?id=<?= $b['kniga_id'] ?>" class="btn btn-success btn-sm">🔖 Rezervēt</a></td>
          <?php elseif ($role === 'chitatel'): ?>
          <td><span class="status-badge status-blocked" style="font-size:11px">Nav pieejama</span></td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<script src="../assets/js/main.js"></script>
<script>initLiveSearch('q','booksTable');</script>
</body></html>
