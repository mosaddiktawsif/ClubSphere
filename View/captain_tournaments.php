<?php
require_once __DIR__ . '/partials/layout.php';
require_once __DIR__ . '/../Model/TeamModel.php';
require_once __DIR__ . '/../Model/Tournament.php';

$me = requireRole('captain');
$db = db();
$team = (new TeamModel($db))->getTeamByCaptain($me["id"]);
$tournamentModel = new Tournament($db);
$open = $tournamentModel->getUpcomingTournaments();
$mine = $team ? $tournamentModel->getTeamRegistrations($team['id']) : [];
$registered = [];
foreach ($mine as $r) { $registered[(int) $r['tournament_id']] = $r['status']; }
$action = BASE_URL . '/Controllers/CaptainController.php';

layout_start('Enroll in Tournament', 'enroll');

if (!$team): ?>
<div class="card wide"><p>Create your team on the <a href="captaindashboard.php">My Team</a> page before enrolling.</p></div>
<?php else: ?>
<div class="card wide">
    <h2>Open Tournaments</h2>
    <p class="sidebar-subtitle">Submit your current roster (<?php echo count((new TeamModel($db))->getMembers($team['id'])) + 1; ?> players) for enrollment. An admin approves each team.</p>
    <?php if (empty($open)): ?>
        <div class="empty-box">There are no upcoming events currently.</div>
    <?php else: ?>
        <table>
            <tr><th>Tournament</th><th>Game</th><th>Starts</th><th>Prize</th><th>Your status</th></tr>
            <?php foreach ($open as $t): $st = $registered[(int) $t['id']] ?? null; ?>
            <tr>
                <td><a href="tournament_details.php?id=<?php echo (int) $t['id']; ?>"><?php echo e($t['title']); ?></a></td>
                <td><?php echo e($t['game_type']); ?></td>
                <td><?php echo e(format_date($t['start_date'])); ?></td>
                <td><?php echo format_money($t['prize_pool']); ?></td>
                <td>
                    <?php if ($st): echo status_badge($st); ?>
                        <?php if ($st === 'pending'): ?>
                        <form action="<?php echo $action; ?>" method="POST" class="inline-form" style="margin-top:6px;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="withdraw_tournament">
                            <input type="hidden" name="tournament_id" value="<?php echo (int) $t['id']; ?>">
                            <button type="submit" class="danger">Withdraw</button>
                        </form>
                        <?php endif; ?>
                    <?php else: ?>
                        <form action="<?php echo $action; ?>" method="POST" class="inline-form">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="enroll_tournament">
                            <input type="hidden" name="tournament_id" value="<?php echo (int) $t['id']; ?>">
                            <button type="submit">Enroll Roster</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<?php if (!empty($mine)): ?>
<div class="card wide">
    <h2>My Registrations</h2>
    <table>
        <tr><th>Tournament</th><th>Registration</th><th>Tournament status</th></tr>
        <?php foreach ($mine as $r): ?>
        <tr><td><a href="tournament_details.php?id=<?php echo (int) $r['tournament_id']; ?>"><?php echo e($r['title']); ?></a></td>
            <td><?php echo status_badge($r['status']); ?></td><td><?php echo status_badge($r['tournament_status']); ?></td></tr>
        <?php endforeach; ?>
    </table>
</div>
<?php endif; endif;
layout_end();
