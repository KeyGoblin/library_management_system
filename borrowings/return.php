<?php
// borrowings/return.php — Atgriešana книги
session_start();
require_once __DIR__ . '/../config/database.php';
requireAuth(['administrator','bibliotekar']);

$db   = getDB();
$csrf = generateCSRF();
$msg  = '';

// Обработка возврата
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF($_POST['csrf_token'] ?? '')) die('CSRF Error');
    $vydachaId = (int)($_POST['vydacha_id'] ?? 0);

    try {
        $stmt = $db->prepare("SELECT v.*, k.nazvanie, k.kniga_id FROM VYDACHA v JOIN KNIGA k ON v.kniga_id=k.kniga_id WHERE v.vydacha_id=? AND v.status IN ('aktivna','prosrochena')");
        $stmt->execute([$vydachaId]);
        $vydacha = $stmt->fetch();
        if (!$vydacha) throw new Exception('Aizdevums nav atrasts vai jau slēgts.');

        $days = overdueDays($vydacha['data_vozvrata_plan']);
        $fine = $days > 0 ? $days * FINE_PER_DAY : 0;

        $db->beginTransaction();
        $stmt = $db->prepare("UPDATE VYDACHA SET status='vozvrashchena', data_vozvrata_fact=CURDATE(), dni_prosrochki=? WHERE vydacha_id=?");
        $stmt->execute([$days, $vydachaId]);

        $stmt = $db->prepare("UPDATE KNIGA SET kolichestvo_dostupno=kolichestvo_dostupno+1 WHERE kniga_id=?");
        $stmt->execute([$vydacha['kniga_id']]);

        if ($fine > 0) {
            $stmt = $db->prepare("INSERT INTO SHTRAF (vydacha_id, chitatel_id, summa, prichina) VALUES (?,?,?,?)");
            $stmt->execute([$vydachaId, $vydacha['chitatel_id'], $fine, "Kavējums {$days} d. × " . FINE_PER_DAY . " €/день"]);
        }
        $db->commit();

        auditLog("Принят возврат книги '{$vydacha['nazvanie']}', заём #{$vydachaId}" . ($fine > 0 ? ", штраф {$fine} €" : ''));
        $msg = "success:✅ Grāmata «{$vydacha['nazvanie']}» возвращена." . ($fine > 0 ? " Aprēķināts sods: {$fine} €" : '');
    } catch(Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        $msg = "error:❌ " . $e->getMessage();
    }
}

// Aktīvie и просроченные займы
$activeLoans = $db->query("
    SELECT v.vydacha_id, k.nazvanie, CONCAT(c.familiya,' ',c.imya) AS chitatel,
           v.data_vydachi, v.data_vozvrata_plan, v.status,
           DATEDIFF(CURDATE(), v.data_vozvrata_plan) AS days_over
    FROM VYDACHA v JOIN KNIGA k ON v.kniga_id=k.kniga_id JOIN CHITATEL c ON v.chitatel_id=c.chitatel_id
    WHERE v.status IN ('aktivna','prosrochena')
    ORDER BY v.data_vozvrata_plan ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Atgriešana книги — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
</head><body>
<?php require_once '../includes/sidebar.php'; ?>

<div class="main-content">
  <div class="page-header">
    <div class="page-title"><span class="icon">📥</span>Atgriešana книги</div>
    <a href="issue.php" class="btn btn-primary btn-sm">📤 Izsniegt grāmatu</a>
  </div>

  <?php if ($msg): [$type, $text] = explode(':', $msg, 2); ?>
  <div class="alert alert-<?= $type === 'success' ? 'success' : 'danger' ?>"><?= $text ?></div>
  <?php endif; ?>

  <div class="glass-card">
    <h3 style="margin-bottom:16px;font-size:15px">📋 Aktīvie aizdevumi — nospiediet «Pieņemt», lai atgrieztu</h3>
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>#</th><th>Grāmata</th><th>Lasītājs</th>
          <th>Izsniegta</th><th>Jāatgriež līdz</th><th>Sods</th><th>Darbība</th>
        </tr></thead>
        <tbody>
        <?php foreach ($activeLoans as $l):
          $over = (int)$l['days_over'];
          $fine = $over > 0 ? $over * FINE_PER_DAY : 0;
          $rowCls = $l['status'] === 'prosrochena' ? 'overdue-row' : '';
        ?>
        <tr class="<?= $rowCls ?>">
          <td style="color:var(--text-muted)">#<?= $l['vydacha_id'] ?></td>
          <td><b><?= clean($l['nazvanie']) ?></b></td>
          <td><?= clean($l['chitatel']) ?></td>
          <td><?= date('d.m.Y', strtotime($l['data_vydachi'])) ?></td>
          <td style="color:<?= $over > 0 ? 'var(--danger)' : 'var(--success)' ?>">
            <?= date('d.m.Y', strtotime($l['data_vozvrata_plan'])) ?>
            <?= $over > 0 ? "<small>(+{$over} d.)</small>" : '' ?>
          </td>
          <td><?= $fine > 0 ? "<b style='color:var(--warning)'>{$fine} €</b>" : '<span style="color:var(--text-muted)">—</span>' ?></td>
          <td>
            <form method="POST" style="display:inline"
                  onsubmit="return confirm('Apstiprināt grāmatas atgriešanu «<?= clean($l['nazvanie']) ?>»?<?= $fine > 0 ? " Tiks aprēķināts sods {$fine} €." : '' ?>')">
              <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
              <input type="hidden" name="vydacha_id" value="<?= $l['vydacha_id'] ?>">
              <button type="submit" class="btn btn-success btn-sm">📥 Pieņemt</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="../assets/js/main.js"></script>
</body></html>
