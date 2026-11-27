<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/../Model/User.php';

require_post();
$me = requireLogin();
csrf_verify();

$user = new User(db());
$action = $_POST["action"] ?? "";

if ($action === "update_profile") {

    $email = trim($_POST["email"] ?? "");
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        flash('error', 'Please enter a valid email address.');
        redirect('/View/edit_profile.php');
    }

    $user->updateProfile($me["id"], $email);

    if ($me["role"] === 'member' || isset($_POST["gaming_preferences"])) {
        $user->updateGamingProfile(
            $me["id"],
            mb_substr(trim($_POST["gaming_preferences"] ?? ""), 0, 255),
            mb_substr(trim($_POST["in_game_rankings"] ?? ""), 0, 255),
            mb_substr(trim($_POST["social_media_links"] ?? ""), 0, 255)
        );
    }
    flash('success', 'Profile updated successfully.');
    redirect('/View/edit_profile.php');

} elseif ($action === "change_password") {

    $current = $_POST["current_password"] ?? "";
    $new = $_POST["new_password"] ?? "";
    $confirm = $_POST["confirm_password"] ?? "";

    if (strlen($new) < MIN_PASSWORD_LENGTH) {
        flash('error', 'New password must be at least ' . MIN_PASSWORD_LENGTH . ' characters.');
    } elseif ($new !== $confirm) {
        flash('error', 'New passwords do not match.');
    } elseif (!$user->changePassword($me["id"], $current, $new)) {
        flash('error', 'Your current password is incorrect.');
    } else {
        session_regenerate_id(true);
        flash('success', 'Password changed.');
    }
    redirect('/View/edit_profile.php');

} elseif ($action === "delete_account") {

    if ($me["role"] === 'admin' && $user->countAdmins() <= 1) {
        flash('error', 'You are the only admin. Promote someone else before deleting your account.');
        redirect('/View/edit_profile.php');
    }
    if ($user->deleteAccount($me["id"])) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('success', 'Account deleted successfully.');
        redirect('/View/login.php');
    }
}

redirect(home_for($me["role"]));
