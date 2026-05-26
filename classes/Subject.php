<?php
// ============================================================
//  classes/Subject.php
//  Full CRUD for the subjects table with pagination support.
// ============================================================

class Subject extends BaseModel {
    protected $table = 'subjects';

    // Get paginated subjects for a specific user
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

    public function create($data) {
        return $this->db->table($this->table)->insert($data);
    }

    public function update($id, $data) {
        return $this->db->table($this->table)->update($data, $id);
    }
}
