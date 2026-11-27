<?php

class ScoreSubmission {

    private $conn;

    function __construct($db) {
        $this->conn = $db;
    }

    function create($matchId, $teamId, $userId, $score1, $score2, $proofFile) {
        $stmt = $this->conn->prepare(
            "INSERT INTO match_submissions (match_id, team_id, submitted_by, score1, score2, proof_image, status, submitted_at)
             VALUES (:m, :t, :u, :s1, :s2, :p, 'pending', NOW())"
        );
        return $stmt->execute([":m" => $matchId, ":t" => $teamId, ":u" => $userId, ":s1" => $score1, ":s2" => $score2, ":p" => $proofFile]);
    }

    function hasPending($matchId, $teamId) {
        $stmt = $this->conn->prepare("SELECT id FROM match_submissions WHERE match_id = :m AND team_id = :t AND status = 'pending' LIMIT 1");
        $stmt->execute([":m" => $matchId, ":t" => $teamId]);
        return $stmt->fetch() !== false;
    }

    function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM match_submissions WHERE id = :id LIMIT 1");
        $stmt->execute([":id" => $id]);
        return $stmt->fetch();
    }

    function getPending() {
        return $this->conn->query(
            "SELECT s.*, m.round_no, m.match_no, m.team1_id, m.team2_id, m.status AS match_status,
                    t1.name AS team1_name, t2.name AS team2_name, st.name AS submitted_team,
                    tr.title AS tournament_title, u.username AS submitted_by_name
             FROM match_submissions s
             JOIN matches m ON s.match_id = m.id
             JOIN tournaments tr ON m.tournament_id = tr.id
             LEFT JOIN teams t1 ON m.team1_id = t1.id
             LEFT JOIN teams t2 ON m.team2_id = t2.id
             JOIN teams st ON s.team_id = st.id
             LEFT JOIN users u ON s.submitted_by = u.id
             WHERE s.status = 'pending' ORDER BY s.submitted_at"
        )->fetchAll();
    }

    function getByTeam($teamId, $limit = 15) {
        $stmt = $this->conn->prepare(
            "SELECT s.*, m.round_no, m.match_no, t1.name AS team1_name, t2.name AS team2_name, tr.title AS tournament_title
             FROM match_submissions s
             JOIN matches m ON s.match_id = m.id
             JOIN tournaments tr ON m.tournament_id = tr.id
             LEFT JOIN teams t1 ON m.team1_id = t1.id
             LEFT JOIN teams t2 ON m.team2_id = t2.id
             WHERE s.team_id = :t ORDER BY s.submitted_at DESC LIMIT :lim"
        );
        $stmt->bindValue(":t", $teamId, PDO::PARAM_INT);
        $stmt->bindValue(":lim", (int) $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    function setStatus($id, $status, $reviewerId) {
        $stmt = $this->conn->prepare(
            "UPDATE match_submissions SET status = :s, reviewed_by = :r, reviewed_at = NOW() WHERE id = :id AND status = 'pending'"
        );
        return $stmt->execute([":s" => $status, ":r" => $reviewerId, ":id" => $id]);
    }

    /** After a result is official, any other pending evidence for the same match is moot. */
    function rejectOtherPending($matchId, $exceptId, $reviewerId) {
        $stmt = $this->conn->prepare(
            "UPDATE match_submissions SET status = 'rejected', reviewed_by = :r, reviewed_at = NOW()
             WHERE match_id = :m AND status = 'pending' AND id <> :id"
        );
        return $stmt->execute([":r" => $reviewerId, ":m" => $matchId, ":id" => $exceptId]);
    }
}
