<?php
require_once __DIR__ . '/partials/layout.php';
require_once __DIR__ . '/partials/widgets.php';
require_once __DIR__ . '/../Model/TeamModel.php';
require_once __DIR__ . '/../Model/MatchModel.php';
require_once __DIR__ . '/../Model/Announcement.php';

$me = requireRole('captain');
$db = db();
$teams = new TeamModel($db);
$team = $teams->getTeamByCaptain($me["id"]);
$action = BASE_URL . '/Controllers/CaptainController.php';

layout_start('My Team', 'dashboard');

if (!$team): ?>
<div class="card">
    <h2>Create Your Team</h2>
    <p class="sidebar-subtitle">You are a team captain but have no team yet. Pick a name to open applications.</p>
    <form action="<?php echo $action; ?>" method="POST">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="create_team">
        <label>Team Name</label>
        <input type="text" name="name" required maxlength="100">
        <button type="submit">Create Team</button>
    </form>
</div>
<?php else:
    $members = $teams->getMembers($team['id']);
    $applications = $teams->getPendingApplications($team['id']);
    $open = (new MatchModel($db))->getOpenMatchesForTeam($team['id']);
?>
<div class="admin-stats">
    <div class="stat-box border-blue"><div class="stat-icon blue">&#128203;</div>
        <div><div class="stat-value"><?php echo e($team['name']); ?></div><div class="stat-label"><?php echo count($members) + 1; ?> players on roster</div></div></div>
    <div class="stat-box"><div class="stat-icon green">&#127942;</div>
        <div><div class="stat-value"><?php echo (int) $team['stats_w']; ?>W - <?php echo (int) $team['stats_l']; ?>L</div><div class="stat-label">Record</div></div></div>
    <div class="stat-box border-red"><div class="stat-icon purple">&#128248;</div>
        <div><div class="stat-value"><?php echo count($open); ?></div><div class="stat-label"><a href="captain_scores.php">Matches awaiting a score</a></div></div></div>
</div>

<div class="card wide">
    <h2>Join Requests (<?php echo count($applications); ?>)</h2>
    <?php if (empty($applications)): ?>
        <p class="sidebar-subtitle">No players are waiting for a decision.</p>
    <?php else: ?>
        <table>
            <tr><th>Player</th><th>Rankings</th><th>Applied</th><th></th></tr>
            <?php foreach ($applications as $a): ?>
            <tr>
                <td><?php echo e($a['username']); ?></td>
                <td><?php echo e($a['in_game_rankings'] ?: '—'); ?></td>
                <td><?php echo e(format_date($a['applied_at'])); ?></td>
                <td>
                    <form action="<?php echo $action; ?>" method="POST" class="inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="respond_application">
                        <input type="hidden" name="application_id" value="<?php echo (int) $a['id']; ?>">
                        <button type="submit" name="decision" value="accepted">Accept</button>
                        <button type="submit" name="decision" value="rejected" class="danger">Decline</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<div class="card wide">
    <h2>Roster</h2>
    <table>
        <tr><th>Player</th><th>Email</th><th>Rankings</th><th></th></tr>
        <tr><td><?php echo e($me['username']); ?> <span class="badge ongoing">Captain</span></td><td><?php echo e($me['email']); ?></td><td>—</td><td></td></tr>
        <?php foreach ($members as $m): ?>
        <tr>
            <td><?php echo e($m['username']); ?></td>
            <td><?php echo e($m['email']); ?></td>
            <td><?php echo e($m['in_game_rankings'] ?: '—'); ?></td>
            <td>
                <form action="<?php echo $action; ?>" method="POST" class="inline-form" onsubmit="return confirm('Remove <?php echo e($m['username']); ?> from the roster?');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="remove_member">
                    <input type="hidden" name="user_id" value="<?php echo (int) $m['id']; ?>">
                    <button type="submit" class="danger">Remove</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php
render_fixtures((new MatchModel($db))->getFixturesForTeam($team['id']), (int) $team['id']);
render_announcements((new Announcement($db))->getRecent(3));
endif;
layout_end();
