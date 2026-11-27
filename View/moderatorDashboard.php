<?php
require_once __DIR__ . '/partials/layout.php';
require_once __DIR__ . '/../Model/ScoreSubmission.php';
require_once __DIR__ . '/../Model/Inventory.php';
require_once __DIR__ . '/../Model/Announcement.php';
require_once __DIR__ . '/../Model/User.php';

requireRole(['moderator', 'admin']);
$db = db();
$pending = (new ScoreSubmission($db))->getPending();
$inventory = (new Inventory($db))->getAll();
$announcements = (new Announcement($db))->getRecent(10);
$users = (new User($db))->getAssignableUsers();
$action = BASE_URL . '/Controllers/moderatorController.php';

layout_start('Moderation', $_SESSION['role'] === 'admin' ? 'moderation' : 'dashboard');
?>
<div class="admin-stats">
    <div class="stat-box"><div class="stat-icon purple">&#128248;</div><div><div class="stat-value"><?php echo count($pending); ?></div><div class="stat-label">Results to verify</div></div></div>
    <div class="stat-box"><div class="stat-icon blue">&#127911;</div><div><div class="stat-value"><?php echo count($inventory); ?></div><div class="stat-label">Equipment items</div></div></div>
    <div class="stat-box"><div class="stat-icon green">&#128226;</div><div><div class="stat-value"><?php echo count($announcements); ?></div><div class="stat-label">Announcements</div></div></div>
</div>

<div class="card wide" id="verification">
    <h2>1. Match Result Verification</h2>
    <?php if (empty($pending)): ?>
        <p class="sidebar-subtitle">Nothing to review right now.</p>
    <?php else: ?>
        <table>
            <tr><th>Tournament / Match</th><th>Submitted by</th><th>Proof</th><th>Final score</th><th></th></tr>
            <?php foreach ($pending as $s): ?>
            <tr>
                <td><strong><?php echo e($s['tournament_title']); ?></strong><br>
                    R<?php echo (int) $s['round_no']; ?> &middot; <?php echo e($s['team1_name'] ?? 'TBD'); ?> vs <?php echo e($s['team2_name'] ?? 'TBD'); ?></td>
                <td><?php echo e($s['submitted_team']); ?><br><span class="sidebar-subtitle"><?php echo e($s['submitted_by_name'] ?? ''); ?> &middot; <?php echo e(format_date($s['submitted_at'], 'M j H:i')); ?></span></td>
                <td><a href="<?php echo UPLOAD_URL . '/' . e($s['proof_image']); ?>" target="_blank" rel="noopener">
                    <img src="<?php echo UPLOAD_URL . '/' . e($s['proof_image']); ?>" alt="proof" class="proof-thumb"></a></td>
                <td>
                    <form action="<?php echo $action; ?>" method="POST" class="inline-form" id="verify<?php echo (int) $s['id']; ?>">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="verify_match">
                        <input type="hidden" name="submission_id" value="<?php echo (int) $s['id']; ?>">
                        <input type="number" name="score1" min="0" max="999" value="<?php echo (int) $s['score1']; ?>" class="score-input" required title="<?php echo e($s['team1_name']); ?>">
                        <span>-</span>
                        <input type="number" name="score2" min="0" max="999" value="<?php echo (int) $s['score2']; ?>" class="score-input" required title="<?php echo e($s['team2_name']); ?>">
                    </form>
                </td>
                <td>
                    <button type="submit" form="verify<?php echo (int) $s['id']; ?>" name="decision" value="approved">Approve</button>
                    <button type="submit" form="verify<?php echo (int) $s['id']; ?>" name="decision" value="rejected" class="danger">Reject</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        <p class="sidebar-subtitle">Scores are shown as <em>first team - second team</em> in the order listed. Edit them if the screenshot disagrees before approving.</p>
    <?php endif; ?>
</div>

<div class="card wide" id="inventory">
    <h2>2. Inventory Tracking</h2>
    <form action="<?php echo $action; ?>" method="POST" class="inline-form wrap">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="add_inventory">
        <input type="text" name="item_name" placeholder="Item name (e.g. Logitech G Pro)" required maxlength="100">
        <input type="text" name="serial_number" placeholder="Serial number" required maxlength="100">
        <select name="condition"><?php foreach (Inventory::CONDITIONS as $c): ?><option><?php echo $c; ?></option><?php endforeach; ?></select>
        <button type="submit">Add Equipment</button>
    </form>

    <?php if ($inventory): ?>
    <table>
        <tr><th>Item</th><th>Serial</th><th>Condition</th><th>Assigned to</th></tr>
        <?php foreach ($inventory as $i): ?>
        <tr>
            <td><?php echo e($i['item_name']); ?></td>
            <td><?php echo e($i['serial_number']); ?></td>
            <td>
                <form action="<?php echo $action; ?>" method="POST" class="inline-form">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="update_condition">
                    <input type="hidden" name="item_id" value="<?php echo (int) $i['id']; ?>">
                    <select name="condition"><?php foreach (Inventory::CONDITIONS as $c): ?>
                        <option <?php echo $i['condition_status'] === $c ? 'selected' : ''; ?>><?php echo $c; ?></option><?php endforeach; ?></select>
                    <button type="submit">Save</button>
                </form>
            </td>
            <td>
                <form action="<?php echo $action; ?>" method="POST" class="inline-form">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="assign_inventory">
                    <input type="hidden" name="item_id" value="<?php echo (int) $i['id']; ?>">
                    <select name="user_id">
                        <option value="0">— In storage —</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?php echo (int) $u['id']; ?>" <?php echo (int) $i['assigned_to'] === (int) $u['id'] ? 'selected' : ''; ?>><?php echo e($u['username']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Assign</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</div>

<div class="card wide" id="announcements">
    <h2>3. Announcement Broadcasting</h2>
    <form action="<?php echo $action; ?>" method="POST">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="post_announcement">
        <label>Title</label>
        <input type="text" name="title" required maxlength="150">
        <label>Message</label>
        <textarea name="content" rows="4" required placeholder="Write global announcement details..."></textarea>
        <button type="submit">Broadcast Announcement</button>
    </form>

    <?php foreach ($announcements as $a): ?>
        <div class="announcement">
            <strong><?php echo e($a['title']); ?></strong>
            <span class="sidebar-subtitle"> &middot; <?php echo e(format_date($a['created_at'])); ?> &middot; <?php echo e($a['author'] ?? 'Club'); ?></span>
            <form action="<?php echo $action; ?>" method="POST" class="inline-form" style="float:right;" onsubmit="return confirm('Delete this announcement?');">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="delete_announcement">
                <input type="hidden" name="announcement_id" value="<?php echo (int) $a['id']; ?>">
                <button type="submit" class="danger">Delete</button>
            </form>
            <p><?php echo nl2br(e($a['content'])); ?></p>
        </div>
    <?php endforeach; ?>
</div>
<?php layout_end(); ?>
