<?php

class User {

    public $id;
    public $username;
    public $email;
    public $role;
    public $status;

    private $conn;
    private $table = "users";

    function __construct($db) {
        $this->conn = $db;
    }

    function usernameExists($username) {
        $stmt = $this->conn->prepare("SELECT id FROM users WHERE username = :username LIMIT 1");
        $stmt->execute([":username" => $username]);
        return $stmt->fetch() !== false;
    }

    function register($username, $email, $password) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare(
            "INSERT INTO users (username, email, password_hash, role, status, joined_date)
             VALUES (:username, :email, :password, 'member', 'pending', NOW())"
        );
        return $stmt->execute([":username" => $username, ":email" => $email, ":password" => $hashedPassword]);
    }

    function login($username, $password) {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE username = :username LIMIT 1");
        $stmt->execute([":username" => $username]);
        $userRow = $stmt->fetch();

        if ($userRow && password_verify($password, $userRow["password_hash"])) {
            $this->id = $userRow["id"];
            $this->username = $userRow["username"];
            $this->email = $userRow["email"];
            $this->role = $userRow["role"];
            $this->status = $userRow["status"];
            return true;
        }
        return false;
    }

    function findById($id) {
        $stmt = $this->conn->prepare("SELECT id, username, email, role, status, joined_date FROM users WHERE id = :id LIMIT 1");
        $stmt->execute([":id" => $id]);
        return $stmt->fetch();
    }

    function updateProfile($id, $email) {
        $stmt = $this->conn->prepare("UPDATE users SET email = :email WHERE id = :id");
        return $stmt->execute([":email" => $email, ":id" => $id]);
    }

    /** Verifies the current password, then stores the new one. */
    function changePassword($id, $currentPassword, $newPassword) {
        $stmt = $this->conn->prepare("SELECT password_hash FROM users WHERE id = :id");
        $stmt->execute([":id" => $id]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($currentPassword, $row["password_hash"])) {
            return false;
        }
        return $this->setPassword($id, $newPassword);
    }

    /** Admin-initiated reset (no current password needed). */
    function setPassword($id, $newPassword) {
        $stmt = $this->conn->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
        return $stmt->execute([":hash" => password_hash($newPassword, PASSWORD_DEFAULT), ":id" => $id]);
    }

    function deleteAccount($id) {
        $stmt = $this->conn->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute([":id" => $id]);
    }

    function getProfile($id) {
        $stmt = $this->conn->prepare("SELECT gaming_preferences, in_game_rankings, social_media_links FROM user_profiles WHERE user_id = :id LIMIT 1");
        $stmt->execute([":id" => $id]);
        return $stmt->fetch();
    }

    function updateGamingProfile($id, $preferences, $rankings, $socialLinks) {
        $check = $this->conn->prepare("SELECT id FROM user_profiles WHERE user_id = :id");
        $check->execute([":id" => $id]);

        if ($check->fetch()) {
            $query = "UPDATE user_profiles SET gaming_preferences = :pref, in_game_rankings = :ranks, social_media_links = :social WHERE user_id = :id";
        } else {
            $query = "INSERT INTO user_profiles (user_id, gaming_preferences, in_game_rankings, social_media_links) VALUES (:id, :pref, :ranks, :social)";
        }
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([":id" => $id, ":pref" => $preferences, ":ranks" => $rankings, ":social" => $socialLinks]);
    }

    function getPendingUsers() {
        $stmt = $this->conn->query("SELECT id, username, email, joined_date FROM users WHERE status = 'pending' ORDER BY joined_date ASC");
        return $stmt->fetchAll();
    }

    function getAllApprovedUsers() {
        $stmt = $this->conn->query("SELECT id, username, email, role, joined_date FROM users WHERE status = 'approved' ORDER BY username ASC");
        return $stmt->fetchAll();
    }

    function approveUser($id, $role) {
        $stmt = $this->conn->prepare("UPDATE users SET status = 'approved', role = :role WHERE id = :id");
        return $stmt->execute([":role" => $role, ":id" => $id]);
    }

    function rejectUser($id) {
        $stmt = $this->conn->prepare("UPDATE users SET status = 'rejected' WHERE id = :id AND status = 'pending'");
        return $stmt->execute([":id" => $id]);
    }

    function updateRole($id, $role) {
        $stmt = $this->conn->prepare("UPDATE users SET role = :role WHERE id = :id AND status = 'approved'");
        return $stmt->execute([":role" => $role, ":id" => $id]);
    }

    function countApprovedMembers() {
        return (int) $this->conn->query("SELECT COUNT(*) FROM users WHERE status = 'approved'")->fetchColumn();
    }

    function countAdmins() {
        return (int) $this->conn->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'approved'")->fetchColumn();
    }

    /** Approved users who can borrow club equipment (everyone approved). */
    function getAssignableUsers() {
        return $this->conn->query("SELECT id, username FROM users WHERE status = 'approved' ORDER BY username")->fetchAll();
    }
}
