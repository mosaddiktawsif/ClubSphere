<?php

class Announcement {

    private $conn;

    function __construct($db) {
        $this->conn = $db;
    }

    function create($title, $content, $postedBy) {
        $stmt = $this->conn->prepare(
            "INSERT INTO announcements (title, content, posted_by, created_at) VALUES (:title, :content, :by, NOW())"
        );
        return $stmt->execute([":title" => $title, ":content" => $content, ":by" => $postedBy]);
    }

    function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM announcements WHERE id = :id");
        return $stmt->execute([":id" => $id]);
    }

    function getRecent($limit = 10) {
        $stmt = $this->conn->prepare(
            "SELECT a.*, u.username AS author FROM announcements a
             LEFT JOIN users u ON a.posted_by = u.id
             ORDER BY a.created_at DESC, a.id DESC LIMIT :lim"
        );
        $stmt->bindValue(":lim", (int) $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
