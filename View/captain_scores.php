<?php
require_once __DIR__ . '/partials/layout.php';
require_once __DIR__ . '/../Model/TeamModel.php';
require_once __DIR__ . '/../Model/MatchModel.php';
require_once __DIR__ . '/../Model/ScoreSubmission.php';

$me = requireRole('captain');
$db = db();
$team = (new TeamModel($db))->getTeamByCaptain($me["id"]);
$subs = new ScoreSubmission($db);
$open = $team ? (new MatchModel($db))->getOpenMatchesForTeam($team['id']) : [];

layout_start('Submit Score Proof', 'scores');

if (!$team): ?>
<div class="card wide"><p>Create your team on the <a href="captaindashboard.php">My Team</a> page first.</p></div>
<?php else: ?>
<div class="card wide">
    <h2>Submit Match Score Evidence</h2>
    <p class="sidebar-subtitle">Report the outcome of a match you played and attach a screenshot of the final scoreboard. A moderator verifies it and finalizes the official score.</p>

    <?php if (empty($open)): ?>
        <div class="empty-box">No matches are waiting for a result. Matches appear here once a bracket is generated and both opponents are known.</div>
    <?php else: ?>
    <form action="<?php echo BASE_URL; ?>/Controllers/CaptainController.php" method="POST" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="submit_score">

        <label>Match</label>
        <select name="match_id" required>
            <?php foreach ($open as $m): ?>
                <option value="<?php echo (int) $m['id']; ?>">
                    <?php echo e($m['tournament_title']); ?> &mdash; R<?php echo (int) $m['round_no']; ?>: <?php echo e($m['team1_name']); ?> vs <?php echo e($m['team2_name']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Your team's score</label>
        <input type="number" name="my_score" min="0" max="999" required>

        <label>Opponent's score</label>
        <input type="number" name="opponent_score" min="0" max="999" required>

        <label>Screenshot proof (PNG or JPG, max 5 MB)</label>
        <input type="file" name="screenshot" accept="image/png, image/jpeg" required style="display:block;padding:10px 0;">

        <button type="submit">Upload Proof</button>
    </form>
    <?php endif; ?>
</div>

<?php $history = $subs->getByTeam($team['id']); if ($history): ?>
<div class="card wide">
    <h2>My Submissions</h2>
    <table>
        <tr><th>Tournament</th><th>Match</th><th>Score (as submitted)</th><th>Proof</th><th>Status</th></tr>
        <?php foreach ($history as $h): ?>
        <tr>
            <td><?php echo e($h['tournament_title']); ?></td>
            <td><?php echo e(($h['team1_name'] ?? 'TBD') . ' vs ' . ($h['team2_name'] ?? 'TBD')); ?></td>
            <td><?php echo (int) $h['score1']; ?> - <?php echo (int) $h['score2']; ?></td>
            <td><a href="<?php echo UPLOAD_URL . '/' . e($h['proof_image']); ?>" target="_blank" rel="noopener">View</a></td>
            <td><?php echo status_badge($h['status']); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php endif; endif;
layout_end();
