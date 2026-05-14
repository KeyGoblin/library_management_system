<?php
// api/overdue_check.php — Cron-скрипт проверки просрочек (запускать ежедневно в 00:05)
// Запуск: php /path/to/library/api/overdue_check.php
// Cron: 5 0 * * * php /var/www/html/library/api/overdue_check.php

//define('RUNNING_AS_CLI', true);
//require_once __DIR__ . '/../config/database.php';

$db = getDB();
$updated = 0;
//$fined   = 0;
//$log = [];

$log[] = date('[Y-m-d H:i:s]') . " Запуск проверки просрочек...";

// 1. Обновить статусы и дни просрочки
$stmt = $db->query("
    UPDATE VYDACHA
    SET status='prosrochena',
        dni_prosrochki=DATEDIFF(CURDATE(), data_vozvrata_plan)
    WHERE status='aktivna' AND data_vozvrata_plan < CURDATE()
");
$updated = $stmt->rowCount();
$log[] = "  Обновлено просроченных займов: {$updated}";

// 2. Начислить штрафы за новые просрочки
$newOverdue = $db->query("
    SELECT v.vydacha_id, v.chitatel_id, v.dni_prosrochki
    FROM VYDACHA v
    WHERE v.status='prosrochena'
      AND NOT EXISTS (SELECT 1 FROM SHTRAF s WHERE s.vydacha_id=v.vydacha_id AND s.status='aktiven')
")->fetchAll();
// test change

foreach ($newOverdue as $loan) {
    $summa = $loan['dni_prosrochki'] * FINE_PER_DAY;
    $stmt = $db->prepare("INSERT INTO SHTRAF (vydacha_id, chitatel_id, summa, prichina) VALUES (?,?,?,?)");
    $stmt->execute([$loan['vydacha_id'], $loan['chitatel_id'], $summa, "Kavējums {$loan['dni_prosrochki']} d. × " . FINE_PER_DAY . " €/день"]);
    $fined++;
}
$log[] = "  Начислено новых штрафов: {$fined}";

// 3. Обновить штрафы по текущим просрочкам
$db->query("
    UPDATE SHTRAF sh
    JOIN VYDACHA v ON sh.vydacha_id=v.vydacha_id
    SET sh.summa = v.dni_prosrochki * " . FINE_PER_DAY . "
    WHERE v.status='prosrochena' AND sh.status='aktiven'
");
$log[] = "  Sodi пересчитаны.";

// 4. Уведомления читателям (упрощённо — запись в таблицу)
$overdueReaders = $db->query("
    SELECT DISTINCT v.chitatel_id, p.polzovatel_id
    FROM VYDACHA v JOIN POLZOVATEL p ON p.chitatel_id=v.chitatel_id
    WHERE v.status='prosrochena'
")->fetchAll();

foreach ($overdueReaders as $r) {
    $stmt = $db->prepare("INSERT INTO UVEDOMLENIYE (polzovatel_id, tip, tekst) VALUES (?, 'prosrochka', ?)");
    $stmt->execute([$r['polzovatel_id'], 'Напоминание: у вас есть просроченные книги. Пожалуйста, верните их в библиотеку.']);
}
$log[] = "  Уведомлений создано: " . count($overdueReaders);

$log[] = date('[Y-m-d H:i:s]') . " Проверка завершена.";
echo implode("\n", $log) . "\n";

// Записать в audit log
$db->prepare("INSERT INTO AUDIT_LOG (login, deystvie, ip_adres) VALUES (?,?,?)")
   ->execute(['cron', "Автопроверка просрочек: обновлено {$updated}, штрафов {$fined}", 'cron']);
