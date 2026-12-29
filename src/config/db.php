<?php
declare(strict_types=1);

/* Konfiguracja połączenia z lokalną bazą MySQL. */
$dbHost = '127.0.0.1';
$dbName = 'helpdesk_system';
$dbUser = 'root';
$dbPassword = '';
$dbCharset = 'utf8mb4';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";

try {
    $pdo = new PDO($dsn, $dbUser, $dbPassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    http_response_code(500);
    exit('Nie można połączyć się z bazą danych. Sprawdź konfigurację w pliku config/db.php.');
}
