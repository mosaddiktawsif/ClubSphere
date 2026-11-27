<?php
// Tournament browser, shared by every role.
require_once __DIR__ . '/partials/layout.php';
require_once __DIR__ . '/../Model/Tournament.php';

requireLogin();
$tournaments = (new Tournament(db()))->getAllTournaments();

layout_start('Tournaments', 'browse');
?>
<div class="card wide">
    <h2>Tournaments</h2>
    <?php if (empty($tournaments)): ?>
        <p class="sidebar-subtitle">No tournaments available.</p>
    <?php else: ?>
        <div class="tourney-list">
            <?php foreach ($tournaments as $t): ?>
                <div class="tourney-card">
                    <div>
                        <h3><?php echo e($t["title"]); ?></h3>
                        <div class="tourney-meta">
                            <span>&#127918; <?php echo e($t["game_type"]); ?></span>
                            <span>&#128197; <?php echo e(format_date($t["start_date"])); ?></span>
                            <span><?php echo status_badge($t['status']); ?></span>
                        </div>
                    </div>
                    <a href="tournament_details.php?id=<?php echo (int) $t["id"]; ?>" class="details-btn">Details &amp; Bracket</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php layout_end(); ?>
