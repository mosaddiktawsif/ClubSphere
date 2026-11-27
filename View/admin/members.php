<?php
require_once __DIR__ . '/../partials/layout.php';
require_once __DIR__ . '/../../Model/User.php';

$me = requireRole('admin');
$user = new User(db());
$pendingUsers = $user->getPendingUsers();
$approvedUsers = $user->getAllApprovedUsers();
$roleOptions = ['member' => 'Member', 'captain' => 'Team Captain', 'moderator' => 'Moderator', 'admin' => 'Admin'];
$action = BASE_URL . '/Controllers/AdminController.php';

layout_start('Members', 'members');
?>

<div class="card wide">
    <h2>Pending Requests (<?php echo count($pendingUsers); ?>)</h2>
    <?php if (empty($pendingUsers)): ?>
        <p>No pending membership requests.</p>
    <?php else: ?>
        <table>
            <tr><th>Username</th><th>Email</th><th>Requested On</th><th>Assign Role</th><th></th></tr>
            <?php foreach ($pendingUsers as $p): ?>
            <tr>
                <td><?php echo e($p["username"]); ?></td>
                <td><?php echo e($p["email"]); ?></td>
                <td><?php echo e(format_date($p["joined_date"])); ?></td>
                <td>
                    <form action="<?php echo $action; ?>" method="POST" class="inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="approve_user">
                        <input type="hidden" name="user_id" value="<?php echo (int) $p['id']; ?>">
                        <select name="role">
                            <?php foreach ($roleOptions as $v => $l): ?><option value="<?php echo $v; ?>"><?php echo $l; ?></option><?php endforeach; ?>
                        </select>
                        <button type="submit">Approve</button>
                    </form>
                </td>
                <td>
                    <form action="<?php echo $action; ?>" method="POST" class="inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="reject_user">
                        <input type="hidden" name="user_id" value="<?php echo (int) $p['id']; ?>">
                        <button type="submit" class="danger">Reject</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<div class="card wide">
    <h2>All Members (<?php echo count($approvedUsers); ?>)</h2>
    <table>
        <tr><th>Username</th><th>Email</th><th>Current Role</th><th>Change Role</th><th>Password</th></tr>
        <?php foreach ($approvedUsers as $a): ?>
        <tr>
            <td><?php echo e($a["username"]); ?><?php echo (int) $a['id'] === (int) $me['id'] ? ' <span class="sidebar-subtitle">(you)</span>' : ''; ?></td>
            <td><?php echo e($a["email"]); ?></td>
            <td><?php echo e(ucfirst($a["role"])); ?></td>
            <td>
                <form action="<?php echo $action; ?>" method="POST" class="inline-form">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="update_role">
                    <input type="hidden" name="user_id" value="<?php echo (int) $a['id']; ?>">
                    <select name="role">
                        <?php foreach ($roleOptions as $v => $l): ?>
                            <option value="<?php echo $v; ?>" <?php echo $a["role"] === $v ? "selected" : ""; ?>><?php echo $l; ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Update</button>
                </form>
            </td>
            <td>
                <form action="<?php echo $action; ?>" method="POST" class="inline-form" onsubmit="return confirm('Generate a temporary password for <?php echo e($a['username']); ?>?');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="user_id" value="<?php echo (int) $a['id']; ?>">
                    <button type="submit" class="danger">Reset</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php layout_end(); ?>
