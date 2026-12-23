<?php
declare(strict_types=1);

function out(string $message, bool $ok = true): void
{
    echo ($ok ? 'OK  ' : 'ERR ') . $message . "<br>";
}

try {
    $dsn = 'mysql:host=127.0.0.1;port=3306;charset=utf8mb4';
    $pdo = new PDO($dsn, 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS playcouple CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE playcouple');

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(80) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'user',
            avatar_color VARCHAR(20) NOT NULL DEFAULT '#ec4899',
            invite_code VARCHAR(12) NOT NULL UNIQUE,
            partner_id INT UNSIGNED NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (partner_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS game_rooms (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(12) NOT NULL UNIQUE,
            owner_id INT UNSIGNED NOT NULL,
            category VARCHAR(30) NOT NULL,
            game_type VARCHAR(30) NOT NULL,
            content TEXT NOT NULL,
            round_number INT UNSIGNED NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB
    ");
    try {
        $pdo->exec('ALTER TABLE game_rooms ADD COLUMN round_number INT UNSIGNED NOT NULL DEFAULT 1 AFTER content');
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false && strpos($e->getMessage(), 'already exists') === false) {
            throw $e;
        }
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS invitations (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(12) NOT NULL,
            sender_id INT UNSIGNED NOT NULL,
            target_id INT UNSIGNED NULL,
            room_id INT UNSIGNED NULL,
            receiver_id INT UNSIGNED NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_code (code),
            FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (target_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (room_id) REFERENCES game_rooms(id) ON DELETE CASCADE,
            FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB
    ");
    try {
        $pdo->exec('ALTER TABLE invitations ADD COLUMN target_id INT UNSIGNED NULL AFTER sender_id');
        $pdo->exec('ALTER TABLE invitations ADD CONSTRAINT fk_invite_target FOREIGN KEY (target_id) REFERENCES users(id) ON DELETE CASCADE');
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false && strpos($e->getMessage(), 'already exists') === false) {
            throw $e;
        }
    }
    try {
        $pdo->exec('ALTER TABLE invitations ADD COLUMN room_id INT UNSIGNED NULL AFTER target_id');
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false && strpos($e->getMessage(), 'already exists') === false) {
            throw $e;
        }
    }
    try {
        $pdo->exec('ALTER TABLE invitations ADD CONSTRAINT fk_invite_room FOREIGN KEY (room_id) REFERENCES game_rooms(id) ON DELETE CASCADE');
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate') === false && strpos($e->getMessage(), 'already exists') === false) {
            throw $e;
        }
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS game_sessions (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            room_name VARCHAR(100) NOT NULL,
            category VARCHAR(30) NOT NULL,
            game_type VARCHAR(30) NOT NULL,
            player_ids VARCHAR(100) NOT NULL,
            content TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS room_players (
            room_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (room_id, user_id),
            FOREIGN KEY (room_id) REFERENCES game_rooms(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS game_responses (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            room_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            round_number INT UNSIGNED NOT NULL DEFAULT 1,
            response_text TEXT NULL,
            voice_data MEDIUMBLOB NULL,
            mime_type VARCHAR(100) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
            INDEX idx_room_created (room_id, created_at),
            FOREIGN KEY (room_id) REFERENCES game_rooms(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB
    ");
    try {
        $pdo->exec('ALTER TABLE game_responses ADD COLUMN round_number INT UNSIGNED NOT NULL DEFAULT 1 AFTER user_id');
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false && strpos($e->getMessage(), 'already exists') === false) {
            throw $e;
        }
    }
    try {
        $pdo->exec('ALTER TABLE game_responses ADD COLUMN updated_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) AFTER created_at');
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') === false && strpos($e->getMessage(), 'already exists') === false) {
            throw $e;
        }
    }
    $precisionQuery = $pdo->prepare(
        'SELECT DATETIME_PRECISION FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $precisionQuery->execute(['game_responses', 'updated_at']);
    if ((int)$precisionQuery->fetchColumn() < 6) {
        $pdo->exec('ALTER TABLE game_responses MODIFY updated_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)');
    }

    $adminEmail = 'admin@playcouple.app';
    $admin = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $admin->execute([$adminEmail]);
    if (!$admin->fetch()) {
        $adminPassword = getenv('PLAYCOUPLE_ADMIN_PASSWORD');
        if ($adminPassword === false || strlen($adminPassword) < 12) {
            throw new RuntimeException('Définissez PLAYCOUPLE_ADMIN_PASSWORD avec au moins 12 caractères avant de créer le compte administrateur.');
        }

        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role, invite_code) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([
            'Administrateur',
            $adminEmail,
            password_hash($adminPassword, PASSWORD_DEFAULT),
            'admin',
            'ADMIN-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6)),
        ]);
        out('Compte administrateur créé');
    } else {
        out('Compte administrateur déjà présent');
    }

    echo '<h2>Installation terminée</h2>';
    echo '<p><strong>Administrateur :</strong> admin@playcouple.app</p>';
    echo '<p><a href="./">Ouvrir PlayCouple</a></p>';
} catch (Throwable $e) {
    out($e->getMessage(), false);
}
