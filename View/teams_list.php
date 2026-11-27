<?php
require_once __DIR__ . '/partials/layout.php';
require_once __DIR__ . '/../Model/TeamModel.php';

$me = requireRole('member');
$teamModel = new TeamModel(db());
$teams = $teamModel->getAllTeams();
$myTeam = $teamModel->getUserTeam($me["id"]);

layout_start('Club Teams', 'teams');
?>
<div class="card wide">
    <h2>Registered Teams</h2>

    <?php if ($myTeam): ?>
        <p>You are on <strong><?php echo e($myTeam['name']); ?></strong>.</p>
        <form action="<?php echo BASE_URL; ?>/Controllers/TeamActionController.php" method="POST" class="inline-form"
              onsubmit="return confirm('Leave <?php echo e($myTeam['name']); ?>?');">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="leave_team">
            <button type="submit" class="danger">Leave Team</button>
        </form>
    <?php endif; ?>

    <div class="teams-grid">
        <?php if (empty($teams)): ?>
            <p class="sidebar-subtitle" style="grid-column:1/-1;">No teams have been created yet.</p>
        <?php endif; ?>
        <?php foreach ($teams as $team): $status = $teamModel->getApplicationStatus($me["id"], $team["id"]); ?>
            <div class="team-item">
                <div style="font-size:40px;">&#128737;</div>
                <div class="team-name"><?php echo e($team["name"]); ?></div>
                <div class="sidebar-subtitle">Captain: <?php echo e($team['captain_name']); ?><br>
                    <?php echo (int) $team['member_count']; ?> player(s) &middot; <?php echo (int) $team['stats_w']; ?>W / <?php echo (int) $team['stats_l']; ?>L</div>

                <?php if ($myTeam && (int) $myTeam['id'] === (int) $team['id']): ?>
                    <span class="badge ongoing">Your team</span>
                <?php elseif ($status === 'pending'): ?>
                    <span class="badge upcoming">Pending</span>
                <?php elseif (!$myTeam): ?>
                    <?php if ($status === 'rejected'): ?><div class="sidebar-subtitle">Previously declined</div><?php endif; ?>
                    <form action="<?php echo BASE_URL; ?>/Controllers/TeamActionController.php" method="POST">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="apply_team">
                        <input type="hidden" name="team_id" value="<?php echo (int) $team["id"]; ?>">
                        <button type="submit" class="btn-small">Apply to Join</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php layout_end(); ?>
