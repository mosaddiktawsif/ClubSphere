<?php
require_once __DIR__ . '/../Controllers/auth_guard.php';
if ($u = currentUser()) {
    redirect(home_for($u["role"]));
}
$pageTitle = 'Register';
include __DIR__ . '/partials/header.php';
?>

<div class="card">
    <h2>Register</h2>
    <p class="sidebar-subtitle">New accounts are reviewed by an admin, who also assigns your club role.</p>
    <?php render_flash(); ?>

    <form action="<?php echo BASE_URL; ?>/Controllers/AuthController.php" method="POST">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="register">

        <label>Username (letters, numbers, _)</label>
        <input type="text" name="username" required minlength="3" maxlength="30" pattern="[A-Za-z0-9_]+">

        <label>Email</label>
        <input type="email" name="email" required maxlength="100">

        <label>Password (min <?php echo MIN_PASSWORD_LENGTH; ?> characters)</label>
        <input type="password" name="password" required minlength="<?php echo MIN_PASSWORD_LENGTH; ?>">

        <label>Confirm Password</label>
        <input type="password" name="confirm_password" required>

        <button type="submit">Create Account</button>
    </form>

    <p>Already registered? <a href="login.php">Login</a></p>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
