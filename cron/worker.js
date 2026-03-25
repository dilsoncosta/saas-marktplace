/**
 * SellSense Cron Worker
 *
 * Processo permanente via PM2. Executa cron/run.php
 * a cada 60 segundos. Quando o PHP é morto por timeout,
 * chama cleanup_lock.php para liberar locks do banco.
 */

const { execFile, execFileSync } = require('child_process');
const fs   = require('fs');
const path = require('path');

const PHP_BIN        = process.env.PHP_BIN     || '/usr/bin/php8.2';
const CRON_SCRIPT    = process.env.CRON_SCRIPT || path.join(__dirname, 'run.php');
const CRON_LOG       = process.env.CRON_LOG    || path.join(__dirname, '../logs/autosync.log');
const CLEANUP_SCRIPT = path.join(__dirname, 'cleanup_lock.php');
const INTERVAL_MS    = 60 * 1000;   // intervalo entre execuções
const TIMEOUT_MS     = 8 * 60 * 1000; // timeout máximo do PHP (8 min)

let phpRunning = false;

// ─── Logging ───────────────────────────────────────────────
function log(msg) {
  const ts   = new Date().toISOString().replace('T', ' ').slice(0, 19);
  const line = `[${ts}] [worker] ${msg}\n`;
  process.stdout.write(line);
  try { fs.appendFileSync(CRON_LOG, line); } catch (_) {}
}

// ─── Liberar locks após timeout ────────────────────────────
function releaseLocks() {
  if (!fs.existsSync(CLEANUP_SCRIPT)) return;
  try {
    const out = execFileSync(PHP_BIN, [CLEANUP_SCRIPT], { timeout: 15000 }).toString().trim();
    if (out) log('Cleanup: ' + out);
  } catch (e) {
    log('Cleanup falhou: ' + e.message);
  }
}

// ─── Executar cron/run.php ─────────────────────────────────
function runCron() {
  if (phpRunning) {
    log('PHP ainda rodando, aguardando próximo ciclo...');
    return;
  }

  phpRunning = true;

  execFile(PHP_BIN, [CRON_SCRIPT], { timeout: TIMEOUT_MS }, (err, stdout, stderr) => {
    if (stdout && stdout.trim()) {
      try { fs.appendFileSync(CRON_LOG, stdout); } catch (_) {}
    }
    if (stderr && stderr.trim()) {
      try { fs.appendFileSync(CRON_LOG, stderr); } catch (_) {}
    }

    if (err) {
      if (err.killed || err.signal === 'SIGTERM') {
        log(`AVISO: PHP encerrado por timeout (${TIMEOUT_MS / 60000}min). Liberando locks...`);
      } else if (err.code && err.code !== 0) {
        log(`ERRO: PHP saiu com código ${err.code}`);
      }
      releaseLocks();
    }

    phpRunning = false;
  });
}

// ─── Inicialização ─────────────────────────────────────────
log(`Cron worker iniciado. Intervalo: ${INTERVAL_MS / 1000}s | Timeout: ${TIMEOUT_MS / 60000}min`);
log(`Script: ${CRON_SCRIPT}`);

// Liberar qualquer lock residual ao iniciar
releaseLocks();

// Executar imediatamente ao iniciar
runCron();

// Loop principal — mantém o processo vivo e dispara a cada 60s
const ticker = setInterval(runCron, INTERVAL_MS);

// Keepalive explícito — garante que o processo não encerre
// mesmo quando não há nada no event loop (Node 20 otimiza saídas)
const keepAlive = setInterval(() => {}, 30 * 1000);

// ─── Graceful shutdown ─────────────────────────────────────
function shutdown(signal) {
  log(`Worker encerrado (${signal}).`);
  clearInterval(ticker);
  clearInterval(keepAlive);
  process.exit(0);
}
process.on('SIGTERM', () => shutdown('SIGTERM'));
process.on('SIGINT',  () => shutdown('SIGINT'));
