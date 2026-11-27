<?php
// Role-aware navigation. Expects $activeNav (string) and a logged-in user.
$activeNav = $activeNav ?? '';
$navRole = $_SESSION['role'] ?? 'member';

$navLinks = [
    'admin' => [
        'dashboard'     => ['Dashboard', '/View/admin/panel.php'],
        'members'       => ['Members List', '/View/admin/members.php'],
        'fund'          => ['Fund', '/View/admin/fund.php'],
        'moderation'    => ['Moderation', '/View/moderatorDashboard.php'],
        'tournaments'   => ['Tournaments', '/View/admin/tournaments.php'],
        'browse'        => ['Public View', '/View/member_tournaments.php'],
        'profile'       => ['My Profile', '/View/edit_profile.php'],
    ],
    'moderator' => [
        'dashboard'     => ['Dashboard', '/View/moderatorDashboard.php'],
        'browse'        => ['Tournaments', '/View/member_tournaments.php'],
        'profile'       => ['My Profile', '/View/edit_profile.php'],
    ],
    'captain' => [
        'dashboard'     => ['My Team', '/View/captaindashboard.php'],
        'enroll'        => ['Enroll in Tournament', '/View/captain_tournaments.php'],
        'scores'        => ['Submit Score Proof', '/View/captain_scores.php'],
        'browse'        => ['Tournaments', '/View/member_tournaments.php'],
        'profile'       => ['My Profile', '/View/edit_profile.php'],
    ],
    'member' => [
        'dashboard'     => ['Dashboard', '/View/memberDashboard.php'],
        'teams'         => ['Club Teams', '/View/teams_list.php'],
        'browse'        => ['Tournaments', '/View/member_tournaments.php'],
        'profile'       => ['User Profile', '/View/edit_profile.php'],
    ],
];
$roleLabels = ['admin' => 'Admin Panel', 'moderator' => 'Moderator', 'captain' => 'Team Captain', 'member' => 'Member'];
?>
<div class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-badge">CS</div>
        <div>
            <div class="sidebar-title">ClubSphere</div>
            <div class="sidebar-subtitle"><?php echo e($roleLabels[$navRole] ?? ''); ?> &middot; <?php echo e($_SESSION['username'] ?? ''); ?></div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php foreach (($navLinks[$navRole] ?? []) as $key => [$label, $path]): ?>
            <a href="<?php echo BASE_URL . $path; ?>" class="<?php echo $activeNav === $key ? 'active' : ''; ?>"><?php echo e($label); ?></a>
        <?php endforeach; ?>
        <a href="<?php echo BASE_URL; ?>/logout.php">Logout</a>
    </nav>
</div>
