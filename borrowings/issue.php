<?php
// borrowings/issue.php — Grāmatas izsniegšana lasītājam
session_start();
require_once __DIR__ . '/../config/database.php';
requireAuth(['administrator','bibliotekar']);

$db   = getDB();
$csrf = generateCSRF();
$msg  = '';

// ── Обработка формы ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF($_POST['csrf_token'] ?? '')) die('CSRF Error');

    $kniga_id   = (int)($_POST['kniga_id'] ?? 0);
    $chitatel_id= (int)($_POST['chitatel_id'] ?? 0);
    $plan_date  = $_POST['data_vozvrata_plan'] ?? date('Y-m-d', strtotime('+14 days'));

    try {
        // Проверка доступных экземпляров
        $stmt = $db->prepare("SELECT kolichestvo_dostupno, nazvanie FROM KNIGA WHERE kniga_id=?");
        $stmt->execute([$kniga_id]);
        $book = $stmt->fetch();
        if (!$book || $book['kolichestvo_dostupno'] <= 0) throw new Exception('Nav pieejamu eksemplāru.');

        // Проверка лимита займов читателя
        $stmt = $db->prepare("SELECT COUNT(*) FROM VYDACHA WHERE chitatel_id=? AND status IN ('aktivna','prosrochena')");
        $stmt->execute([$chitatel_id]);
        if ($stmt->fetchColumn() >= MAX_BOOKS_PER_READER) throw new Exception("Lasītājs jau ir paņēmis maksimāli (" . MAX_BOOKS_PER_READER . ") grāmatas.");

        // Проверка критической просрочки
        $stmt = $db->prepare("SELECT MAX(DATEDIFF(CURDATE(), data_vozvrata_plan)) FROM VYDACHA WHERE chitatel_id=? AND status='prosrochena'");
        $stmt->execute([$chitatel_id]);
        $maxOver = (int)$stmt->fetchColumn();
        if ($maxOver > 30) throw new Exception("Izsniegšana bloķēta: kritisks kavējums ({$maxOver} dienas). Сначала верните просроченные книги.");

        // Выдача
        $db->beginTransaction();
        $stmt = $db->prepare("INSERT INTO VYDACHA (kniga_id, chitatel_id, sotrudnik_id, data_vydachi, data_vozvrata_plan) VALUES (?,?,?,CURDATE(),?)");
        $stmt->execute([$kniga_id, $chitatel_id, $_SESSION['sotrudnik_id'], $plan_date]);

        $stmt = $db->prepare("UPDATE KNIGA SET kolichestvo_dostupno = kolichestvo_dostupno - 1 WHERE kniga_id=?");
        $stmt->execute([$kniga_id]);
        $db->commit();

        auditLog("Izsniegta книга ID:{$kniga_id} читателю ID:{$chitatel_id}, возврат до {$plan_date}");
        $msg = "success:✅ Grāmata «{$book['nazvanie']}» успешно выдана. Срок возврата: " . date('d.m.Y', strtotime($plan_date));

    } catch(Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        $msg = "error:❌ " . $e->getMessage();
    }
}

// Список читателей и книг для формы
$readers = $db->query("SELECT chitatel_id, CONCAT(familiya,' ',imya,' ',COALESCE(otchestvo,'')) AS fio FROM CHITATEL WHERE status='aktiven' ORDER BY familiya")->fetchAll();
$books   = $db->query("SELECT kniga_id, nazvanie, kolichestvo_dostupno, CONCAT(a.familiya,' ',a.imya) AS avtor FROM KNIGA k JOIN AVTOR a ON k.avtor_id=a.avtor_id WHERE k.kolichestvo_dostupno > 0 ORDER BY k.nazvanie")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Выдача книги — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
</head><body>
<?php require_once '../includes/sidebar.php'; ?>

<div class="main-content">
  <div class="page-header">
    <div class="page-title"><span class="icon">📤</span>Grāmatas izsniegšana lasītājam</div>
    <a href="active.php" class="btn btn-ghost btn-sm">← Aktīvie aizdevumi</a>
  </div>

  <?php if ($msg): [$type, $text] = explode(':', $msg, 2); ?>
  <div class="alert alert-<?= $type === 'success' ? 'success' : 'danger' ?>"><?= $text ?></div>
  <?php endif; ?>

  <div class="glass-card" style="max-width:640px">
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <div class="form-grid form-grid-2">

        <div class="form-group">
          <label>Lasītājs *</label>
          <select name="chitatel_id" required>
            <option value="">— Izvēlieties lasītāju —</option>
            <?php foreach ($readers as $r): ?>
            <option value="<?= $r['chitatel_id'] ?>"><?= clean($r['fio']) ?> (#<?= $r['chitatel_id'] ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label>Grāmata *</label>
          <select name="kniga_id" required onchange="updateBookInfo(this)">
            <option value="">— Izvēlieties grāmatu —</option>
            <?php foreach ($books as $b): ?>
            <option value="<?= $b['kniga_id'] ?>"
                    data-available="<?= $b['kolichestvo_dostupno'] ?>"
                    data-author="<?= clean($b['avtor']) ?>">
              <?= clean($b['nazvanie']) ?> (pieejami: <?= $b['kolichestvo_dostupno'] ?>)
            </option>
            <?php endforeach; ?>
          </select>
        </div>

      </div>

      <div id="book-info" style="margin:10px 0;font-size:13px;color:var(--text-secondary);min-height:20px"></div>

      <div class="form-group" style="margin-top:12px">
        <label>Atgriešanas datums (по умолчанию +<?= LOAN_DAYS_DEFAULT ?> dienas)</label>
        <input type="date" name="data_vozvrata_plan"
               value="<?= date('Y-m-d', strtotime('+' . LOAN_DAYS_DEFAULT . ' days')) ?>"
               min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
      </div>

      <div style="margin-top:20px;display:flex;gap:10px">
        <button type="submit" class="btn btn-primary" id="issue-btn">📤 Noformēt izsniegšanu</button>
        <a href="active.php" class="btn btn-ghost">Atcelt</a>
      </div>
    </form>
  </div>

  <div class="glass-card" style="margin-top:20px;max-width:640px">
    <h3 style="margin-bottom:12px;font-size:14px;color:var(--text-secondary)">ℹ️ Izsniegšanas noteikumi</h3>
    <ul style="font-size:13px;color:var(--text-secondary);padding-left:20px;line-height:2">
      <li>Maksimāli <?= MAX_BOOKS_PER_READER ?> grāmatas vienam lasītājam vienlaicīgi</li>
      <li>Standarta aizdevuma termiņš: <?= LOAN_DAYS_DEFAULT ?> dienas</li>
      <li>При просрочке более 30 dienas — выдача заблокирована</li>
      <li>Sods par kavējumu: <?= FINE_PER_DAY ?> € dienā</li>
    </ul>
  </div>
</div>

<script src="../assets/js/main.js"></script>
</body></html>
