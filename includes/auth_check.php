<?php
/**
 * Session & Authentication Helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['role']);
}

function currentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'id'        => (int) $_SESSION['user_id'],
        'full_name' => (string) ($_SESSION['full_name'] ?? 'User'),
        'email'     => (string) ($_SESSION['email'] ?? ''),
        'role'      => (string) $_SESSION['role'],
    ];
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit;
    }
}

function requireApiLogin(?string $requiredRole = null): array
{
    if (!isLoggedIn()) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Authentication required.']);
        exit;
    }
    $user = currentUser();
    if ($requiredRole !== null && $user['role'] !== $requiredRole) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Access denied for your role.']);
        exit;
    }
    return $user;
}

function jsonResponse(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

function sanitizeFilename(string $name): string
{
    $base = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($name));
    return uniqid('', true) . '_' . $base;
}
