<?php

class ClubFund {

    private $conn;

    function __construct($db) {
        $this->conn = $db;
    }

    function addTransaction($type, $description, $amount, $createdBy) {
        $stmt = $this->conn->prepare(
            "INSERT INTO club_fund (type, description, amount, transaction_date, created_by)
             VALUES (:type, :description, :amount, NOW(), :created_by)"
        );
        return $stmt->execute([":type" => $type, ":description" => $description, ":amount" => $amount, ":created_by" => $createdBy]);
    }

    function getAllTransactions() {
        $stmt = $this->conn->query(
            "SELECT cf.*, u.username AS logged_by
             FROM club_fund cf LEFT JOIN users u ON cf.created_by = u.id
             ORDER BY cf.transaction_date DESC, cf.id DESC"
        );
        return $stmt->fetchAll();
    }

    /** Totals used for the financial summary. */
    function getSummary() {
        $row = $this->conn->query(
            "SELECT
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS total_income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense
             FROM club_fund"
        )->fetch();
        $row["balance"] = $row["total_income"] - $row["total_expense"];
        return $row;
    }

    function getBalance() {
        return $this->getSummary()["balance"];
    }

    /** Income/expense totals per month, newest first (for the summary table). */
    function getMonthlySummary($limit = 12) {
        $stmt = $this->conn->prepare(
            "SELECT DATE_FORMAT(transaction_date, '%Y-%m') AS month,
                    SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) AS income,
                    SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) AS expense
             FROM club_fund GROUP BY month ORDER BY month DESC LIMIT :lim"
        );
        $stmt->bindValue(":lim", (int) $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
