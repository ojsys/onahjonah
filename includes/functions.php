<?php

/** HTML-escape a string for safe output. */
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/** Render a hidden CSRF input and ensure the token is set in the session. */
function csrf_field(): string {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

/** Verify the CSRF token from a POST request. */
function verify_csrf(): bool {
    if (session_status() === PHP_SESSION_NONE) session_start();
    return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf']);
}

/** Check if the current user is authenticated as admin. */
function is_admin(): bool {
    if (session_status() === PHP_SESSION_NONE) session_start();
    return !empty($_SESSION['admin_auth']);
}

/** Redirect to admin login if not authenticated. */
function require_admin(): void {
    if (!is_admin()) {
        header('Location: ' . rtrim(dirname($_SERVER['PHP_SELF']), '/') . '/');
        exit;
    }
}
