<?php

class TeamModel {
    private $conn;

    function __construct($db) {
        $this->conn = $db;
    }

    /* ---------- Teams ---------- */

    function createTeam($name, $captainId) {
        $stmt = $this->conn->prepare("INSERT INTO teams (name, captain_id) VALUES (:name, :cap)");
        return $stmt->execute([":name" => $name, ":cap" => $captainId]);
    }

    function nameExists($name) {
        $stmt = $this->conn->prepare("SELECT id FROM teams WHERE name = :n LIMIT 1");
        $stmt->execute([":n" => $name]);
        return $stmt->fetch() !== false;
    }

    function getAllTeams() {
        return $this->conn->query(
            "SELECT t.*, u.username AS captain_name,
                    1 + (SELECT COUNT(*) FROM team_applications ta WHERE ta.team_id = t.id AND ta.status = 'accepted') AS member_count
             FROM teams t JOIN users u ON t.captain_id = u.id
             ORDER BY t.name ASC"
        )->fetchAll();
    }

    function getTeamById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM teams WHERE id = :id LIMIT 1");
        $stmt->execute([":id" => $id]);
        return $stmt->fetch();
    }

    function getTeamByCaptain($captainId) {
        $stmt = $this->conn->prepare("SELECT * FROM teams WHERE captain_id = :id LIMIT 1");
        $stmt->execute([":id" => $captainId]);
        return $stmt->fetch();
    }

    /** The team a user belongs to: the one they captain, or the one that accepted them. */
    function getUserTeam($userId) {
        $own = $this->getTeamByCaptain($userId);
        if ($own) {
            return $own;
        }
        $stmt = $this->conn->prepare(
            "SELECT t.* FROM teams t
             JOIN team_applications ta ON t.id = ta.team_id
             WHERE ta.user_id = :uid AND ta.status = 'accepted' LIMIT 1"
        );
        $stmt->execute([":uid" => $userId]);
        return $stmt->fetch();
    }

    /** Win/draw/loss ranking of all teams. */
    function getLeaderboard($limit = 10) {
        $stmt = $this->conn->prepare(
            "SELECT id, name, stats_w, stats_d, stats_l FROM teams
             ORDER BY stats_w DESC, stats_l ASC, name ASC LIMIT :lim"
        );
        $stmt->bindValue(":lim", (int) $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    function recordResult($winnerId, $loserId) {
        $this->conn->prepare("UPDATE teams SET stats_w = stats_w + 1 WHERE id = :id")->execute([":id" => $winnerId]);
        $this->conn->prepare("UPDATE teams SET stats_l = stats_l + 1 WHERE id = :id")->execute([":id" => $loserId]);
    }

    function addAchievement($teamId, $text) {
        $stmt = $this->conn->prepare(
            "UPDATE teams SET achievements = CASE WHEN achievements IS NULL OR achievements = '' THEN :t1
                                                 ELSE CONCAT(achievements, ', ', :t2) END WHERE id = :id"
        );
        return $stmt->execute([":t1" => $text, ":t2" => $text, ":id" => $teamId]);
    }

    /* ---------- Applications / roster ---------- */

    function applyToTeam($userId, $teamId) {
        $stmt = $this->conn->prepare(
            "INSERT INTO team_applications (team_id, user_id, status, applied_at) VALUES (:team_id, :user_id, 'pending', NOW())"
        );
        return $stmt->execute([":team_id" => $teamId, ":user_id" => $userId]);
    }

    /** Latest application status for this user/team, or null if none. */
    function getApplicationStatus($userId, $teamId) {
        $stmt = $this->conn->prepare(
            "SELECT status FROM team_applications WHERE user_id = :u AND team_id = :t ORDER BY applied_at DESC, id DESC LIMIT 1"
        );
        $stmt->execute([":u" => $userId, ":t" => $teamId]);
        $row = $stmt->fetch();
        return $row ? $row['status'] : null;
    }

    function getPendingApplications($teamId) {
        $stmt = $this->conn->prepare(
            "SELECT ta.id, ta.applied_at, u.id AS user_id, u.username, u.email,
                    p.in_game_rankings, p.gaming_preferences
             FROM team_applications ta
             JOIN users u ON ta.user_id = u.id
             LEFT JOIN user_profiles p ON p.user_id = u.id
             WHERE ta.team_id = :t AND ta.status = 'pending' ORDER BY ta.applied_at"
        );
        $stmt->execute([":t" => $teamId]);
        return $stmt->fetchAll();
    }

    function getApplication($appId, $teamId) {
        $stmt = $this->conn->prepare("SELECT * FROM team_applications WHERE id = :id AND team_id = :t LIMIT 1");
        $stmt->execute([":id" => $appId, ":t" => $teamId]);
        return $stmt->fetch();
    }

    function respondToApplication($appId, $teamId, $status) {
        $stmt = $this->conn->prepare(
            "UPDATE team_applications SET status = :s WHERE id = :id AND team_id = :t AND status = 'pending'"
        );
        return $stmt->execute([":s" => $status, ":id" => $appId, ":t" => $teamId]);
    }

    /** Accepted players (the captain is not included). */
    function getMembers($teamId) {
        $stmt = $this->conn->prepare(
            "SELECT u.id, u.username, u.email, p.in_game_rankings
             FROM team_applications ta
             JOIN users u ON ta.user_id = u.id
             LEFT JOIN user_profiles p ON p.user_id = u.id
             WHERE ta.team_id = :t AND ta.status = 'accepted' ORDER BY u.username"
        );
        $stmt->execute([":t" => $teamId]);
        return $stmt->fetchAll();
    }

    function removeMember($teamId, $userId) {
        $stmt = $this->conn->prepare(
            "DELETE FROM team_applications WHERE team_id = :t AND user_id = :u AND status = 'accepted'"
        );
        return $stmt->execute([":t" => $teamId, ":u" => $userId]);
    }

    /** Member leaves their own team. */
    function leaveTeam($userId) {
        $stmt = $this->conn->prepare("DELETE FROM team_applications WHERE user_id = :u AND status = 'accepted'");
        return $stmt->execute([":u" => $userId]);
    }
}
