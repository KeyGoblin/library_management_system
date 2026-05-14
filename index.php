<?php
// index.php — Страница входа
session_start();
require_once __DIR__ . '/config/database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$csrf = generateCSRF();
$error = '';
if (isset($_GET['error'])) {
    $msgs = [
        'invalid' => '❌ Nepareizs pieteikumvārds vai parole.',
        'empty'   => '⚠️ Aizpildiet visus laukus.',
        'csrf'    => '⚠️ Drošības kļūda. Atsvaidziniet lapu.',
    ];
    $error = $msgs[$_GET['error']] ?? '';
}
if (isset($_GET['blocked'])) $error = '🔒 IP adrese заблокирован на 15 минут (слишком много попыток входа).';
if (isset($_GET['timeout'])) $error = '⏱️ Sesija beigusies. Piesakieties atkārtoti.';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Вход — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-card">
    <div class="login-logo">📚</div>
    <h1><?= SITE_NAME ?></h1>
    <p>Войдите в систему для работы с библиотечным фондом</p>

    <?php if ($error): ?>
    <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <?php if (isset($_GET['registered'])): ?>
    <div class="alert alert-success">✅ Konts izveidots. Piesakieties ar saviem datiem.</div>
    <?php endif; ?>

    <form action="auth.php" method="POST">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

      <div class="form-group" style="margin-bottom:14px">
        <label>Pieteikumvārds</label>
        <input type="text" name="login" placeholder="Ievadiet pieteikumvārdu" autocomplete="username" required>
      </div>

      <div class="form-group">
        <label>Parole</label>
        <input type="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
      </div>

      <button type="submit" class="login-btn">Pieteikties sistēmā</button>
    </form>

    <div class="login-meta">
      <p>Nav konta? <a href="register.php">Reģistrēties kā lasītājs</a></p>
      <p style="margin-top:10px;font-size:11px">
        Demo: <b>admin</b> / <b>password</b> &nbsp;|&nbsp; <b>bibliotekar</b> / <b>password</b>
      </p>
    </div>
  </div>
</div>
</body>
</html>
