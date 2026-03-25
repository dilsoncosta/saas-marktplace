<?php
// ============================================
// Model: Admin (Painel Administrativo)
// ============================================

class AdminModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function findByEmail(string $email): ?array {
        $stmt = $this->db->prepare("SELECT * FROM admins WHERE email = :email AND status = 'active' LIMIT 1");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM admins WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function verifyPassword(string $email, string $password): ?array {
        $admin = $this->findByEmail($email);
        if (!$admin) return null;
        if (!password_verify($password, $admin['password'])) return null;
        return $admin;
    }

    public function updateLastLogin(int $id): void {
        $this->db->prepare("UPDATE admins SET last_login = CURRENT_TIMESTAMP WHERE id = :id")
                 ->execute([':id' => $id]);
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare("
            INSERT INTO admins (name, email, password, role, status)
            VALUES (:name, :email, :password, :role, 'active')
        ");
        $stmt->execute([
            ':name'     => $data['name'],
            ':email'    => $data['email'],
            ':password' => password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
            ':role'     => $data['role'] ?? 'admin',
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function getAll(): array {
        $stmt = $this->db->query("SELECT * FROM admins ORDER BY created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function emailExists(string $email, int $excludeId = 0): bool {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM admins WHERE email = :email AND id != :id");
        $stmt->execute([':email' => $email, ':id' => $excludeId]);
        return (int)$stmt->fetchColumn() > 0;
    }
}
