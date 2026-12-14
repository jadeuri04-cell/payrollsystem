<?php
class Employee {
    private PDO $conn;
    private string $table = 'employees';

    public function __construct(PDO $db) {
        $this->conn =$db;
    }

    public function getAll(): array {
        $query = "SELECT * FROM " . $this->table . " ORDER BY id ASC";
        $stmt =$this->conn->prepare($query);$stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(string $id, string $name, string$position, string $department, float$basicSalary, float $allowances): bool {$query = "INSERT INTO " . $this->table . " (id, name, position, department, basic_salary, allowances, absent_days, late_minutes, is_paid) 
                  VALUES (:id, :name, :position, :department, :basic_salary, :allowances, 0, 0, 0)";
        
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':id' => $id,
            ':name' => $name,
            ':position' => $position,
            ':department' => $department,
            ':basic_salary' => $basicSalary,
            ':allowances' => $allowances
        ]);
    }

    public function update(string $id, string$name, string $position, string$department, float $basicSalary, float$allowances): bool {
        $query = "UPDATE " . $this->table . " 
                  SET name = :name, 
                      position = :position, 
                      department = :department, 
                      basic_salary = :basic_salary, 
                      allowances = :allowances 
                  WHERE id = :id";
                  
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':id' => $id,
            ':name' => $name,
            ':position' => $position,
            ':department' => $department,
            ':basic_salary' => $basicSalary,
            ':allowances' => $allowances
        ]);
    }

    public function updateAttendanceDeductions(string $id, int $absentDays, int$lateMinutes): bool {
        $query = "UPDATE " . $this->table . " 
                  SET absent_days = :absentDays, late_minutes = :lateMinutes 
                  WHERE id = :id";
                  
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':id' => $id,
            ':absentDays' => $absentDays,
            ':lateMinutes' => $lateMinutes
        ]);
    }

    public function setPaidStatus(string $id, bool$isPaid): bool {
        $query = "UPDATE " . $this->table . " SET is_paid = :is_paid WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':id' => $id,
            ':is_paid' => $isPaid ? 1 : 0
        ]);
    }

    public function delete(string $id): bool {$query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([':id' =>$id]);
    }
}
?>