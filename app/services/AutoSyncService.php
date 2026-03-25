<?php
// ============================================
// Service: AutoSyncService
// Gerencia sincronização automática do Bling.
//
// Fluxo:
//   - PM2 chama cron/run.php a cada 60s via worker.js
//   - run.php verifica quais tenants precisam de sync
//   - acquireLock() grava started_at + running=1
//   - releaseLock() grava running=0 + last_run (UTC)
//   - releaseStaleLocksAll() libera locks presos há
//     mais de 10 min (baseado em started_at)
//   - cleanup_lock.php é chamado pelo worker.js
//     após matar o PHP por timeout
// ============================================

class AutoSyncService {

    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    // ==========================================
    // Verificar quais tenants precisam de sync
    // ==========================================
    public function getTenantsNeedingSync(): array {
        $sql = "
            SELECT
                bi.tenant_id,
                bi.auto_sync_interval,
                bi.auto_sync_last_run,
                bi.auto_sync_running,
                bi.last_sync_at
            FROM bling_integrations bi
            WHERE bi.status IN ('active', 'error')
              AND bi.auto_sync_enabled = 1
              AND bi.access_token IS NOT NULL
              AND bi.access_token != ''
              AND bi.auto_sync_running = 0
              AND (
                bi.auto_sync_last_run IS NULL
                OR datetime(bi.auto_sync_last_run, '+' || bi.auto_sync_interval || ' minutes') <= datetime('now')
              )
        ";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // ==========================================
    // Adquirir lock para um tenant
    // Grava started_at para detectar travamentos
    // ==========================================
    public function acquireLock(int $tenantId): bool {
        $nowUtc = gmdate('Y-m-d H:i:s');
        $stmt = $this->db->prepare("
            UPDATE bling_integrations
            SET auto_sync_running    = 1,
                auto_sync_started_at = :now
            WHERE tenant_id = :tid
              AND auto_sync_running = 0
        ");
        $stmt->execute([':now' => $nowUtc, ':tid' => $tenantId]);
        return $stmt->rowCount() > 0;
    }

    // ==========================================
    // Liberar lock e registrar timestamp (UTC)
    // ==========================================
    public function releaseLock(int $tenantId, ?string $error = null): void {
        $nowUtc = gmdate('Y-m-d H:i:s');
        $stmt = $this->db->prepare("
            UPDATE bling_integrations
            SET auto_sync_running    = 0,
                auto_sync_last_run   = :now,
                auto_sync_started_at = NULL,
                error_message        = :error
            WHERE tenant_id = :tid
        ");
        $stmt->execute([
            ':now'   => $nowUtc,
            ':tid'   => $tenantId,
            ':error' => $error,
        ]);
    }

    // ==========================================
    // Liberar locks travados há mais de 10 min
    // Usa started_at — não depende de last_run
    // Chamado no início de todo run do cron
    // ==========================================
    public function releaseStaleLocksAll(): void {
        // Locks ativos há mais de 10 minutos são considerados travados
        $threshold = gmdate('Y-m-d H:i:s', time() - 600);
        $stmt = $this->db->prepare("
            UPDATE bling_integrations
            SET auto_sync_running    = 0,
                auto_sync_started_at = NULL
            WHERE auto_sync_running = 1
              AND (
                auto_sync_started_at IS NULL
                OR auto_sync_started_at <= :threshold
              )
        ");
        $stmt->execute([':threshold' => $threshold]);
    }

    // ==========================================
    // Salvar configuração de auto-sync
    // ==========================================
    public static function saveConfig(int $tenantId, bool $enabled, int $intervalMinutes): void {
        $pdo = Database::getInstance();
        $pdo->prepare("
            UPDATE bling_integrations
            SET auto_sync_enabled  = :enabled,
                auto_sync_interval = :interval
            WHERE tenant_id = :tid
        ")->execute([
            ':enabled'  => $enabled ? 1 : 0,
            ':interval' => max(15, min(1440, $intervalMinutes)),
            ':tid'      => $tenantId,
        ]);
    }

    // ==========================================
    // Status do auto-sync para um tenant
    // Retorna horários já convertidos para Brasília
    // ==========================================
    public static function getStatus(int $tenantId): array {
        $pdo  = Database::getInstance();
        $stmt = $pdo->prepare("
            SELECT auto_sync_enabled, auto_sync_interval,
                   auto_sync_last_run, auto_sync_running,
                   auto_sync_started_at
            FROM bling_integrations
            WHERE tenant_id = :tid
        ");
        $stmt->execute([':tid' => $tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return ['enabled' => false, 'interval' => 60, 'last_run' => null, 'running' => false, 'next_run' => null];
        }

        $lastRunUtc = $row['auto_sync_last_run']; // UTC no banco
        $interval   = (int)($row['auto_sync_interval'] ?? 60);

        // Converter UTC → Brasília (timezone já definido em config/app.php)
        if ($lastRunUtc) {
            $lastRunTs = strtotime($lastRunUtc . ' UTC');
            $lastRun   = date('Y-m-d H:i:s', $lastRunTs);
            $nextRun   = date('Y-m-d H:i:s', $lastRunTs + ($interval * 60));
        } else {
            $lastRun = null;
            $nextRun = 'Próxima requisição';
        }

        return [
            'enabled'  => (bool)$row['auto_sync_enabled'],
            'interval' => $interval,
            'last_run' => $lastRun,
            'running'  => (bool)$row['auto_sync_running'],
            'next_run' => $nextRun,
        ];
    }
}
