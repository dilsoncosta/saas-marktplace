<?php
// ============================================
// Model: Company (Tenant) — v2
// ============================================

class CompanyModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    // ==========================================
    // CREATE
    // ==========================================
    public function create(array $data): int {
        $stmt = $this->db->prepare("
            INSERT INTO companies
                (name, cnpj, email, phone, password, plan, status,
                 subscription_start, subscription_end,
                 subscription_type, subscription_period, subscription_status,
                 email_confirmed, confirm_token)
            VALUES
                (:name,:cnpj,:email,:phone,:password,'free','active',
                 date('now'), date('now','+30 days'),
                 'trial','monthly','active',
                 0, :confirm_token)
        ");
        $token = bin2hex(random_bytes(24));
        $stmt->execute([
            ':name'          => $data['name'],
            ':cnpj'          => $data['cnpj'] ?? null,
            ':email'         => $data['email'],
            ':phone'         => $data['phone'] ?? null,
            ':password'      => password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
            ':confirm_token' => $token,
        ]);
        return (int)$this->db->lastInsertId();
    }

    // ==========================================
    // READ
    // ==========================================
    public function findByEmail(string $email): ?array {
        $stmt = $this->db->prepare("SELECT * FROM companies WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch() ?: null;
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM companies WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function findByCnpj(string $cnpj): ?array {
        $clean = preg_replace('/\D/', '', $cnpj);
        $stmt  = $this->db->prepare(
            "SELECT * FROM companies WHERE REPLACE(REPLACE(REPLACE(REPLACE(cnpj,'.',''),'/',''),'-',''),' ','') = :cnpj LIMIT 1"
        );
        $stmt->execute([':cnpj' => $clean]);
        return $stmt->fetch() ?: null;
    }

    public function emailExists(string $email, int $excludeId = 0): bool {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM companies WHERE email = :email AND id != :id");
        $stmt->execute([':email' => $email, ':id' => $excludeId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function cnpjExists(string $cnpj, int $excludeId = 0): bool {
        $clean = preg_replace('/\D/', '', $cnpj);
        if (strlen($clean) < 14) return false;
        $stmt  = $this->db->prepare(
            "SELECT COUNT(*) FROM companies WHERE REPLACE(REPLACE(REPLACE(REPLACE(cnpj,'.',''),'/',''),'-',''),' ','') = :cnpj AND id != :id"
        );
        $stmt->execute([':cnpj' => $clean, ':id' => $excludeId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function getAll(): array {
        $stmt = $this->db->query("SELECT * FROM companies ORDER BY created_at DESC");
        return $stmt->fetchAll();
    }

    public function getWithExpiredSubscription(): array {
        $stmt = $this->db->query("
            SELECT * FROM companies
            WHERE subscription_status = 'active'
              AND subscription_end < date('now')
              AND status = 'active'
        ");
        return $stmt->fetchAll();
    }

    // ==========================================
    // AUTH
    // ==========================================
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

    // ==========================================
    // RESET PASSWORD
    // ==========================================
    public function setResetToken(int $id, string $token): void {
        // Usar gmdate() para gerar expiração em UTC (SQLite CURRENT_TIMESTAMP também é UTC)
        $expires = gmdate('Y-m-d H:i:s', time() + 3600);
        $this->db->prepare(
            "UPDATE companies SET reset_token = :token, reset_token_expires = :expires WHERE id = :id"
        )->execute([':token' => $token, ':expires' => $expires, ':id' => $id]);
    }

    public function findByResetToken(string $token): ?array {
        // datetime('now') retorna UTC no SQLite — compatível com gmdate() usado no setResetToken
        $stmt = $this->db->prepare("
            SELECT * FROM companies
            WHERE reset_token = :token
              AND reset_token_expires > datetime('now')
            LIMIT 1
        ");
        $stmt->execute([':token' => $token]);
        return $stmt->fetch() ?: null;
    }

    public function resetPassword(int $id, string $newPassword): void {
        $this->db->prepare("
            UPDATE companies
            SET password = :password, reset_token = NULL, reset_token_expires = NULL
            WHERE id = :id
        ")->execute([
            ':password' => password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]),
            ':id'       => $id,
        ]);
    }

    // ==========================================
    // UPDATE — perfil e assinatura
    // ==========================================
    public function updateProfile(int $id, array $data): bool {
        $sets   = [];
        $params = [':id' => $id];

        $allowed = ['name','cnpj','phone','email','avatar_path'];
        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $sets[]          = "$field = :$field";
                $params[":$field"] = $data[$field];
            }
        }

        if (empty($sets)) return false;
        $sets[] = "updated_at = CURRENT_TIMESTAMP";

        $stmt = $this->db->prepare(
            "UPDATE companies SET " . implode(', ', $sets) . " WHERE id = :id"
        );
        return $stmt->execute($params);
    }

    public function updateSubscription(int $id, array $data): bool {
        $allowed = ['subscription_start','subscription_end','subscription_type',
                    'subscription_period','subscription_status','plan','status'];
        $sets    = [];
        $params  = [':id' => $id];

        foreach ($allowed as $f) {
            if (array_key_exists($f, $data)) {
                $sets[]       = "$f = :$f";
                $params[":$f"] = $data[$f];
            }
        }

        if (empty($sets)) return false;
        $sets[] = "updated_at = CURRENT_TIMESTAMP";

        return $this->db->prepare(
            "UPDATE companies SET " . implode(', ', $sets) . " WHERE id = :id"
        )->execute($params);
    }

    public function expireSubscription(int $id): void {
        $this->db->prepare("
            UPDATE companies
            SET subscription_status = 'expired',
                last_expiry_notif   = CURRENT_TIMESTAMP,
                updated_at          = CURRENT_TIMESTAMP
            WHERE id = :id
        ")->execute([':id' => $id]);
    }

    public function updatePassword(int $id, string $newPassword): void {
        $this->db->prepare(
            "UPDATE companies SET password = :pwd, updated_at = CURRENT_TIMESTAMP WHERE id = :id"
        )->execute([':pwd' => password_hash($newPassword, PASSWORD_BCRYPT, ['cost'=>12]), ':id' => $id]);
    }
}
