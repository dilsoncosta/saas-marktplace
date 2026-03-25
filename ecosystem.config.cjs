// ecosystem.config.cjs - PM2 para SellSense PHP
module.exports = {
  apps: [
    // ==========================================
    // App 1: Servidor Web PHP
    // ==========================================
    {
      name: 'sellsense',
      script: 'php8.2',
      args: '-S 0.0.0.0:3000 -t public/',
      cwd: '/home/user/webapp',
      interpreter: 'none',
      watch: false,
      instances: 1,
      exec_mode: 'fork',
      env: {
        NODE_ENV: 'production',
      },
      error_file: '/home/user/webapp/logs/error.log',
      out_file:   '/home/user/webapp/logs/access.log',
      log_date_format: 'YYYY-MM-DD HH:mm:ss',
      // Reiniciar automaticamente se travar
      max_restarts: 10,
      restart_delay: 3000,
    },

    // ==========================================
    // App 2: Cron de Sincronização Bling
    // Roda o script cron/run.php a cada 60s.
    // O próprio script verifica o intervalo
    // configurado por tenant (15min a 24h),
    // então rodar frequente aqui é seguro —
    // ele não faz nada se não for a hora.
    // ==========================================
    {
      name: 'sellsense-cron',
      script: '/home/user/webapp/cron/worker.js',
      cwd: '/home/user/webapp',
      watch: false,
      instances: 1,
      exec_mode: 'fork',
      env: {
        NODE_ENV: 'production',
        PHP_BIN:  '/usr/bin/php8.2',
        CRON_SCRIPT: '/home/user/webapp/cron/run.php',
        CRON_LOG:    '/home/user/webapp/logs/autosync.log',
      },
      error_file: '/home/user/webapp/logs/cron-error.log',
      out_file:   '/home/user/webapp/logs/cron-out.log',
      log_date_format: 'YYYY-MM-DD HH:mm:ss',
      max_restarts: 999,
      restart_delay: 1000,
    }
  ]
};
