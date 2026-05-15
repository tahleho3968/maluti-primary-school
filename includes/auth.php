<?php
require_once __DIR__ . '/config.php';

function secure_session_start(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => false,      // set true when using HTTPS
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }

    // Rotate session ID periodically to prevent fixation
    if (!isset($_SESSION['_initiated'])) {
        session_regenerate_id(true);
        $_SESSION['_initiated'] = true;
    }

    // Enforce session timeout
    if (isset($_SESSION['_last_activity'])) {
        if (time() - $_SESSION['_last_activity'] > SESSION_LIFETIME) {
            session_unset();
            session_destroy();
            if (basename($_SERVER['PHP_SELF']) != 'login.php') {
                header("Location: /Maluti-Primary-School/login.php?timeout=1");
                exit;
            }
        }
    }
    $_SESSION['_last_activity'] = time();
}

// CSRF helpers
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals(csrf_token(), $token)) {
            http_response_code(403);
            die("Invalid request. Please go back and try again.");
        }
    }
}

// Role-based access guard
function require_role(string $role, string $redirect = '../login.php'): void {
    secure_session_start();
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== $role) {
        header("Location: $redirect");
        exit;
    }
}

function require_admin(): void  { require_role('admin', '../login.php'); }
function require_teacher(): void{ require_role('teacher', '../login.php'); }
function require_student(): void{ require_role('student', '../login.php'); }
function require_parent(): void { require_role('parent', '../login.php'); }
?>
