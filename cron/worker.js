/**
 * SellSense Cron Worker
 * 
 * Loop permanente gerenciado pelo PM2.
 * Dispara cron/run.php a cada 60 segundos.
 * O script PHP verifica internamente o intervalo
 * configurado por tenant antes de sincronizar.
 */

const { execFile } = require('child_process');
const fs           = require('fs');
const path         = require('path');

const PHP_BIN    = process.env.PHP_BIN    || '/usr/bin/php8.2';
const CRON_SCRIPT = process.env.CRON_SCRIPT || path.join(__dirname, 'run.php');
const CRON_LOG    = process.env.CRON_LOG    || path.join(__dirname, '../logs/autosync.log');
const INTERVAL_MS = 60 * 1000; // checar a cada 60 segundos

let running = false;

function log(msg) {
  const ts  = new Date().toISOString().replace('T', ' ').slice(0, 19);
  const line = `[${ts}] [worker] ${msg}\n`;
  process.stdout.write(line);
  try { fs.appendFileSync(CRON_LOG, line); } catch(_) {}
}

function runCron() {
  if (running) {
    log('Sync anterior ainda em execução, aguardando...');
    return;
  }

  running = true;

  execFile(PHP_BIN, [CRON_SCRIPT], { timeout: 5 * 60 * 1000 }, (err, stdout, stderr) => {
    // Gravar saída no log
    if (stdout) {
      try { fs.appendFileSync(CRON_LOG, stdout); } catch(_) {}
    }
    if (err && err.killed) {
      log('AVISO: cron/run.php ultrapassou timeout de 5 minutos e foi encerrado.');
    } else if (err && err.code !== 0) {
      log(`ERRO: cron/run.php saiu com código ${err.code}: ${err.message}`);
    }
    running = false;
  });
}

log(`Cron worker iniciado. Intervalo de verificação: ${INTERVAL_MS / 1000}s`);
log(`Script: ${CRON_SCRIPT}`);

// Primeira execução imediata ao iniciar
runCron();

// Executar a cada INTERVAL_MS
setInterval(runCron, INTERVAL_MS);

// Graceful shutdown
process.on('SIGTERM', () => { log('Worker encerrado pelo PM2.'); process.exit(0); });
process.on('SIGINT',  () => { log('Worker encerrado.'); process.exit(0); });
