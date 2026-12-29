# System zgłoszeń Helpdesk

Prosty, bezpieczny system zgłoszeń firmowych oparty na PHP 8, MySQL oraz PDO. Projekt jest przygotowany do uruchomienia lokalnie w środowisku XAMPP.

## Funkcje

- Logowanie, wylogowanie oraz zarządzanie sesją.
- Role użytkowników: `user` i `admin`.
- Użytkownik może tworzyć zgłoszenia, przeglądać własne zgłoszenia i dodawać komentarze.
- Administrator widzi wszystkie zgłoszenia, odpowiada na każde zgłoszenie oraz zmienia jego status.
- Widok panelu z identyfikatorem, tematem, statusem, priorytetem i datą utworzenia.
- Wątek rozmowy dla każdego zgłoszenia.
- Ochrona przed SQL Injection poprzez PDO i prepared statements.
- Ochrona przed XSS poprzez `htmlspecialchars()` przy wyświetlaniu danych.
- Hasła są weryfikowane przez `password_verify()`.

## Wymagania

- XAMPP z PHP 8.x i MySQL/MariaDB.
- Włączone rozszerzenie PDO MySQL w PHP.
- Przeglądarka internetowa.

## Instalacja w XAMPP

1. Rozpakuj archiwum `Helpdesk_System_XAMPP_Ready.zip`.
2. Skopiuj folder `src` do katalogu `C:\\xampp\\htdocs\\helpdesk` na Windows lub do katalogu `htdocs/helpdesk` w swojej instalacji XAMPP.
3. Uruchom w panelu XAMPP moduły **Apache** i **MySQL**.
4. Otwórz phpMyAdmin pod adresem `http://localhost/phpmyadmin`.
5. Utwórz bazę danych o nazwie `helpdesk_system` z kodowaniem `utf8mb4_unicode_ci` albo zaimportuj plik `database.sql`, który utworzy ją automatycznie.
6. W phpMyAdmin wybierz opcję **Import**, wskaż plik `database.sql` i uruchom import.
7. W razie potrzeby dostosuj dane połączenia w pliku `config/db.php`.
8. Otwórz w przeglądarce: `http://localhost/helpdesk/`.

## Domyślne konta

| Rola | E-mail | Hasło |
|---|---|---|
| Administrator | admin@helpdesk.local | Admin123! |
| Użytkownik | user@helpdesk.local | User123! |

Po zalogowaniu do systemu zaleca się zmianę przykładowych haseł przed użyciem projektu poza środowiskiem lokalnym.

## Struktura projektu

```text
Helpdesk_System_XAMPP_Ready/
├── .gitignore
├── README.md
├── database.sql
└── src/
    ├── assets/css/style.css
    ├── config/db.php
    ├── includes/auth.php
    ├── includes/footer.php
    ├── includes/header.php
    ├── create_ticket.php
    ├── dashboard.php
    ├── index.php
    ├── login.php
    ├── logout.php
    └── ticket.php
```

## Uwagi bezpieczeństwa

Projekt wykorzystuje zapytania przygotowane PDO dla wszystkich operacji bazodanowych. Dane tekstowe przekazywane do HTML są kodowane funkcją `htmlspecialchars()`. W środowisku produkcyjnym ustaw silne dane dostępowe do bazy, użyj HTTPS, ogranicz uprawnienia konta bazy danych i skonfiguruj bezpieczne ciasteczka sesyjne.
