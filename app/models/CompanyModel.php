<?php
// ============================================
// Model: Company (Tenant)
// ============================================

class CompanyModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare("
            INSERT INTO companies (name, cnpj, email, password, plan, status)
            VALUES (:name, :cnpj, :email, :password, :plan, 'active')
        ");
        $stmt->execute([
            ':name'     => $data['name'],
            ':cnpj'     => $data['cnpj'] ?? null,
            ':email'    => $data['email'],
            ':password' => password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
            ':plan'     => $data['plan'] ?? 'free',
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function findByEmail(string $email): ?array {
        $stmt = $this->db->prepare("SELECT * FROM companies WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM companies WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function emailExists(string $email): bool {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM companies WHERE email = :email");
        $stmt->execute([':email' => $email]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function verifyPassword(string $email, string $password): ?array {
        $company = $this->findByEmail($email);
        if (!$company) return null;
        if (!password_verify($password, $company['password'])) return null;
        if ($company['status'] !== 'active') return null;
        return $company;
    }

    public function updateLastLogin(int $id): void {
        $this->db->prepare("UPDATE companies SET updated_at = CURRENT_TIMESTAMP WHERE id = :id")
                 ->execute([':id' => $id]);
    }

    public function setResetToken(int $id, string $token): void {
        $expires = date('Y-m-d H:i:s', time() + 3600);
        $this->db->prepare("UPDATE companies SET reset_token = :token, reset_token_expires = :expires WHERE id = :id")
                 ->execute([':token' => $token, ':expires' => $expires, ':id' => $id]);
    }

    public function findByResetToken(string $token): ?array {
        $stmt = $this->db->prepare("
            SELECT * FROM companies 
            WHERE reset_token = :token 
              AND reset_token_expires > CURRENT_TIMESTAMP 
            LIMIT 1
        ");
        $stmt->execute([':token' => $token]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function resetPassword(int $id, string $newPassword): void {
        $this->db->prepare("
            UPDATE companies 
            SET password = :password, reset_token = NULL, reset_token_expires = NULL 
            WHERE id = :id
        ")->execute([
            ':password' => password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]),
            ':id' => $id,
        ]);
    }

    public function updatePlan(int $id, string $plan): void {
        $this->db->prepare("UPDATE companies SET plan = :plan WHERE id = :id")
                 ->execute([':plan' => $plan, ':id' => $id]);
    }
}
