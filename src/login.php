<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$email = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Sesja formularza wygasła. Odśwież stronę i spróbuj ponownie.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $errorMessage = 'Podaj poprawny adres e-mail oraz hasło.';
        } else {
            $statement = $pdo->prepare('SELECT id, full_name, email, password_hash, role FROM users WHERE email = :email LIMIT 1');
            $statement->execute(['email' => $email]);
            $user = $statement->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                setFlash('success', 'Zalogowano pomyślnie.');
                header('Location: dashboard.php');
                exit;
            }

            $errorMessage = 'Nieprawidłowy adres e-mail lub hasło.';
        }
    }
}

$pageTitle = 'Logowanie';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-layout">
    <div class="auth-card">
        <div class="auth-intro">
            <p class="eyebrow">Centrum wsparcia IT</p>
            <h1>Witaj ponownie</h1>
            <p>Zaloguj się, aby zarządzać swoimi zgłoszeniami i komunikować się z zespołem wsparcia.</p>
        </div>

        <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-error" role="alert"><?= escapeHtml($errorMessage) ?></div>
        <?php endif; ?>

        <form method="post" class="form-stack" novalidate>
            <input type="hidden" name="csrf_token" value="<?= escapeHtml(generateCsrfToken()) ?>">
            <label for="email">Adres e-mail</label>
            <input id="email" name="email" type="email" value="<?= escapeHtml($email) ?>" autocomplete="email" required>

            <label for="password">Hasło</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>

            <button class="button button-primary button-full" type="submit">Zaloguj się</button>
        </form>

        <div class="login-hint">
            <strong>Dane demonstracyjne:</strong><br>
            Administrator: admin@helpdesk.local / Admin123!<br>
            Użytkownik: user@helpdesk.local / User123!
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
