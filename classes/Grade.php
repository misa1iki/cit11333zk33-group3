<?php
// ============================================================
//  classes/Grade.php
//  Full CRUD for the grades table with pagination support.
// ============================================================

class Grade extends BaseModel {
    protected $table = 'grades';

    // Get paginated grades for a specific user
    public function getByUser($user_id, $limit = 5, $offset = 0) {
        $sql  = "SELECT * FROM {$this->table} WHERE user_id = :user_id ORDER BY id DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit',   $limit,   PDO::PARAM_INT);
        $stmt->bindValue(':offset',  $offset,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Total count for pagination
    public function countByUser($user_id) {
        $sql  = "SELECT COUNT(*) FROM {$this->table} WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':user_id' => $user_id]);
        return (int) $stmt->fetchColumn();
    }

    // Stats: avg, highest, lowest for the student
    public function statsByUser($user_id) {
        $sql  = "SELECT ROUND(AVG(grade),1) AS avg_grade, MAX(grade) AS highest, MIN(grade) AS lowest
                 FROM {$this->table} WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':user_id' => $user_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create($data) {
        return $this->db->table($this->table)->insert($data);
    }

    public function update($id, $data) {
        return $this->db->table($this->table)->update($data, $id);
    }
}
