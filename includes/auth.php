<?php
// ============================================================
// includes/auth.php — Autentikasi via MySQL
// ============================================================
session_start();
require_once __DIR__ . '/db.php';

function isLoggedIn(): bool {
    return isset($_SESSION['user']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function login(string $username, string $password): bool {
    $pdo  = getDB();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = [
            'username' => $user['username'],
            'nama'     => $user['nama'],
            'role'     => $user['role'],
        ];
        return true;
    }
    return false;
}

function logout(): void {
    session_destroy();
    header('Location: login.php');
    exit;
}

function getUserRole(): string {
    return $_SESSION['user']['role'] ?? '';
}
function isAdmin(): bool   { return getUserRole() === 'Admin'; }
function isManager(): bool { return getUserRole() === 'Manager'; }
function isAnalyst(): bool { return getUserRole() === 'Analyst'; }

function canImport(): bool        { return isAdmin(); }
function canDeleteHistory(): bool { return isAdmin(); }
function canChangeWeights(): bool { return isAdmin() || isManager(); }

function requireRole(string ...$roles): void {
    if (!in_array(getUserRole(), $roles, true)) {
        $_SESSION['akses_ditolak'] = 'Halaman ini membutuhkan peran: ' . implode(' / ', $roles) . '.';
        header('Location: index.php');
        exit;
    }
}
