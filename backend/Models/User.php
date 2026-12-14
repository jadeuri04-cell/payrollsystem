<?php
class User {
    private PDO $conn;
    private string $table = 'users';

    public function __construct(PDO $db) {
        $this->conn =$db;
    }

    public function login(string $username, string$password) {
        $query = "SELECT * FROM " . $this->table . " WHERE LOWER(username) = LOWER(:username) AND password = :password LIMIT 1";
        $stmt =$this->conn->prepare($query);$stmt->bindParam(':username', $username);$stmt->bindParam(':password', $password);$stmt->execute();

        return $stmt->fetch();
    }
}
?>