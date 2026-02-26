<?php
// ============================================
// Core: Base Model com Multitenant
// ============================================

abstract class BaseModel {
    protected PDO $db;
    protected string $table;
    protected int $tenantId;

    public function __construct(?int $tenantId = null) {
        $this->db = Database::getInstance();
        if ($tenantId !== null) {
            $this->tenantId = $tenantId;
        }
    }

    // ==========================================
    // Métodos protegidos com tenant obrigatório
    // ==========================================

    protected function findAll(string $where = '', array $params = [], string $orderBy = '', int $limit = 0): array {
        $sql = "SELECT * FROM {$this->table} WHERE tenant_id = :tenant_id";
        $params[':tenant_id'] = $this->tenantId;

        if ($where) $sql .= " AND ($where)";
        if ($orderBy) $sql .= " ORDER BY $orderBy";
        if ($limit > 0) $sql .= " LIMIT $limit";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    protected function findOne(string $where, array $params = []): ?array {
        $sql = "SELECT * FROM {$this->table} WHERE tenant_id = :tenant_id AND ($where) LIMIT 1";
        $params[':tenant_id'] = $this->tenantId;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    protected function findById(int $id): ?array {
        return $this->findOne("id = :id", [':id' => $id]);
    }

    protected function insert(array $data): int {
        $data['tenant_id'] = $this->tenantId;
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        $params = [];
        foreach ($data as $k => $v) {
            $params[":$k"] = $v;
        }

        $sql = "INSERT INTO {$this->table} ($columns) VALUES ($placeholders)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$this->db->lastInsertId();
    }

    protected function update(int $id, array $data): bool {
        $sets = [];
        $params = [':id' => $id, ':tenant_id' => $this->tenantId];
        foreach ($data as $k => $v) {
            $sets[] = "$k = :$k";
            $params[":$k"] = $v;
        }
        $sets[] = "updated_at = CURRENT_TIMESTAMP";
        $sql = "UPDATE {$this->table} SET " . implode(', ', $sets) . " WHERE id = :id AND tenant_id = :tenant_id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    protected function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id AND tenant_id = :tenant_id");
        return $stmt->execute([':id' => $id, ':tenant_id' => $this->tenantId]);
    }

    protected function count(string $where = '', array $params = []): int {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE tenant_id = :tenant_id";
        $params[':tenant_id'] = $this->tenantId;
        if ($where) $sql .= " AND ($where)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    protected function query(string $sql, array $params = []): array {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    protected function queryOne(string $sql, array $params = []): ?array {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    protected function queryValue(string $sql, array $params = []): mixed {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }
}
