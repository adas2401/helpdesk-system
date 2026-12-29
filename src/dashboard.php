<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

if (isAdmin()) {
    $summaryStatement = $pdo->query("SELECT status, COUNT(*) AS total FROM tickets GROUP BY status");
    $ticketStatement = $pdo->query(
        'SELECT t.id, t.subject, t.status, t.priority, t.created_at, u.full_name AS owner_name
         FROM tickets t
         INNER JOIN users u ON u.id = t.user_id
         ORDER BY t.updated_at DESC, t.id DESC'
    );
} else {
    $summaryStatement = $pdo->prepare('SELECT status, COUNT(*) AS total FROM tickets WHERE user_id = :user_id GROUP BY status');
    $summaryStatement->execute(['user_id' => (int) $_SESSION['user_id']]);

    $ticketStatement = $pdo->prepare(
        'SELECT t.id, t.subject, t.status, t.priority, t.created_at, u.full_name AS owner_name
         FROM tickets t
         INNER JOIN users u ON u.id = t.user_id
         WHERE t.user_id = :user_id
         ORDER BY t.updated_at DESC, t.id DESC'
    );
    $ticketStatement->execute(['user_id' => (int) $_SESSION['user_id']]);
}

$counts = ['open' => 0, 'in_progress' => 0, 'resolved' => 0, 'closed' => 0];
foreach ($summaryStatement->fetchAll() as $row) {
    $counts[$row['status']] = (int) $row['total'];
}
$tickets = $ticketStatement->fetchAll();

$pageTitle = 'Panel zgłoszeń';
require __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Panel zgłoszeń</p>
        <h1><?= isAdmin() ? 'Wszystkie zgłoszenia' : 'Moje zgłoszenia' ?></h1>
        <p><?= isAdmin() ? 'Monitoruj kolejkę wsparcia i aktualizuj sprawy użytkowników.' : 'Sprawdzaj status swoich spraw i dodawaj nowe zgłoszenia.' ?></p>
    </div>
    <a class="button button-primary" href="create_ticket.php">+ Nowe zgłoszenie</a>
</section>

<section class="stats-grid" aria-label="Podsumowanie zgłoszeń">
    <article class="stat-card"><span>Otwarte</span><strong><?= $counts['open'] ?></strong></article>
    <article class="stat-card"><span>W trakcie</span><strong><?= $counts['in_progress'] ?></strong></article>
    <article class="stat-card"><span>Rozwiązane</span><strong><?= $counts['resolved'] ?></strong></article>
    <article class="stat-card"><span>Zamknięte</span><strong><?= $counts['closed'] ?></strong></article>
</section>

<section class="content-card">
    <div class="card-header">
        <h2>Lista zgłoszeń</h2>
        <span><?= count($tickets) ?> pozycji</span>
    </div>

    <?php if ($tickets === []): ?>
        <div class="empty-state">
            <h3>Brak zgłoszeń</h3>
            <p>Nie utworzono jeszcze żadnych zgłoszeń.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Temat</th>
                        <?php if (isAdmin()): ?><th>Zgłaszający</th><?php endif; ?>
                        <th>Status</th>
                        <th>Priorytet</th>
                        <th>Data utworzenia</th>
                        <th>Akcja</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tickets as $ticket): ?>
                        <tr>
                            <td>#<?= (int) $ticket['id'] ?></td>
                            <td class="subject-cell"><?= escapeHtml($ticket['subject']) ?></td>
                            <?php if (isAdmin()): ?><td><?= escapeHtml($ticket['owner_name']) ?></td><?php endif; ?>
                            <td><span class="badge status-<?= escapeHtml($ticket['status']) ?>"><?= escapeHtml(statusLabel($ticket['status'])) ?></span></td>
                            <td><span class="badge priority-<?= escapeHtml($ticket['priority']) ?>"><?= escapeHtml(priorityLabel($ticket['priority'])) ?></span></td>
                            <td><?= escapeHtml(date('d.m.Y H:i', strtotime($ticket['created_at']))) ?></td>
                            <td><a class="table-link" href="ticket.php?id=<?= (int) $ticket['id'] ?>">Otwórz</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
