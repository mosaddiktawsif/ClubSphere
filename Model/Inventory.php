<?php

class Inventory {

    const CONDITIONS = ['New', 'Good', 'Damaged'];

    private $conn;

    function __construct($db) {
        $this->conn = $db;
    }

    function add($name, $serial, $condition) {
        $stmt = $this->conn->prepare(
            "INSERT INTO inventory (item_name, serial_number, condition_status, updated_at) VALUES (:n, :s, :c, NOW())"
        );
        return $stmt->execute([":n" => $name, ":s" => $serial, ":c" => $condition]);
    }

    function serialExists($serial) {
        $stmt = $this->conn->prepare("SELECT id FROM inventory WHERE serial_number = :s LIMIT 1");
        $stmt->execute([":s" => $serial]);
        return $stmt->fetch() !== false;
    }

    /** $userId = null returns the item to storage. */
    function assign($itemId, $userId) {
        $stmt = $this->conn->prepare("UPDATE inventory SET assigned_to = :u, updated_at = NOW() WHERE id = :id");
        return $stmt->execute([":u" => $userId, ":id" => $itemId]);
    }

    function updateCondition($itemId, $condition) {
        $stmt = $this->conn->prepare("UPDATE inventory SET condition_status = :c, updated_at = NOW() WHERE id = :id");
        return $stmt->execute([":c" => $condition, ":id" => $itemId]);
    }

    function getAll() {
        return $this->conn->query(
            "SELECT i.*, u.username AS assigned_name FROM inventory i
             LEFT JOIN users u ON i.assigned_to = u.id ORDER BY i.item_name, i.id"
        )->fetchAll();
    }
}
