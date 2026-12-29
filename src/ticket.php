<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$ticketId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($ticketId === false || $ticketId === null) {
    http_response_code(400);
    exit('Nieprawidłowy identyfikator zgłoszenia.');
}

$ticketStatement = $pdo->prepare(
    'SELECT t.id, t.user_id, t.subject, t.message, t.status, t.priority, t.created_at, t.updated_at,
            u.full_name AS owner_name, u.email AS owner_email
     FROM tickets t
     INNER JOIN users u ON u.id = t.user_id
     WHERE t.id = :ticket_id
     LIMIT 1'
);
$ticketStatement->execute(['ticket_id' => $ticketId]);
$ticket = $ticketStatement->fetch();

if (!$ticket) {
    http_response_code(404);
    exit('Nie znaleziono wskazanego zgłoszenia.');
}

if (!isAdmin() && (int) $ticket['user_id'] !== (int) $_SESSION['user_id']) {
    http_response_code(403);
    exit('Nie masz dostępu do tego zgłoszenia.');
}

$errorMessage = '';
$allowedStatuses = ['open', 'in_progress', 'resolved', 'closed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Sesja formularza wygasła. Odśwież stronę i spróbuj ponownie.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'reply') {
            $replyMessage = trim((string) ($_POST['reply_message'] ?? ''));

            if (mb_strlen($replyMessage) < 1 || mb_strlen($replyMessage) > 10000) {
                $errorMessage = 'Wiadomość odpowiedzi musi mieć od 1 do 10 000 znaków.';
            } else {
                $replyStatement = $pdo->prepare(
                    'INSERT INTO ticket_replies (ticket_id, user_id, message)
                     VALUES (:ticket_id, :user_id, :message)'
                );
                $replyStatement->execute([
                    'ticket_id' => $ticketId,
                    'user_id' => (int) $_SESSION['user_id'],
                    'message' => $replyMessage,
                ]);

                $touchStatement = $pdo->prepare('UPDATE tickets SET updated_at = CURRENT_TIMESTAMP WHERE id = :ticket_id');
                $touchStatement->execute(['ticket_id' => $ticketId]);

                setFlash('success', 'Odpowiedź została dodana.');
                header('Location: ticket.php?id=' . $ticketId);
                exit;
            }
        } elseif ($action === 'status' && isAdmin()) {
            $status = (string) ($_POST['status'] ?? '');

            if (!in_array($status, $allowedStatuses, true)) {
                $errorMessage = 'Wybrano nieprawidłowy status.';
            } else {
                $statusStatement = $pdo->prepare('UPDATE tickets SET status = :status WHERE id = :ticket_id');
                $statusStatement->execute([
                    'status' => $status,
                    'ticket_id' => $ticketId,
                ]);

                setFlash('success', 'Status zgłoszenia został zaktualizowany.');
                header('Location: ticket.php?id=' . $ticketId);
                exit;
            }
        } else {
            $errorMessage = 'Nieprawidłowa operacja.';
        }
    }
}

$repliesStatement = $pdo->prepare(
    'SELECT r.id, r.message, r.created_at, u.full_name, u.role
     FROM ticket_replies r
     INNER JOIN users u ON u.id = r.user_id
     WHERE r.ticket_id = :ticket_id
     ORDER BY r.created_at ASC, r.id ASC'
);
$repliesStatement->execute(['ticket_id' => $ticketId]);
$replies = $repliesStatement->fetchAll();

$pageTitle = 'Zgłoszenie #' . $ticketId;
require __DIR__ . '/includes/header.php';
?>
<section class="page-heading ticket-heading">
    <div>
        <a class="back-link" href="dashboard.php">← Wróć do panelu</a>
        <p class="eyebrow">Zgłoszenie #<?= (int) $ticket['id'] ?></p>
        <h1><?= escapeHtml($ticket['subject']) ?></h1>
        <p>Utworzono <?= escapeHtml(date('d.m.Y H:i', strtotime($ticket['created_at']))) ?> przez <?= escapeHtml($ticket['owner_name']) ?>.</p>
    </div>
    <div class="ticket-badges">
        <span class="badge status-<?= escapeHtml($ticket['status']) ?>"><?= escapeHtml(statusLabel($ticket['status'])) ?></span>
        <span class="badge priority-<?= escapeHtml($ticket['priority']) ?>"><?= escapeHtml(priorityLabel($ticket['priority'])) ?></span>
    </div>
