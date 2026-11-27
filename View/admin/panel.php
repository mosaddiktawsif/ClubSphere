<?php
require_once __DIR__ . '/../partials/layout.php';
require_once __DIR__ . '/../../Model/User.php';
require_once __DIR__ . '/../../Model/ClubFund.php';
require_once __DIR__ . '/../../Model/Tournament.php';
require_once __DIR__ . '/../../Model/Announcement.php';

requireRole('admin');
$db = db();
$user = new User($db);
$fund = new ClubFund($db);

$totalMembers = $user->countApprovedMembers();
$pendingCount = count($user->getPendingUsers());
$summary = $fund->getSummary();
$activeTournaments = count(array_filter((new Tournament($db))->getAllTournaments(), fn($t) => $t['status'] !== 'completed'));
$announcements = (new Announcement($db))->getRecent(3);

layout_start('Admin Panel', 'dashboard');
?>
<div class="admin-stats">
    <div class="stat-box">
        <div class="stat-icon purple">&#128101;</div>
        <div><div class="stat-value"><?php echo $totalMembers; ?></div><div class="stat-label">Total Members</div></div>
    </div>
    <div class="stat-box">
        <div class="stat-icon blue">&#128203;</div>
        <div><div class="stat-value"><?php echo $pendingCount; ?></div><div class="stat-label">Pending Requests</div></div>
    </div>
    <div class="stat-box">
        <div class="stat-icon green">&#2547;</div>
        <div><div class="stat-value"><?php echo format_money($summary['balance']); ?></div><div class="stat-label">Club Fund Balance</div></div>
    </div>
    <div class="stat-box">
        <div class="stat-icon purple">&#127942;</div>
        <div><div class="stat-value"><?php echo $activeTournaments; ?></div><div class="stat-label">Active Tournaments</div></div>
    </div>
</div>

<div class="card wide">
    <h2>Welcome, <?php echo e($_SESSION['username']); ?></h2>
    <p>
        <?php if ($pendingCount > 0): ?>
            <a href="members.php"><strong><?php echo $pendingCount; ?> membership request(s)</strong></a> are waiting for your decision.
        <?php else: ?>
            No membership requests are waiting. Use the sidebar to manage the fund and tournaments.
        <?php endif; ?>
    </p>
</div>

<div class="card wide">
    <h2>Latest Announcements</h2>
    <?php if (empty($announcements)): ?>
        <p>No announcements yet. Moderators can post them from the Moderation page.</p>
    <?php else: foreach ($announcements as $a): ?>
        <div class="announcement"><strong><?php echo e($a['title']); ?></strong>
            <span class="sidebar-subtitle"> &middot; <?php echo e(format_date($a['created_at'])); ?></span>
            <p><?php echo nl2br(e($a['content'])); ?></p></div>
    <?php endforeach; endif; ?>
</div>
<?php layout_end(); ?>
