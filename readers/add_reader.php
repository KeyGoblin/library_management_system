<?php
// readers/add_reader.php — Регистрация нового читателя
session_start();
require_once __DIR__ . '/../config/database.php';
requireAuth(['administrator','bibliotekar']);

$db = getDB();
$csrf = generateCSRF();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF($_POST['csrf_token'] ?? '')) die('CSRF Error');

    $fields = ['familiya','imya','otchestvo','pasport','telefon','email','adres'];
    $data = [];
    foreach ($fields as $f) $data[$f] = clean($_POST[$f] ?? '');
    $data['data_rozhdeniya'] = $_POST['data_rozhdeniya'] ?? null;

    try {
        // Проверка уникальности паспорта
        $stmt = $db->prepare("SELECT COUNT(*) FROM CHITATEL WHERE pasport=?");
        $stmt->execute([$data['pasport']]);
        if ($stmt->fetchColumn() > 0) throw new Exception("Lasītājs ar pasi «{$data['pasport']}» jau ir reģistrēts.");

        $stmt = $db->prepare("INSERT INTO CHITATEL (familiya,imya,otchestvo,pasport,data_rozhdeniya,telefon,email,adres) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->execute([$data['familiya'],$data['imya'],$data['otchestvo'],$data['pasport'],$data['data_rozhdeniya']??null,$data['telefon'],$data['email'],$data['adres']]);
        $newId = $db->lastInsertId();

        auditLog("Jauns lasītajs ir registrēts: {$data['familiya']} {$data['imya']}, pase {$data['pasport']}");
        header("Location: reader_profile.php?id={$newId}&added=1");
        exit;

    } catch(Exception $e) {
        $msg = "error:" . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ru"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Jauns lasītājs — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
</head><body>
<?php require_once '../includes/sidebar.php'; ?>

<div class="main-content">
  <div class="page-header">
    <div class="page-title"><span class="icon">➕</span>Lasītāja reģistrācija</div>
    <a href="readers.php" class="btn btn-ghost btn-sm">← Atpakaļ</a>
  </div>

  <?php if ($msg): [$type,$text] = explode(':',$msg,2); ?>
  <div class="alert alert-<?= $type==='success'?'success':'danger' ?>"><?= $text ?></div>
  <?php endif; ?>

  <div class="glass-card" style="max-width:700px">
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <div class="form-grid form-grid-3" style="margin-bottom:16px">
        <div class="form-group">
          <label>Uzvārds *</label>
          <input type="text" name="familiya" required placeholder="Bērziņš">
        </div>
        <div class="form-group">
          <label>Vārds *</label>
          <input type="text" name="imya" required placeholder="Jānis">
        </div>
        <div class="form-group">
          <label>Tēvvārds</label>
          <input type="text" name="otchestvo" placeholder="Bērziņš">
        </div>
      </div>
      <div class="form-grid form-grid-2" style="margin-bottom:16px">
        <div class="form-group">
          <label>Pases sērija un numurs *</label>
          <input type="text" name="pasport" required placeholder="4501 123456">
        </div>
        <div class="form-group">
          <label>Dzimšanas datums</label>
          <input type="date" name="data_rozhdeniya">
        </div>
        <div class="form-group">
          <label>Tālrunis</label>
          <input type="tel" name="telefon" placeholder="+371-20-000-000">
        </div>
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" placeholder="epasts@inbox.lv">
        </div>
      </div>
      <div class="form-group" style="margin-bottom:20px">
        <label>Adrese</label>
        <input type="text" name="adres" placeholder="Rīga, Brīvības iela 1, dz. 1">
      </div>
      <div style="display:flex;gap:10px">
        <button type="submit" class="btn btn-primary">✅ Reģistrēt</button>
        <a href="readers.php" class="btn btn-ghost">Atcelt</a>
      </div>
    </form>
  </div>
</div>
<script src="../assets/js/main.js"></script>
</body></html>
