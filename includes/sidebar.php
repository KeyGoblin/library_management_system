<?php
// includes/sidebar.php — Navigācijas sānjosla
$role       = $_SESSION['role'] ?? '';
$login      = $_SESSION['login'] ?? '';
$current    = basename($_SERVER['PHP_SELF']);
$initials   = strtoupper(substr($login, 0, 2));

$roleNames  = ['administrator' => 'Administrators', 'bibliotekar' => 'Bibliotekārs', 'chitatel' => 'Lasītājs'];
$roleName   = $roleNames[$role] ?? $role;

// Kavēto aizdevumu skaits žetonam
try {
    $db = getDB();
    $stmt = $db->query("SELECT COUNT(*) FROM VYDACHA WHERE status = 'prosrochena'");
    $overdueCount = $stmt->fetchColumn();
    $stmt2 = $db->query("SELECT COUNT(*) FROM BRONIROVANIYE WHERE status = 'aktivna'");
    $bronCount = $stmt2->fetchColumn();
} catch(Exception $e) { $overdueCount = 0; $bronCount = 0; }

function navLink(string $href, string $icon, string $label, string $current, ?string $badge = null): string {
    // Pievienojam bāzes ceļu katrai saitei
    $fullHref = BASE_URL . $href;
    $active = (basename($href) === $current || ($current === 'issue.php' && str_contains($href, 'borrowings'))) ? 'active' : '';
    $b = $badge ? "<span class='badge'>{$badge}</span>" : '';
    return "<a href='{$fullHref}' class='nav-link {$active}'><span class='icon'>{$icon}</span>{$label}{$b}</a>";
}
?>

<div class="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">📚</div>
    <h1>Bibliotēka · BPS</h1>
    <span>Bibliotēku pārvaldības sistēma</span>
  </div>

  <div class="sidebar-user">
    <div class="user-avatar"><?= $initials ?></div>
    <div class="user-info">
      <div class="name"><?= clean($login) ?></div>
      <div class="role"><?= $roleName ?></div>
    </div>
  </div>

  <nav>
    <!-- Galvenā sadaļa -->
    <div class="nav-section">Galvenā</div>
    <?= navLink('/dashboard.php', '🏠', 'Informācijas panelis', $current) ?>

    <?php if (in_array($role, ['administrator','bibliotekar'])): ?>
    <!-- Kataloga pārvaldība -->
    <div class="nav-section">Katalogs</div>
    <?= navLink('/books/books.php', '📖', 'Visas grāmatas', $current) ?>
    <?= navLink('/books/add_book.php', '➕', 'Pievienot grāmatu', $current) ?>

    <!-- Izsniegšana / atgriešana -->
    <div class="nav-section">Aizdevumi</div>
    <?= navLink('/borrowings/issue.php', '📤', 'Izsniegt grāmatu', $current) ?>
    <?= navLink('/borrowings/active.php', '📋', 'Aktīvie aizdevumi', $current) ?>
    <?= navLink('/borrowings/return.php', '📥', 'Pieņemt atgriešanu', $current) ?>
    <?= navLink('/borrowings/overdue.php', '⏰', 'Kavējumi', $current, $overdueCount > 0 ? (string)$overdueCount : null) ?>

    <!-- Lasītāji -->
    <div class="nav-section">Lasītāji</div>
    <?= navLink('/readers/readers.php', '👥', 'Lasītāju bāze', $current) ?>
    <?= navLink('/readers/add_reader.php', '➕', 'Jauns lasītājs', $current) ?>
    <?= navLink('/borrowings/reservations.php', '🔖', 'Rezervācijas', $current, $bronCount > 0 ? (string)$bronCount : null) ?>
    <?php endif; ?>

    <?php if ($role === 'administrator'): ?>
    <!-- Analītika -->
    <div class="nav-section">Analītika</div>
    <?= navLink('/statistics.php', '📊', 'Statistika', $current) ?>
    <?= navLink('/audit_log.php', '🔒', 'Audita žurnāls', $current) ?>
    <?= navLink('/export.php', '⬇️', 'Datu eksports', $current) ?>
    <?php endif; ?>

    <?php if ($role === 'chitatel'): ?>
    <!-- Lasītāja sadaļa -->
    <div class="nav-section">Manas grāmatas</div>
    <?= navLink('/catalog.php', '🔍', 'Grāmatu katalogs', $current) ?>
    <?= navLink('/my_books.php', '📚', 'Mani aizdevumi', $current) ?>
    <?= navLink('/my_history.php', '📋', 'Aizdevumu vēsture', $current) ?>
    <?= navLink('/book_reserve.php', '🔖', 'Rezervācija', $current) ?>
    <?php endif; ?>

    <!-- Visiem lietotājiem -->
    <div class="nav-section">Profils</div>
    <?= navLink('/profile.php', '👤', 'Mans profils', $current) ?>
  </nav>

  <div class="sidebar-footer">
    <a href="<?= BASE_URL ?>/logout.php">🚪 Izrakstīties</a>
  </div>
</div>