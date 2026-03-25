<?php
// ============================================
// Service: AutoSyncService
// Pseudo-cron interno — roda sincronização do
// Bling automaticamente em background.
//
// Estratégia:
//   - Chamado em cada requisição HTTP via hook
//   - Verifica se passaram X minutos desde o
//     último sync de cada tenant ativo
//   - Dispara php8.2 cron/run.php em background
//     via exec() para não bloquear a resposta
//   - Lock (auto_sync_running) evita execuções
//     simultâneas por tenant
// ============================================

class AutoSyncService {

    private PDO $db;

    // Intervalo mínimo entre checks (segundos)
    // Evita verificar o banco a cada requisição
    const CHECK_LOCK_FILE = '/tmp/sellsense_autosync_last_check';
    const CHECK_INTERVAL  = 60; // checar no máx 1x por minuto

    public function __construct() {
        $this->db = Database::getInstance();
    }

    // ==========================================
    // Hook chamado em cada requisição HTTP
    // Roda rápido — só dispara se necessário
    // ==========================================
    public static function tick(): void {
        // Verificar se passou tempo suficiente desde o último check
        // (evita hit no banco em cada request)
        $lockFile = self::CHECK_LOCK_FILE;
        $now      = time();

        if (file_exists($lockFile)) {
            $lastCheck = (int)file_get_contents($lockFile);
            if (($now - $lastCheck) < self::CHECK_INTERVAL) {
                return; // Ainda não é hora de checar
            }
        }

        // Atualizar timestamp do check
        @file_put_contents($lockFile, $now);

        // Rodar verificação em background (não bloqueia resposta HTTP)
        $phpBin  = PHP_BINARY;
        $script  = dirname(__DIR__, 2) . '/cron/run.php';
        $logFile = dirname(__DIR__, 2) . '/logs/autosync.log';

        if (file_exists($script)) {
            // exec() com & — dispara em background e retorna imediatamente
            $cmd = "{$phpBin} {$script} >> {$logFile} 2>&1 &";
            @exec($cmd);
        }
    }

    // ==========================================
    // Verificar quais tenants precisam de sync
    // Chamado pelo cron/run.php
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
    // ==========================================
    public function acquireLock(int $tenantId): bool {
        // Tentativa atômica: só atualiza se ainda não está rodando
        $stmt = $this->db->prepare("
            UPDATE bling_integrations
            SET auto_sync_running = 1
            WHERE tenant_id = :tid
              AND auto_sync_running = 0
        ");
        $stmt->execute([':tid' => $tenantId]);
        return $stmt->rowCount() > 0;
    }

    // ==========================================
    // Liberar lock e registrar timestamp
    // Usa gmdate() para garantir UTC (consistente
    // com datetime('now') do SQLite)
    // ==========================================
    public function releaseLock(int $tenantId, ?string $error = null): void {
        $nowUtc = gmdate('Y-m-d H:i:s');
        $stmt = $this->db->prepare("
            UPDATE bling_integrations
            SET auto_sync_running  = 0,
                auto_sync_last_run = :now,
                error_message      = :error
            WHERE tenant_id = :tid
        ");
        $stmt->execute([
            ':now'   => $nowUtc,
            ':tid'   => $tenantId,
            ':error' => $error,
        ]);
    }

    // ==========================================
    // Forçar release de locks travados
    // (segurança: libera locks > 30 min)
    // Usa threshold absoluto baseado em now() UTC
    // para não depender de auto_sync_last_run
    // ==========================================
    public function releaseStaleLocksAll(): void {
        // Threshold: 30 minutos atrás em UTC
        $threshold = gmdate('Y-m-d H:i:s', time() - 1800);
        $stmt = $this->db->prepare("
            UPDATE bling_integrations
            SET auto_sync_running = 0
            WHERE auto_sync_running = 1
              AND (auto_sync_last_run IS NULL OR auto_sync_last_run <= :threshold)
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
            ':interval' => max(15, min(1440, $intervalMinutes)), // entre 15min e 24h
            ':tid'      => $tenantId,
        ]);
    }

    // ==========================================
    // Status do auto-sync para um tenant
    // ==========================================
    public static function getStatus(int $tenantId): array {
        $pdo  = Database::getInstance();
        $stmt = $pdo->prepare("
            SELECT auto_sync_enabled, auto_sync_interval, auto_sync_last_run, auto_sync_running
            FROM bling_integrations
            WHERE tenant_id = :tid
        ");
        $stmt->execute([':tid' => $tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return ['enabled' => false, 'interval' => 60, 'last_run' => null, 'running' => false, 'next_run' => null];
        }

        $lastRunUtc = $row['auto_sync_last_run']; // valor em UTC no banco
        $interval   = (int)($row['auto_sync_interval'] ?? 60);

        // Converter UTC → horário de Brasília para exibição nas views
        // strtotime() interpretaria a string como horário local sem o sufixo UTC
        if ($lastRunUtc) {
            $lastRunTs = strtotime($lastRunUtc . ' UTC');
            $lastRun   = date('Y-m-d H:i:s', $lastRunTs); // exibe em São Paulo (timezone definido)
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
