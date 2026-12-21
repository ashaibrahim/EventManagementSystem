<?php
/**
 * CSRF protection (CR-03)
 * Every form that changes data includes a secret token. The server only
 * accepts the request if the token matches the one in the user's session,
 * so a link or form on another website cannot trigger the action.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** The current user's token (created once per session). */
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input to put inside every POST form. */
function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="'
         . htmlspecialchars(csrf_token()) . '">';
}

/** True only if the submitted token matches the session token. */
function csrf_verify()
{
    $sent = $_POST['csrf_token'] ?? '';
    return is_string($sent)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $sent);
}
