<?php
require_once __DIR__ . '/BracketPlanner.php';
require_once __DIR__ . '/TeamModel.php';

class MatchModel {

    private $conn;

    function __construct($db) {
        $this->conn = $db;
    }

    function getByTournament($tournamentId) {
        $stmt = $this->conn->prepare(
            "SELECT m.*, t1.name AS team1_name, t2.name AS team2_name, w.name AS winner_name
             FROM matches m
             LEFT JOIN teams t1 ON m.team1_id = t1.id
             LEFT JOIN teams t2 ON m.team2_id = t2.id
             LEFT JOIN teams w ON m.winner_id = w.id
             WHERE m.tournament_id = :t ORDER BY m.round_no, m.match_no"
        );
        $stmt->execute([":t" => $tournamentId]);
        return $stmt->fetchAll();
    }

    function getById($id) {
        $stmt = $this->conn->prepare(
            "SELECT m.*, t1.name AS team1_name, t2.name AS team2_name, tr.title AS tournament_title, tr.status AS tournament_status
             FROM matches m
             JOIN tournaments tr ON m.tournament_id = tr.id
             LEFT JOIN teams t1 ON m.team1_id = t1.id
             LEFT JOIN teams t2 ON m.team2_id = t2.id
             WHERE m.id = :id LIMIT 1"
        );
        $stmt->execute([":id" => $id]);
        return $stmt->fetch();
    }