</section>

<?php if ($errorMessage !== ''): ?>
    <div class="alert alert-error" role="alert"><?= escapeHtml($errorMessage) ?></div>
<?php endif; ?>

<div class="ticket-layout">
    <section class="conversation-column">
        <article class="message-card original-message">
            <div class="message-meta">
                <div><strong><?= escapeHtml($ticket['owner_name']) ?></strong><span class="role-label">Zgłaszający</span></div>
                <time datetime="<?= escapeHtml($ticket['created_at']) ?>"><?= escapeHtml(date('d.m.Y H:i', strtotime($ticket['created_at']))) ?></time>
            </div>
            <div class="message-content"><?= nl2br(escapeHtml($ticket['message'])) ?></div>
        </article>

        <?php foreach ($replies as $reply): ?>
            <article class="message-card <?= $reply['role'] === 'admin' ? 'admin-message' : '' ?>">
                <div class="message-meta">
                    <div><strong><?= escapeHtml($reply['full_name']) ?></strong><span class="role-label"><?= $reply['role'] === 'admin' ? 'Wsparcie IT' : 'Zgłaszający' ?></span></div>
                    <time datetime="<?= escapeHtml($reply['created_at']) ?>"><?= escapeHtml(date('d.m.Y H:i', strtotime($reply['created_at']))) ?></time>
                </div>
                <div class="message-content"><?= nl2br(escapeHtml($reply['message'])) ?></div>
            </article>
        <?php endforeach; ?>

        <section class="content-card reply-card">
            <h2>Dodaj odpowiedź</h2>
            <form method="post" class="form-stack" novalidate>
                <input type="hidden" name="csrf_token" value="<?= escapeHtml(generateCsrfToken()) ?>">
                <input type="hidden" name="action" value="reply">
                <label for="reply_message">Wiadomość</label>
                <textarea id="reply_message" name="reply_message" rows="6" maxlength="10000" placeholder="Wpisz swoją odpowiedź..." required></textarea>
                <div class="form-actions">
                    <button class="button button-primary" type="submit">Dodaj odpowiedź</button>
                </div>
            </form>
        </section>
    </section>

    <aside class="sidebar-column">
        <section class="content-card details-card">
            <h2>Szczegóły zgłoszenia</h2>
            <dl class="details-list">
                <div><dt>Numer</dt><dd>#<?= (int) $ticket['id'] ?></dd></div>
                <div><dt>Zgłaszający</dt><dd><?= escapeHtml($ticket['owner_name']) ?></dd></div>
                <?php if (isAdmin()): ?><div><dt>E-mail</dt><dd><?= escapeHtml($ticket['owner_email']) ?></dd></div><?php endif; ?>
                <div><dt>Priorytet</dt><dd><?= escapeHtml(priorityLabel($ticket['priority'])) ?></dd></div>
                <div><dt>Ostatnia zmiana</dt><dd><?= escapeHtml(date('d.m.Y H:i', strtotime($ticket['updated_at']))) ?></dd></div>
            </dl>
        </section>

        <?php if (isAdmin()): ?>
            <section class="content-card details-card">
                <h2>Zmień status</h2>
                <form method="post" class="form-stack">
                    <input type="hidden" name="csrf_token" value="<?= escapeHtml(generateCsrfToken()) ?>">
                    <input type="hidden" name="action" value="status">
                    <label for="status">Aktualny status</label>
                    <select id="status" name="status">
                        <?php foreach ($allowedStatuses as $status): ?>
                            <option value="<?= escapeHtml($status) ?>" <?= $ticket['status'] === $status ? 'selected' : '' ?>><?= escapeHtml(statusLabel($status)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="button button-primary button-full" type="submit">Zapisz status</button>
                </form>
            </section>
        <?php endif; ?>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
