<?php
require_once __DIR__ . '/partials/layout.php';
require_once __DIR__ . '/../Model/User.php';

$me = requireLogin();
$userModel = new User(db());
$profile = $userModel->getProfile($me["id"]) ?: ['gaming_preferences' => '', 'in_game_rankings' => '', 'social_media_links' => ''];

layout_start('My Profile', 'profile');
?>

<div class="card">
    <h2>Edit Profile</h2>
    <p class="sidebar-subtitle">Role: <?php echo e(ucfirst($me["role"])); ?> &middot; Joined <?php echo e(format_date($me["joined_date"])); ?></p>

    <form action="<?php echo BASE_URL; ?>/Controllers/ProfileController.php" method="POST">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="update_profile">

        <label>Username</label>
        <input type="text" value="<?php echo e($me["username"]); ?>" disabled>

        <label>Email</label>
        <input type="email" name="email" value="<?php echo e($me["email"]); ?>" required maxlength="100">

        <?php if ($me["role"] === 'member'): ?>
            <label>Gaming Preferences (e.g., FPS, MOBA)</label>
            <input type="text" name="gaming_preferences" maxlength="255" value="<?php echo e($profile["gaming_preferences"]); ?>">

            <label>In-game Rankings (e.g., Valorant: Diamond)</label>
            <input type="text" name="in_game_rankings" maxlength="255" value="<?php echo e($profile["in_game_rankings"]); ?>">

            <label>Social Media Links (Twitter, Discord, etc.)</label>
            <input type="text" name="social_media_links" maxlength="255" value="<?php echo e($profile["social_media_links"]); ?>">
        <?php endif; ?>

        <button type="submit">Save Changes</button>
    </form>
</div>

<div class="card">
    <h2>Change Password</h2>
    <form action="<?php echo BASE_URL; ?>/Controllers/ProfileController.php" method="POST">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="change_password">

        <label>Current Password</label>
        <input type="password" name="current_password" required>

        <label>New Password (min <?php echo MIN_PASSWORD_LENGTH; ?> characters)</label>
        <input type="password" name="new_password" required minlength="<?php echo MIN_PASSWORD_LENGTH; ?>">

        <label>Confirm New Password</label>
        <input type="password" name="confirm_password" required>

        <button type="submit">Change Password</button>
    </form>
    <p class="sidebar-subtitle">Forgot your password? Ask an admin to issue a temporary one.</p>
</div>

<div class="card">
    <h2>Delete Account</h2>
    <p class="sidebar-subtitle">This permanently removes your account.</p>
    <form action="<?php echo BASE_URL; ?>/Controllers/ProfileController.php" method="POST" onsubmit="return confirm('Delete your account permanently?');">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="delete_account">
        <button type="submit" class="danger">Delete Account</button>
    </form>
</div>

<?php layout_end(); ?>