    function hasBracket($tournamentId) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM matches WHERE tournament_id = :t");
        $stmt->execute([":t" => $tournamentId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** True once a real (non-bye) match has been played; the bracket is then locked. */
    function hasPlayedMatches($tournamentId) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM matches WHERE tournament_id = :t AND status = 'completed'");
        $stmt->execute([":t" => $tournamentId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    function totalRounds($tournamentId) {
        $stmt = $this->conn->prepare("SELECT COALESCE(MAX(round_no), 0) FROM matches WHERE tournament_id = :t");
        $stmt->execute([":t" => $tournamentId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * (Re)builds the bracket from approved teams and starts the tournament.
     * @throws InvalidArgumentException if fewer than 2 teams / bracket already in play
     */
    function generate($tournamentId, array $teamIds) {
        if ($this->hasPlayedMatches($tournamentId)) {
            throw new InvalidArgumentException("Matches have already been played; the bracket can no longer be regenerated.");
        }
        $plan = BracketPlanner::plan($teamIds);
        $rounds = max(array_column($plan, 'round'));

        $this->conn->beginTransaction();
        try {
            $this->conn->prepare("DELETE FROM matches WHERE tournament_id = :t")->execute([":t" => $tournamentId]);

            $insert = $this->conn->prepare(
                "INSERT INTO matches (tournament_id, round_no, match_no, team1_id, team2_id, status)
                 VALUES (:t, :r, :m, :a, :b, 'scheduled')"
            );
            foreach ($plan as $p) {
                $insert->execute([":t" => $tournamentId, ":r" => $p['round'], ":m" => $p['match'], ":a" => $p['team1'], ":b" => $p['team2']]);
            }

            // Resolve byes: the lone team advances automatically.
            foreach ($plan as $p) {
                if ($p['bye']) {
                    $winner = $p['team1'] ?? $p['team2'];
                    $this->conn->prepare(
                        "UPDATE matches SET status = 'bye', winner_id = :w WHERE tournament_id = :t AND round_no = :r AND match_no = :m"
                    )->execute([":w" => $winner, ":t" => $tournamentId, ":r" => $p['round'], ":m" => $p['match']]);
                    $this->advance($tournamentId, $p['round'], $p['match'], $winner, $rounds);
                }
            }

            $this->conn->prepare("UPDATE tournaments SET status = 'ongoing' WHERE id = :t")->execute([":t" => $tournamentId]);
            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    private function advance($tournamentId, $round, $matchNo, $winnerId, $totalRounds) {
        $next = BracketPlanner::nextSlot($round, $matchNo, $totalRounds);
        if ($next === null) {
            return;
        }
        [$nr, $nm, $slot] = $next;
        // $slot is one of two fixed column names produced by BracketPlanner (never user input).
        $this->conn->prepare("UPDATE matches SET $slot = :w WHERE tournament_id = :t AND round_no = :r AND match_no = :m")
            ->execute([":w" => $winnerId, ":t" => $tournamentId, ":r" => $nr, ":m" => $nm]);
    }

    /**
     * Records the official result of a match, updates team stats and advances the winner.
     * Called by a moderator after verifying screenshot evidence.
     * @throws InvalidArgumentException on invalid state/score
     */
    function recordResult($matchId, $score1, $score2) {
        if ($score1 === $score2) {
            throw new InvalidArgumentException("Knockout matches cannot end in a draw.");
        }
        $this->conn->beginTransaction();
        try {
            $stmt = $this->conn->prepare("SELECT * FROM matches WHERE id = :id FOR UPDATE");
            $stmt->execute([":id" => $matchId]);
            $m = $stmt->fetch();
            if (!$m || $m['status'] !== 'scheduled' || !$m['team1_id'] || !$m['team2_id']) {
                throw new InvalidArgumentException("This match is not ready for a result (already completed or opponents unknown).");
            }

            $winner = $score1 > $score2 ? (int) $m['team1_id'] : (int) $m['team2_id'];
            $loser  = $score1 > $score2 ? (int) $m['team2_id'] : (int) $m['team1_id'];

            $this->conn->prepare(
                "UPDATE matches SET score1 = :a, score2 = :b, winner_id = :w, status = 'completed' WHERE id = :id"
            )->execute([":a" => $score1, ":b" => $score2, ":w" => $winner, ":id" => $matchId]);

            $teams = new TeamModel($this->conn);
            $teams->recordResult($winner, $loser);

            $rounds = $this->totalRounds($m['tournament_id']);
            if ((int) $m['round_no'] >= $rounds) {
                // Final played: close the tournament and crown the champion.
                $this->conn->prepare("UPDATE tournaments SET status = 'completed' WHERE id = :t")->execute([":t" => $m['tournament_id']]);
                $title = $this->conn->prepare("SELECT title FROM tournaments WHERE id = :t");
                $title->execute([":t" => $m['tournament_id']]);
                $teams->addAchievement($winner, 'Champion: ' . $title->fetchColumn());
            } else {
                $this->advance($m['tournament_id'], (int) $m['round_no'], (int) $m['match_no'], $winner, $rounds);
            }

            $this->conn->commit();
            return $winner;
        } catch (Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    /** Playable matches (both opponents known) a team still has to play. */
    function getOpenMatchesForTeam($teamId) {
        $stmt = $this->conn->prepare(
            "SELECT m.*, t1.name AS team1_name, t2.name AS team2_name, tr.title AS tournament_title
             FROM matches m
             JOIN tournaments tr ON m.tournament_id = tr.id
             JOIN teams t1 ON m.team1_id = t1.id
             JOIN teams t2 ON m.team2_id = t2.id
             WHERE m.status = 'scheduled' AND tr.status = 'ongoing' AND (m.team1_id = :a OR m.team2_id = :b)
             ORDER BY tr.start_date, m.round_no, m.match_no"
        );
        $stmt->execute([":a" => $teamId, ":b" => $teamId]);
        return $stmt->fetchAll();
    }

    /** Upcoming/past fixtures for a team across tournaments. */
    function getFixturesForTeam($teamId) {
        $stmt = $this->conn->prepare(
            "SELECT m.*, t1.name AS team1_name, t2.name AS team2_name, tr.title AS tournament_title
             FROM matches m
             JOIN tournaments tr ON m.tournament_id = tr.id
             LEFT JOIN teams t1 ON m.team1_id = t1.id
             LEFT JOIN teams t2 ON m.team2_id = t2.id
             WHERE (m.team1_id = :a OR m.team2_id = :b) AND m.status <> 'bye'
             ORDER BY tr.start_date DESC, m.round_no, m.match_no"
        );
        $stmt->execute([":a" => $teamId, ":b" => $teamId]);
        return $stmt->fetchAll();
    }
}
