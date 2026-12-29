CREATE DATABASE IF NOT EXISTS helpdesk_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE helpdesk_system;

DROP TABLE IF EXISTS ticket_replies;
DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tickets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    subject VARCHAR(180) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('open', 'in_progress', 'resolved', 'closed') NOT NULL DEFAULT 'open',
    priority ENUM('low', 'medium', 'high', 'critical') NOT NULL DEFAULT 'medium',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_tickets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_tickets_user_id (user_id),
    INDEX idx_tickets_status (status),
    INDEX idx_tickets_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ticket_replies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_replies_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    CONSTRAINT fk_replies_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_replies_ticket_id (ticket_id),
    INDEX idx_replies_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hasła przykładowych kont zostały wygenerowane przez password_hash() z PASSWORD_DEFAULT.
INSERT INTO users (full_name, email, password_hash, role) VALUES
('Administrator Systemu', 'admin@helpdesk.local', '$2y$10$mVaCNxviu34KDl35YEfP5eCVOxZQnb0iYQqYuyT6C8N3ut.S7Pq/O', 'admin'),
('Jan Kowalski', 'user@helpdesk.local', '$2y$10$LWTbhGBBZVZNGCQ/MtDH2eBvKmK/a45tr58i1UoQZz1ECWxYVUvvK', 'user');

INSERT INTO tickets (user_id, subject, message, status, priority, created_at) VALUES
(2, 'Brak dostępu do drukarki', 'Nie mogę wydrukować dokumentów na drukarce w dziale księgowości. Proszę o sprawdzenie połączenia.', 'open', 'medium', NOW() - INTERVAL 2 DAY),
(2, 'Problem z dostępem do VPN', 'Po aktualizacji systemu nie mogę połączyć się z firmową siecią VPN.', 'in_progress', 'high', NOW() - INTERVAL 1 DAY);

INSERT INTO ticket_replies (ticket_id, user_id, message, created_at) VALUES
(2, 1, 'Sprawdzamy konfigurację konta VPN. Damy znać po zakończeniu diagnostyki.', NOW() - INTERVAL 20 HOUR),
(2, 2, 'Dziękuję. Problem nadal występuje na sieci domowej.', NOW() - INTERVAL 18 HOUR);
