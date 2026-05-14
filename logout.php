<?php
// logout.php
session_start();
require_once __DIR__ . '/config/database.php';
auditLog("Выход no системы");
session_destroy();
header('Location: index.php');
exit;
