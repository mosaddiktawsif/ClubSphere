<?php
require_once __DIR__ . '/../../Model/BracketPlanner.php';

/** Renders a read-only knockout bracket from MatchModel::getByTournament() rows. */
function render_bracket(array $matches): void {
    if (empty($matches)) {
        echo '<div class="empty-box">Bracket not generated yet. It appears once the admin closes registration.</div>';
        return;
    }
    $byRound = [];
    foreach ($matches as $m) {
        $byRound[(int) $m['round_no']][] = $m;
    }
    $total = count($byRound);
    echo '<div class="bracket">';
    foreach ($byRound as $round => $list) {
        echo '<div class="bracket-round"><div class="bracket-title">' . e(BracketPlanner::roundName($round, $total)) . '</div>';
        foreach ($list as $m) {
            $done = $m['status'] !== 'scheduled';
            echo '<div class="bracket-match' . ($m['status'] === 'bye' ? ' is-bye' : '') . '">';
            foreach ([1, 2] as $slot) {
                $name = $m["team{$slot}_name"];
                $isWinner = $m['winner_id'] && (int) $m['winner_id'] === (int) $m["team{$slot}_id"];
                $score = ($m['status'] === 'completed') ? $m["score{$slot}"] : '';
                echo '<div class="bracket-team' . ($isWinner ? ' winner' : '') . '">'
                    . '<span>' . ($name ? e($name) : ($m['status'] === 'bye' ? '<em>BYE</em>' : '<em>TBD</em>')) . '</span>'
                    . '<strong>' . e($score) . '</strong></div>';
            }
            echo '</div>';
        }
        echo '</div>';
    }
    echo '</div>';
}
