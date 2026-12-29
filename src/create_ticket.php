<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$subject = '';
$message = '';
$priority = 'medium';
$errorMessage = '';
$allowedPriorities = ['low', 'medium', 'high', 'critical'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Sesja formularza wygasła. Odśwież stronę i spróbuj ponownie.';
    } else {
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));
        $priority = (string) ($_POST['priority'] ?? 'medium');

        if (mb_strlen($subject) < 5 || mb_strlen($subject) > 180) {
            $errorMessage = 'Temat musi mieć od 5 do 180 znaków.';
        } elseif (mb_strlen($message) < 10 || mb_strlen($message) > 10000) {
            $errorMessage = 'Opis musi mieć od 10 do 10 000 znaków.';
        } elseif (!in_array($priority, $allowedPriorities, true)) {
            $errorMessage = 'Wybrano nieprawidłowy priorytet.';
        } else {
            $statement = $pdo->prepare(
                'INSERT INTO tickets (user_id, subject, message, priority, status)
                 VALUES (:user_id, :subject, :message, :priority, :status)'
            );
            $statement->execute([
                'user_id' => (int) $_SESSION['user_id'],
                'subject' => $subject,
                'message' => $message,
                'priority' => $priority,
                'status' => 'open',
            ]);

            $ticketId = (int) $pdo->lastInsertId();
            setFlash('success', 'Zgłoszenie zostało utworzone.');
            header('Location: ticket.php?id=' . $ticketId);
            exit;
        }
    }
}

$pageTitle = 'Nowe zgłoszenie';
require __DIR__ . '/includes/header.php';
?>
<section class="form-page">
    <div class="page-heading compact-heading">
        <div>
            <p class="eyebrow">Nowa sprawa</p>
            <h1>Utwórz zgłoszenie</h1>
            <p>Opisz problem możliwie dokładnie, aby przyspieszyć obsługę.</p>
        </div>
        <a class="button button-secondary" href="dashboard.php">Wróć do panelu</a>
    </div>

    <section class="content-card form-card">
        <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-error" role="alert"><?= escapeHtml($errorMessage) ?></div>
        <?php endif; ?>

        <form method="post" class="form-stack" novalidate>
            <input type="hidden" name="csrf_token" value="<?= escapeHtml(generateCsrfToken()) ?>">

            <label for="subject">Temat zgłoszenia</label>
            <input id="subject" name="subject" type="text" maxlength="180" value="<?= escapeHtml($subject) ?>" placeholder="Np. Problem z dostępem do poczty" required>

            <label for="priority">Priorytet</label>
            <select id="priority" name="priority" required>
                <option value="low" <?= $priority === 'low' ? 'selected' : '' ?>>Niski</option>
                <option value="medium" <?= $priority === 'medium' ? 'selected' : '' ?>>Średni</option>
                <option value="high" <?= $priority === 'high' ? 'selected' : '' ?>>Wysoki</option>
                <option value="critical" <?= $priority === 'critical' ? 'selected' : '' ?>>Krytyczny</option>
            </select>

            <label for="message">Opis problemu</label>
            <textarea id="message" name="message" rows="9" maxlength="10000" placeholder="Podaj szczegóły problemu, komunikaty błędów i istotne informacje..." required><?= escapeHtml($message) ?></textarea>

            <div class="form-actions">
                <a class="button button-secondary" href="dashboard.php">Anuluj</a>
                <button class="button button-primary" type="submit">Utwórz zgłoszenie</button>
            </div>
        </form>
    </section>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
