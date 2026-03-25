/**
 * SellSense Cron Worker
 *
 * Loop permanente gerenciado pelo PM2.
 * Dispara cron/run.php a cada 60 segundos.
 * Ao iniciar e após timeout, chama reset_locks.php
 * para liberar locks presos no banco.
 */

const { execFile } = require('child_process');
const fs           = require('fs');
const path         = require('path');

const PHP_BIN      = process.env.PHP_BIN      || '/usr/bin/php8.2';
const CRON_SCRIPT  = process.env.CRON_SCRIPT  || path.join(__dirname, 'run.php');
const RESET_SCRIPT = path.join(__dirname, 'reset_locks.php');
const CRON_LOG     = process.env.CRON_LOG     || path.join(__dirname, '../logs/autosync.log');
const INTERVAL_MS  = 60 * 1000;     // verificar a cada 60s
const TIMEOUT_MS   = 8 * 60 * 1000; // matar PHP após 8 minutos

let running = false;

function log(msg) {
  const ts   = new Date().toISOString().replace('T', ' ').slice(0, 19);
  const line = `[${ts}] [worker] ${msg}\n`;
  process.stdout.write(line);
  try { fs.appendFileSync(CRON_LOG, line); } catch(_) {}
}

function resetLocks(callback) {
  execFile(PHP_BIN, [RESET_SCRIPT], { timeout: 15000 }, (err, stdout) => {
    const msg = (stdout || '').trim();
    if (msg) log('Reset locks: ' + msg);
    if (err) log('Aviso reset locks: ' + err.message);
    if (callback) callback();
  });
}

function runCron() {
  if (running) {
    log('Sync anterior ainda em execução, aguardando...');
    return;
  }

  running = true;

  execFile(PHP_BIN, [CRON_SCRIPT], { timeout: TIMEOUT_MS }, (err, stdout, stderr) => {
    if (stdout) {
      try { fs.appendFileSync(CRON_LOG, stdout); } catch(_) {}
    }

    if (err && err.killed) {
      log(`AVISO: cron/run.php ultrapassou ${TIMEOUT_MS/60000}min — resetando locks...`);
      resetLocks(() => { running = false; });
    } else {
      if (err && err.code !== 0) {
        log(`ERRO: cron/run.php saiu com código ${err.code}`);
        resetLocks(() => { running = false; });
      } else {
        running = false;
      }
    }
  });
}

log(`Cron worker iniciado. Intervalo: ${INTERVAL_MS/1000}s | Timeout: ${TIMEOUT_MS/60000}min`);
log(`Script: ${CRON_SCRIPT}`);

// Ao iniciar: resetar possíveis locks residuais de restarts anteriores
// Depois aguardar 5s e iniciar o primeiro ciclo
resetLocks(() => {
  runCron();
  setInterval(runCron, INTERVAL_MS);
});

// Graceful shutdown
process.on('SIGTERM', () => { log('Worker encerrado pelo PM2.'); process.exit(0); });
process.on('SIGINT',  () => { log('Worker encerrado.'); process.exit(0); });
