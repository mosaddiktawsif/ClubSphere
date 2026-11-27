<?php
require_once __DIR__ . '/../partials/layout.php';
require_once __DIR__ . '/../partials/bracket.php';
require_once __DIR__ . '/../../Model/Tournament.php';
require_once __DIR__ . '/../../Model/MatchModel.php';

requireRole('admin');
$db = db();
$tournaments = new Tournament($db);
$matchModel = new MatchModel($db);
$list = $tournaments->getAllTournaments();
$action = BASE_URL . '/Controllers/AdminController.php';

$manage = isset($_GET['manage']) ? $tournaments->getById((int) $_GET['manage']) : null;

layout_start('Tournaments', 'tournaments');
?>

<?php if ($manage):
    $registrations = $tournaments->getRegistrations($manage['id']);
    $hasBracket = $matchModel->hasBracket($manage['id']);
    $locked = $matchModel->hasPlayedMatches($manage['id']);
    $approved = count(array_filter($registrations, fn($r) => $r['status'] === 'approved'));
?>
<div class="card wide">
    <h2><?php echo e($manage['title']); ?> <?php echo status_badge($manage['status']); ?></h2>
    <p class="sidebar-subtitle"><?php echo e($manage['game_type']); ?> &middot; <?php echo e(format_date($manage['start_date'])); ?> - <?php echo e(format_date($manage['end_date'])); ?> &middot; Prize <?php echo format_money($manage['prize_pool']); ?></p>
    <?php if (!empty($manage['rules'])): ?><p><strong>Rules:</strong> <?php echo nl2br(e($manage['rules'])); ?></p><?php endif; ?>

    <h3>Team Registrations (<?php echo count($registrations); ?>)</h3>
    <?php if (empty($registrations)): ?>
        <p>No teams have registered yet.</p>
    <?php else: ?>
        <table>
            <tr><th>Team</th><th>Captain</th><th>Roster</th><th>Status</th><th></th></tr>
            <?php foreach ($registrations as $r): ?>
            <tr>
                <td><?php echo e($r['team_name']); ?></td>
                <td><?php echo e($r['captain_name']); ?></td>
                <td><?php echo (int) $r['roster_size']; ?> players</td>
                <td><?php echo status_badge($r['status']); ?></td>
                <td>
                    <?php if (!$hasBracket): ?>
                    <form action="<?php echo $action; ?>" method="POST" class="inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="review_registration">
                        <input type="hidden" name="tournament_id" value="<?php echo (int) $manage['id']; ?>">
                        <input type="hidden" name="registration_id" value="<?php echo (int) $r['id']; ?>">
                        <button type="submit" name="status" value="approved">Approve</button>
                        <button type="submit" name="status" value="rejected" class="danger">Reject</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <?php if (!$locked && $manage['status'] !== 'completed'): ?>
    <form action="<?php echo $action; ?>" method="POST" onsubmit="return confirm('Generate the knockout bracket from <?php echo $approved; ?> approved team(s)? Registrations will be locked.');">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="generate_bracket">
        <input type="hidden" name="tournament_id" value="<?php echo (int) $manage['id']; ?>">
        <button type="submit" <?php echo $approved < 2 ? 'disabled title="Approve at least 2 teams first"' : ''; ?>>
            <?php echo $hasBracket ? 'Regenerate Bracket' : 'Generate Knockout Bracket'; ?> (<?php echo $approved; ?> approved)
        </button>
    </form>
    <?php endif; ?>

    <h3>Bracket</h3>
    <?php render_bracket($matchModel->getByTournament($manage['id'])); ?>
    <p><a href="tournaments.php">&larr; Back to all tournaments</a></p>
</div>
<?php endif; ?>

<div class="card">
    <h2>Create New Tournament</h2>
    <form action="<?php echo $action; ?>" method="POST">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="create_tournament">

        <label>Title</label>
        <input type="text" name="title" required maxlength="150">

        <label>Game Title</label>
        <input type="text" name="game_type" placeholder="e.g. Valorant, MLBB" required maxlength="50">

        <label>Start Date</label>
        <input type="date" name="start_date" required>

        <label>End Date</label>
        <input type="date" name="end_date" required>

        <label>Prize Pool</label>
        <input type="number" step="0.01" min="0" name="prize_pool" value="0" required>

        <label>Region</label>
        <input type="text" name="region" required maxlength="50">

        <label>Ruleset</label>
        <textarea name="rules" rows="3" placeholder="Format, map pool, tie-breaks, conduct..."></textarea>

        <button type="submit">Create Tournament</button>
    </form>
</div>

<div class="card wide">
    <h2>All Tournaments</h2>
    <?php if (empty($list)): ?>
        <p>No tournaments created yet.</p>
    <?php else: ?>
        <table>
            <tr><th>Title</th><th>Game</th><th>Dates</th><th>Prize</th><th>Status</th><th></th></tr>
            <?php foreach ($list as $t): ?>
            <tr>
                <td><?php echo e($t["title"]); ?><br><span class="sidebar-subtitle"><?php echo e($t["region"]); ?></span></td>
                <td><?php echo e($t["game_type"]); ?></td>
                <td><?php echo e(format_date($t["start_date"])); ?> - <?php echo e(format_date($t["end_date"])); ?></td>
                <td><?php echo format_money($t["prize_pool"]); ?></td>
                <td>
                    <?php echo status_badge($t['status']); ?>
                    <form action="<?php echo $action; ?>" method="POST" class="inline-form" style="margin-top:6px;">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="update_tournament_status">
                        <input type="hidden" name="tournament_id" value="<?php echo (int) $t['id']; ?>">
                        <select name="status">
                            <?php foreach (Tournament::STATUSES as $s): ?>
                                <option value="<?php echo $s; ?>" <?php echo $t["status"] === $s ? "selected" : ""; ?>><?php echo ucfirst($s); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit">Set</button>
                    </form>
                </td>
                <td><a href="tournaments.php?manage=<?php echo (int) $t['id']; ?>">Manage &rarr;</a></td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>
<?php layout_end(); ?>
