<?php
class Tournament {

    const STATUSES = ['upcoming', 'ongoing', 'completed'];

    private $conn;

    function __construct($db) {
        $this->conn = $db;
    }

    function createTournament($title, $gameType, $startDate, $endDate, $prizePool, $region, $rules, $createdBy) {
        $stmt = $this->conn->prepare(
            "INSERT INTO tournaments (title, game_type, start_date, end_date, prize_pool, region, rules, status, created_by)
             VALUES (:title, :game_type, :start_date, :end_date, :prize_pool, :region, :rules, 'upcoming', :created_by)"
        );
        return $stmt->execute([
            ":title" => $title, ":game_type" => $gameType, ":start_date" => $startDate, ":end_date" => $endDate,
            ":prize_pool" => $prizePool, ":region" => $region, ":rules" => $rules, ":created_by" => $createdBy,
        ]);
    }

    function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM tournaments WHERE id = :id LIMIT 1");
        $stmt->execute([":id" => $id]);
        return $stmt->fetch();
    }

    function getAllTournaments() {
        return $this->conn->query("SELECT * FROM tournaments ORDER BY start_date DESC, id DESC")->fetchAll();
    }

    function updateStatus($id, $status) {
        $stmt = $this->conn->prepare("UPDATE tournaments SET status = :status WHERE id = :id");
        return $stmt->execute([":status" => $status, ":id" => $id]);
    }

    /** Tournaments that have not started yet and still accept registrations. */
    function getUpcomingTournaments() {
        return $this->conn->query(
            "SELECT * FROM tournaments WHERE status = 'upcoming' AND end_date >= CURDATE() ORDER BY start_date ASC"
        )->fetchAll();
    }

    /* ---------- Registrations ---------- */

    function registerTeam($tournamentId, $teamId) {
        $stmt = $this->conn->prepare(
            "INSERT INTO tournament_registrations (tournament_id, team_id, status, registered_at) VALUES (:t, :team, 'pending', NOW())"
        );
        return $stmt->execute([":t" => $tournamentId, ":team" => $teamId]);
    }

    function getRegistration($tournamentId, $teamId) {
        $stmt = $this->conn->prepare("SELECT * FROM tournament_registrations WHERE tournament_id = :t AND team_id = :team LIMIT 1");
        $stmt->execute([":t" => $tournamentId, ":team" => $teamId]);
        return $stmt->fetch();
    }

    function getRegistrations($tournamentId) {
        $stmt = $this->conn->prepare(
            "SELECT r.*, t.name AS team_name, u.username AS captain_name,
                    1 + (SELECT COUNT(*) FROM team_applications ta WHERE ta.team_id = t.id AND ta.status = 'accepted') AS roster_size
             FROM tournament_registrations r
             JOIN teams t ON r.team_id = t.id
             JOIN users u ON t.captain_id = u.id
             WHERE r.tournament_id = :t ORDER BY r.registered_at, r.id"
        );
        $stmt->execute([":t" => $tournamentId]);
        return $stmt->fetchAll();
    }

    function getTeamRegistrations($teamId) {
        $stmt = $this->conn->prepare(
            "SELECT r.*, tr.title, tr.game_type, tr.start_date, tr.status AS tournament_status
             FROM tournament_registrations r JOIN tournaments tr ON r.tournament_id = tr.id
             WHERE r.team_id = :team ORDER BY tr.start_date DESC"
        );
        $stmt->execute([":team" => $teamId]);
        return $stmt->fetchAll();
    }

    function setRegistrationStatus($registrationId, $status) {
        $stmt = $this->conn->prepare("UPDATE tournament_registrations SET status = :s WHERE id = :id");
        return $stmt->execute([":s" => $status, ":id" => $registrationId]);
    }

    function withdrawRegistration($tournamentId, $teamId) {
        $stmt = $this->conn->prepare(
            "DELETE FROM tournament_registrations WHERE tournament_id = :t AND team_id = :team AND status = 'pending'"
        );
        return $stmt->execute([":t" => $tournamentId, ":team" => $teamId]);
    }

    /** Approved team ids in registration order (used to seed the bracket). */
    function getApprovedTeamIds($tournamentId) {
        $stmt = $this->conn->prepare(
            "SELECT team_id FROM tournament_registrations WHERE tournament_id = :t AND status = 'approved' ORDER BY registered_at, id"
        );
        $stmt->execute([":t" => $tournamentId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
}
