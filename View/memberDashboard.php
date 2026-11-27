<?php
require_once __DIR__ . '/partials/layout.php';
require_once __DIR__ . '/partials/widgets.php';
require_once __DIR__ . '/../Model/TeamModel.php';
require_once __DIR__ . '/../Model/Tournament.php';
require_once __DIR__ . '/../Model/MatchModel.php';
require_once __DIR__ . '/../Model/Announcement.php';

$me = requireRole('member');
$db = db();
$teams = new TeamModel($db);
$myTeam = $teams->getUserTeam($me["id"]);
$upcoming = (new Tournament($db))->getUpcomingTournaments();
$announcements = (new Announcement($db))->getRecent(5);
$fixtures = $myTeam ? (new MatchModel($db))->getFixturesForTeam($myTeam['id']) : [];

layout_start('Dashboard', 'dashboard');
?>
<div class="admin-stats">
    <div class="stat-box">
        <div class="stat-icon purple">&#128737;</div>
        <div>
            <div class="stat-label"><?php echo $myTeam ? e($myTeam['name']) : 'No Team'; ?></div>
            <div class="stat-value" style="font-size:16px;"><?php echo $myTeam ? "W:" . (int) $myTeam['stats_w'] . " D:" . (int) $myTeam['stats_d'] . " L:" . (int) $myTeam['stats_l'] : 'N/A'; ?></div>
        </div>
    </div>
    <div class="stat-box">
        <div class="stat-icon blue">&#127942;</div>
        <div><div class="stat-label">Team Wins</div><div class="stat-value"><?php echo $myTeam ? (int) $myTeam['stats_w'] : 0; ?></div></div>
    </div>
    <div class="stat-box">
        <div class="stat-icon green">&#11088;</div>
        <div><div class="stat-label">Achievements</div>
            <div class="stat-value" style="font-size:14px;"><?php echo $myTeam && $myTeam['achievements'] ? e($myTeam['achievements']) : 'None'; ?></div></div>
    </div>
</div>

<?php if (!$myTeam): ?>
<div class="card wide"><p>You are not on a team yet. Browse <a href="teams_list.php">Club Teams</a> and apply to join one.</p></div>
<?php endif; ?>

<div class="card wide">
    <h2>Upcoming Events</h2>
    <?php if (empty($upcoming)): ?>
        <div class="empty-box">There is no upcoming event currently</div>
    <?php else: ?>
        <ul class="plain-list">
            <?php foreach ($upcoming as $evt): ?>
                <li><a href="tournament_details.php?id=<?php echo (int) $evt['id']; ?>"><strong><?php echo e($evt['title']); ?></strong></a>
                    &middot; <?php echo e($evt['game_type']); ?> &middot; <?php echo e(format_date($evt['start_date'])); ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<?php
if ($myTeam) render_fixtures($fixtures, (int) $myTeam['id']);
render_announcements($announcements);
render_leaderboard($teams->getLeaderboard(5));
layout_end();
