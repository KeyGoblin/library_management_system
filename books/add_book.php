<?php
// books/add_book.php — Jaunas grāmatas pievienošana
session_start();
require_once __DIR__ . '/../config/database.php';
requireAuth(['administrator','bibliotekar']);

$db = getDB();
$csrf = generateCSRF();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF($_POST['csrf_token'] ?? '')) die('CSRF Error');

    $nazvanie    = clean($_POST['nazvanie']    ?? '');
    $avtor_id    = (int)($_POST['avtor_id']    ?? 0);
    $janr_id     = (int)($_POST['janr_id']     ?? 0);
    $kat_id      = (int)($_POST['kategoriya_id'] ?? 0);
    $isbn        = clean($_POST['isbn']        ?? '');
    $god         = (int)($_POST['god_izdaniya'] ?? 0);
    $izdatelstvo = clean($_POST['izdatelstvo'] ?? '');
    $kolichestvo = max(1,(int)($_POST['kolichestvo'] ?? 1));
    $opisanie    = clean($_POST['opisanie']    ?? '');

    try {
        if (empty($nazvanie) || !$avtor_id || !$janr_id || !$kat_id) throw new Exception('Aizpildiet visus obligātos laukus.');
        if ($isbn) {
            $st = $db->prepare("SELECT COUNT(*) FROM KNIGA WHERE isbn=?");
            $st->execute([$isbn]);
            if ($st->fetchColumn()) throw new Exception("Grāmata с ISBN «{$isbn}» jau ir katalogā.");
        }

        $stmt = $db->prepare("INSERT INTO KNIGA (nazvanie,avtor_id,janr_id,kategoriya_id,isbn,god_izdaniya,izdatelstvo,kolichestvo_vsego,kolichestvo_dostupno,opisanie) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$nazvanie,$avtor_id,$janr_id,$kat_id,$isbn?:null,$god?:null,$izdatelstvo,$kolichestvo,$kolichestvo,$opisanie]);
        $newId = $db->lastInsertId();

        auditLog("Добавлена книга: «{$nazvanie}» (ID:{$newId}), {$kolichestvo} eks.");
        header("Location: books.php?added=1");
        exit;
    } catch(Exception $e) {
        $msg = "error:" . $e->getMessage();
    }
}

$avtory = $db->query("SELECT avtor_id, CONCAT(familiya,' ',imya) AS fio FROM AVTOR ORDER BY familiya")->fetchAll();
$janry  = $db->query("SELECT * FROM JANR ORDER BY nazvanie")->fetchAll();
$kats   = $db->query("SELECT * FROM KATEGORIYA ORDER BY nazvanie")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pievienot grāmatu — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
</head><body>
<?php require_once '../includes/sidebar.php'; ?>
<div class="main-content">
  <div class="page-header">
    <div class="page-title"><span class="icon">➕</span>Pievienot grāmatu</div>
    <a href="books.php" class="btn btn-ghost btn-sm">← Katalogs</a>
  </div>
  <?php if ($msg): [$type,$text] = explode(':',$msg,2); ?>
  <div class="alert alert-<?= $type==='success'?'success':'danger' ?>"><?= $text ?></div>
  <?php endif; ?>
  <div class="glass-card" style="max-width:720px">
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <div class="form-group" style="margin-bottom:16px">
        <label>Grāmatas nosaukums *</label>
        <input type="text" name="nazvanie" required placeholder="Karš un miers">
      </div>
      <div class="form-grid form-grid-2" style="margin-bottom:16px">
        <div class="form-group">
          <label>Autors *</label>
          <select name="avtor_id" required>
            <option value="">— Izvēlieties autoru —</option>
            <?php foreach ($avtory as $a): ?>
            <option value="<?= $a['avtor_id'] ?>"><?= clean($a['fio']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Žanrs *</label>
          <select name="janr_id" required>
            <option value="">— Izvēlieties žanru —</option>
            <?php foreach ($janry as $j): ?>
            <option value="<?= $j['janr_id'] ?>"><?= clean($j['nazvanie']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Kategorija *</label>
          <select name="kategoriya_id" required>
            <option value="">— Kategorija —</option>
            <?php foreach ($kats as $k): ?>
            <option value="<?= $k['kategoriya_id'] ?>"><?= clean($k['nazvanie']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>ISBN</label>
          <input type="text" name="isbn" placeholder="978-5-17-012345-0">
        </div>
        <div class="form-group">
          <label>Gads noдания</label>
          <input type="number" name="god_izdaniya" min="1000" max="<?= date('Y') ?>" placeholder="<?= date('Y') ?>">
        </div>
        <div class="form-group">
          <label>Izdevniecība</label>
          <input type="text" name="izdatelstvo" placeholder="Zvaigzne ABC, Dienas Grāmata...">
        </div>
        <div class="form-group">
          <label>Eksemplāru skaits *</label>
          <input type="number" name="kolichestvo" value="1" min="1" max="999" required>
        </div>
      </div>
      <div class="form-group" style="margin-bottom:20px">
        <label>Apraksts / Anotācija</label>
        <textarea name="opisanie" placeholder="Īss grāmatas apraksts..."></textarea>
      </div>
      <div style="display:flex;gap:10px">
        <button type="submit" class="btn btn-primary">📖 Pievienot katalogam</button>
        <a href="books.php" class="btn btn-ghost">Atcelt</a>
      </div>
    </form>
  </div>
</div>
<script src="../assets/js/main.js"></script>
</body></html>
