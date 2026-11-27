<?php
/** Small reusable blocks shared by several dashboards. */

function render_announcements(array $list): void {
    echo '<div class="card wide"><h2>Announcements</h2>';
    if (empty($list)) {
        echo '<p class="sidebar-subtitle">No announcements yet.</p>';
    }
    foreach ($list as $a) {
        echo '<div class="announcement"><strong>' . e($a['title']) . '</strong>'
            . '<span class="sidebar-subtitle"> &middot; ' . e(format_date($a['created_at'])) . ' &middot; ' . e($a['author'] ?? 'Club') . '</span>'
            . '<p>' . nl2br(e($a['content'])) . '</p></div>';
    }
    echo '</div>';
}

function render_leaderboard(array $rows): void {
    echo '<div class="card wide"><h2>Team Leaderboard</h2>';
    if (empty($rows)) {
        echo '<p class="sidebar-subtitle">No teams yet.</p></div>';
        return;
    }
    echo '<table><tr><th>#</th><th>Team</th><th>W</th><th>L</th></tr>';
    foreach ($rows as $i => $r) {
        echo '<tr><td>' . ($i + 1) . '</td><td>' . e($r['name']) . '</td><td>' . (int) $r['stats_w'] . '</td><td>' . (int) $r['stats_l'] . '</td></tr>';
    }
    echo '</table></div>';
}

function render_fixtures(array $fixtures, int $teamId): void {
    echo '<div class="card wide"><h2>Team Fixtures &amp; Results</h2>';
    if (empty($fixtures)) {
        echo '<p class="sidebar-subtitle">No matches yet. Fixtures appear once a bracket is generated.</p></div>';
        return;
    }
    echo '<table><tr><th>Tournament</th><th>Round</th><th>Match</th><th>Result</th></tr>';
    foreach ($fixtures as $f) {
        $a = $f['team1_name'] ?? 'TBD';
        $b = $f['team2_name'] ?? 'TBD';
        if ($f['status'] === 'completed') {
            $won = (int) $f['winner_id'] === $teamId;
            $res = '<span class="' . ($won ? 'text-green' : 'text-red') . '">' . ($won ? 'Won ' : 'Lost ') . (int) $f['score1'] . '-' . (int) $f['score2'] . '</span>';
        } else {
            $res = '<span class="badge upcoming">Scheduled</span>';
        }
        echo '<tr><td>' . e($f['tournament_title']) . '</td><td>' . (int) $f['round_no'] . '</td><td>' . e($a) . ' vs ' . e($b) . '</td><td>' . $res . '</td></tr>';
    }
    echo '</table></div>';
}
