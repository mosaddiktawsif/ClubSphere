<?php
require_once __DIR__ . '/../Controllers/auth_guard.php';
if ($u = currentUser()) {
    redirect(home_for($u["role"]));
}
$pageTitle = 'Login';
include __DIR__ . '/partials/header.php';
?>

<div class="card">
    <h2>Login</h2>
    <?php render_flash(); ?>

    <form action="<?php echo BASE_URL; ?>/Controllers/AuthController.php" method="POST">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="login">

        <label>Username</label>
        <input type="text" name="username" required autofocus>

        <label>Password</label>
        <input type="password" name="password" required>

        <button type="submit">Login</button>
    </form>

    <p>Don't have an account? <a href="register.php">Register here</a></p>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
