<?php
$pageTitle = $pageTitle ?? 'System zgłoszeń';
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$flash = getFlash();
?>
<!doctype html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Firmowy system obsługi zgłoszeń helpdesk.">
    <title><?= escapeHtml($pageTitle) ?> | System zgłoszeń</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container navigation">
        <a class="brand" href="<?= isLoggedIn() ? 'dashboard.php' : 'login.php' ?>">
            <span class="brand-mark">H</span>
            <span>Helpdesk<span class="brand-muted">Pro</span></span>
        </a>
        <?php if (isLoggedIn()): ?>
            <nav class="nav-links" aria-label="Nawigacja główna">
                <a class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">Panel</a>
                <a class="<?= $currentPage === 'create_ticket.php' ? 'active' : '' ?>" href="create_ticket.php">Nowe zgłoszenie</a>
                <span class="user-name"><?= escapeHtml($_SESSION['user_name'] ?? '') ?><?= isAdmin() ? ' (administrator)' : '' ?></span>
                <a class="logout-link" href="logout.php">Wyloguj</a>
            </nav>
        <?php endif; ?>
    </div>
</header>
<main class="container page-content">
    <?php if ($flash !== null): ?>
        <div class="alert alert-<?= escapeHtml($flash['type']) ?>" role="alert">
            <?= escapeHtml($flash['message']) ?>
        </div>
    <?php endif; ?>
