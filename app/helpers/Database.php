<?php
// ============================================
// Core: Database Connection (Singleton PDO)
// ============================================

class Database {
    private static ?PDO $instance = null;

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            try {
                self::$instance = new PDO(
                    'sqlite:' . DB_PATH,
                    null,
                    null,
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );
                self::$instance->exec("PRAGMA journal_mode=WAL");
                self::$instance->exec("PRAGMA busy_timeout=30000"); // esperar até 30s em locks (sync longo)
                self::$instance->exec("PRAGMA synchronous=NORMAL"); // melhor perf com WAL
                self::$instance->exec("PRAGMA foreign_keys=ON");
                self::$instance->exec("PRAGMA cache_size=-8000"); // 8MB cache
            } catch (PDOException $e) {
                if (APP_DEBUG) {
                    die('Erro de conexão: ' . $e->getMessage());
                }
                die('Erro interno do servidor. Tente novamente.');
            }
        }
        return self::$instance;
    }

    // Prevenir clone e deserialização
    private function __clone() {}
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}
