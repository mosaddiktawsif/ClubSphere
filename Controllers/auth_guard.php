<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../Model/User.php';

/**
 * Loads the logged-in user from the database on every request, so a role change,
 * rejection or deletion by an admin takes effect immediately.
 */
function currentUser(): ?array {
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }
    $cached = null;
    if (!empty($_SESSION["user_id"])) {
        $row = (new User(db()))->findById((int) $_SESSION["user_id"]);
        if ($row && $row["status"] === 'approved') {
            $_SESSION["role"] = $row["role"];
            $_SESSION["username"] = $row["username"];
            $cached = $row;
        }
    }
    return $cached;
}

function requireLogin(): array {
    $user = currentUser();
    if (!$user) {
        $_SESSION = [];
        redirect('/View/login.php');
    }
    return $user;
}

/** @param string|string[] $roles */
function requireRole($roles): array {
    $user = requireLogin();
    $roles = (array) $roles;
    if (!in_array($user["role"], $roles, true)) {
        flash('error', 'You do not have access to that page.');
        redirect(home_for($user["role"]));
    }
    return $user;
}
