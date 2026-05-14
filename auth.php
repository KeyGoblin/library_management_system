<?php
// auth.php — Контроллер аутентификации
session_start();
require_once __DIR__ . '/config/database.php';

$ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$db = getDB();

// ── Проверка блокировки IP ──────────────────────────────
$stmt = $db->prepare("SELECT COUNT(*) FROM LOGIN_ATTEMPTS WHERE ip_adres = ? AND data_vremya > NOW() - INTERVAL ? MINUTE");
$stmt->execute([$ip, BLOCK_DURATION_MINUTES]);
$attempts = $stmt->fetchColumn();

if ($attempts >= MAX_LOGIN_ATTEMPTS) {
    header('Location: index.php?blocked=1');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// ── CSRF-защита ─────────────────────────────────────────
if (!isset($_POST['csrf_token']) || !validateCSRF($_POST['csrf_token'])) {
    header('Location: index.php?error=csrf');
    exit;
}

$login = clean($_POST['login'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($login) || empty($password)) {
    header('Location: index.php?error=empty');
    exit;
}

// ── Поиск пользователя ──────────────────────────────────
$stmt = $db->prepare("SELECT * FROM POLZOVATEL WHERE login = ? AND status = 'aktiven'");
$stmt->execute([$login]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['parol_hash'])) {
    // Фиксация неудачной попытки
    $stmt = $db->prepare("INSERT INTO LOGIN_ATTEMPTS (login, ip_adres) VALUES (?, ?)");
    $stmt->execute([$login, $ip]);

    auditLog("Неудачная попытка входа: логин '$login'", null);
    header('Location: index.php?error=invalid');
    exit;
}

// ── Создание сессии ─────────────────────────────────────
session_regenerate_id(true);
$_SESSION['user_id']      = $user['polzovatel_id'];
$_SESSION['login']        = $user['login'];
$_SESSION['role']         = $user['rol'];
$_SESSION['chitatel_id']  = $user['chitatel_id'];
$_SESSION['sotrudnik_id'] = $user['sotrudnik_id'];
$_SESSION['last_activity'] = time();
$_SESSION['csrf_token']   = bin2hex(random_bytes(32));

// Обновить время последнего входа
$stmt = $db->prepare("UPDATE POLZOVATEL SET posledny_vkhod = NOW() WHERE polzovatel_id = ?");
$stmt->execute([$user['polzovatel_id']]);

auditLog("Успешный вход в систему");

header('Location: dashboard.php');
exit;
