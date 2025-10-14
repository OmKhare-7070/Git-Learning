<?php
// Shared configuration and helpers for the Bank Management System
// - Starts session
// - Opens MySQL connection (XAMPP defaults)
// - Provides simple auth guards and utilities

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'bank_db';

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_error) {
    die('Database connection failed: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

// Escape helper for HTML output
function h(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// Flash messaging
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

// Auth helpers
function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}
function current_user_role(): ?string {
    return $_SESSION['role'] ?? null;
}
function is_admin(): bool {
    return current_user_role() === 'admin';
}
function require_login(): void {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}
function require_admin(): void {
    if (!is_logged_in() || !is_admin()) {
        header('Location: login.php');
        exit;
    }
}
function require_user(): void {
    if (!is_logged_in() || is_admin()) {
        header('Location: login.php');
        exit;
    }
}

// Data access helpers
function get_user_by_email(mysqli $db, string $email): ?array {
    $stmt = $db->prepare('SELECT id, name, email, password, role FROM users WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}
function get_user_by_id(mysqli $db, int $userId): ?array {
    $stmt = $db->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}
function get_account_by_user(mysqli $db, int $userId): ?array {
    $stmt = $db->prepare('SELECT acc_no, user_id, balance FROM accounts WHERE user_id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}
function format_money(float $amount): string {
    return number_format($amount, 2, '.', ',');
}
