<?php

class Database {

    private $host = "localhost";
    private $dbname = "clubsphere_db";
    private $username = "root";
    private $password = "";
    public $conn;

    function connect() {

        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->dbname . ";charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            // Never show connection details to visitors; keep them in the server log.
            error_log("ClubSphere DB connection error: " . $e->getMessage());
            http_response_code(500);
            die("Database connection failed. Please check the server configuration.");
        }

        return $this->conn;
    }
}
