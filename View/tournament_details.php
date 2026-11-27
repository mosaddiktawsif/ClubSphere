<?php
require_once __DIR__ . '/partials/layout.php';
require_once __DIR__ . '/partials/bracket.php';
require_once __DIR__ . '/../Model/Tournament.php';
require_once __DIR__ . '/../Model/MatchModel.php';

requireLogin();
$db = db();
$tournaments = new Tournament($db);
$t = $tournaments->getById((int) ($_GET["id"] ?? 0));
if (!$t) {
    flash('error', 'Tournament not found.');
    redirect('/View/member_tournaments.php');
}
$approved = array_filter($tournaments->getRegistrations($t['id']), fn($r) => $r['status'] === 'approved');

layout_start($t['title'], 'browse');
?>
<div class="card wide">
    <h2><?php echo e($t["title"]); ?> <?php echo status_badge($t['status']); ?></h2>
    <div class="info-grid">
        <div>&#127918; <strong>Game</strong><br><?php echo e($t["game_type"]); ?></div>
        <div>&#128197; <strong>Dates</strong><br><?php echo e(format_date($t["start_date"], 'M j')); ?> - <?php echo e(format_date($t["end_date"])); ?></div>
        <div>&#128176; <strong>Prize</strong><br><?php echo format_money($t["prize_pool"]); ?></div>
        <div>&#127757; <strong>Region</strong><br><?php echo e($t["region"]); ?></div>
    </div>
    <?php if (!empty($t['rules'])): ?>
        <h3>Ruleset</h3><p><?php echo nl2br(e($t['rules'])); ?></p>
    <?php endif; ?>

    <h3>Participating Teams (<?php echo count($approved); ?>)</h3>
    <p><?php echo $approved ? e(implode(', ', array_column($approved, 'team_name'))) : '<span class="sidebar-subtitle">No approved teams yet.</span>'; ?></p>

    <h3>Live Bracket</h3>
    <?php render_bracket((new MatchModel($db))->getByTournament($t['id'])); ?>

    <p><a href="member_tournaments.php">&larr; Back to Tournaments</a></p>
</div>
<?php layout_end(); ?>
