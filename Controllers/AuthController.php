<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../Model/User.php';

require_post();
csrf_verify();

$user = new User(db());
$action = $_POST["action"] ?? "";

if ($action === "register") {

    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm = $_POST["confirm_password"] ?? "";

    $error = null;
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        $error = "Username must be 3-30 characters: letters, numbers and underscores only.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < MIN_PASSWORD_LENGTH) {
        $error = "Password must be at least " . MIN_PASSWORD_LENGTH . " characters.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } elseif ($user->usernameExists($username)) {
        $error = "That username is already taken.";
    }

    if ($error) {
        flash('error', $error);
        redirect('/View/register.php');
    }

    if ($user->register($username, $email, $password)) {
        flash('success', 'Registration successful. An admin must approve your account before you can log in.');
        redirect('/View/login.php');
    }
    flash('error', 'Registration failed. Please try again.');
    redirect('/View/register.php');

} elseif ($action === "login") {

    // Basic brute-force protection: 5 failed attempts => 5 minute lock for this session.
    $now = time();
    if (($_SESSION['login_locked_until'] ?? 0) > $now) {
        flash('error', 'Too many failed attempts. Please wait a few minutes and try again.');
        redirect('/View/login.php');
    }

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($user->login($username, $password)) {
        if ($user->status === "pending") {
            flash('error', 'Your account is awaiting Admin approval.');
            redirect('/View/login.php');
        }
        if ($user->status === "rejected") {
            flash('error', 'Your membership request was rejected.');
            redirect('/View/login.php');
        }

        session_regenerate_id(true);   // prevent session fixation
        $_SESSION = ['user_id' => (int) $user->id, 'username' => $user->username, 'role' => $user->role];
        redirect(home_for($user->role));
    }

    $_SESSION['login_failures'] = ($_SESSION['login_failures'] ?? 0) + 1;
    if ($_SESSION['login_failures'] >= 5) {
        $_SESSION['login_locked_until'] = $now + 300;
        $_SESSION['login_failures'] = 0;
    }
    flash('error', 'Invalid username or password.');
    redirect('/View/login.php');
}

redirect('/View/login.php');
