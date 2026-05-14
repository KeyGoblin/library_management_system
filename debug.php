<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once 'config/database.php';
try {
    $db = getDB();
    $r = $db->query("SHOW TABLES")->fetchAll();
    echo "<b> OK:</b><br>";
    foreach($r as $t) echo array_values($t)[0] . "<br>";
} catch(Exception $e) {
    echo "<b>error:</b> " . $e->getMessage();
}