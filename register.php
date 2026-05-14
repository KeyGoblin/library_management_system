<?php
// register.php — Самостоятельная регистрация читателя
session_start();
require_once __DIR__ . '/config/database.php';

if (isset($_SESSION['user_id'])) { header('Location: dashboard.php'); exit; }

$csrf = generateCSRF();
$msg  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF($_POST['csrf_token'] ?? '')) die('CSRF Error');

    $login    = clean($_POST['login']    ?? '');
    $password = $_POST['password']       ?? '';
    $confirm  = $_POST['confirm']        ?? '';
    $familiya = clean($_POST['familiya'] ?? '');
    $imya     = clean($_POST['imya']     ?? '');
    $pasport  = clean($_POST['pasport']  ?? '');
    $telefon  = clean($_POST['telefon']  ?? '');
    $email    = clean($_POST['email']    ?? '');

    try {
        if (strlen($password) < 6) throw new Exception('Parole должен быть не менее 6 символов.');
        if ($password !== $confirm) throw new Exception('Paroles nesakrīt.');
        if (empty($login) || empty($familiya) || empty($imya) || empty($pasport))
            throw new Exception('Aizpildiet visus obligātos laukus.');

        $db = getDB();
        $stmt = $db->prepare("SELECT COUNT(*) FROM POLZOVATEL WHERE login=?");
        $stmt->execute([$login]);
        if ($stmt->fetchColumn()) throw new Exception("Pieteikumvārds «{$login}» jau ir aizņemts.");

        $stmt = $db->prepare("SELECT COUNT(*) FROM CHITATEL WHERE pasport=?");
        $stmt->execute([$pasport]);
        if ($stmt->fetchColumn()) throw new Exception("Lasītājs с таким паспортом jau ir reģistrēts.");

        $db->beginTransaction();
        $stmt = $db->prepare("INSERT INTO CHITATEL (familiya,imya,pasport,telefon,email) VALUES (?,?,?,?,?)");
        $stmt->execute([$familiya,$imya,$pasport,$telefon,$email]);
        $cid = $db->lastInsertId();

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $db->prepare("INSERT INTO POLZOVATEL (login,parol_hash,rol,chitatel_id) VALUES (?,?,'chitatel',?)");
        $stmt->execute([$login,$hash,$cid]);
        $db->commit();

        header('Location: index.php?registered=1');
        exit;
    } catch(Exception $e) {
        if (isset($db) && $db->inTransaction()) $db->rollBack();
        $msg = "error:" . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ru"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Регистрация — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head><body>
<div class="login-page">
  <div class="login-card" style="max-width:520px">
    <div class="login-logo">📚</div>
    <h1>Lasītāja reģistrācija</h1>
    <p>Izveidojiet kontu, lai piekļūtu bibliotēkas katalogam</p>

    <?php if ($msg): [$type,$text] = explode(':',$msg,2); ?>
    <div class="alert alert-danger"><?= $text ?></div>
    <?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <div class="form-grid form-grid-2" style="margin-bottom:14px">
        <div class="form-group">
          <label>Uzvārds *</label>
          <input type="text" name="familiya" required placeholder="Bērziņš">
        </div>
        <div class="form-group">
          <label>Vārds *</label>
          <input type="text" name="imya" required placeholder="Jānis">
        </div>
      </div>
      <div class="form-group" style="margin-bottom:14px">
        <label>Pases sērija un numurs *</label>
        <input type="text" name="pasport" required placeholder="4501 123456">
      </div>
      <div class="form-grid form-grid-2" style="margin-bottom:14px">
        <div class="form-group">
          <label>Tālrunis</label>
          <input type="tel" name="telefon" placeholder="+371-20-000-000">
        </div>
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" placeholder="epasts@inbox.lv">
        </div>
      </div>
      <hr style="border-color:rgba(255,255,255,0.1);margin:16px 0">
      <div class="form-group" style="margin-bottom:14px">
        <label>Pieteikumvārds *</label>
        <input type="text" name="login" required placeholder="berzins_janis">
      </div>
      <div class="form-grid form-grid-2" style="margin-bottom:14px">
        <div class="form-group">
          <label>Parole * (мин. 6 симв.)</label>
          <input type="password" name="password" required placeholder="••••••">
        </div>
        <div class="form-group">
          <label>Apstipriniet paroli *</label>
          <input type="password" name="confirm" required placeholder="••••••">
        </div>
      </div>
      <button type="submit" class="login-btn">Reģistrētся</button>
    </form>
    <div class="login-meta">
      <a href="index.php">← Atgriezties pie pieteikšanās</a>
    </div>
  </div>
</div>
<script src="assets/js/main.js"></script>
</body></html>
