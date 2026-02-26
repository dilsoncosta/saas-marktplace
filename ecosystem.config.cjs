// ecosystem.config.cjs - PM2 para SellSense PHP
module.exports = {
  apps: [{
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
    out_file: '/home/user/webapp/logs/access.log',
    log_date_format: 'YYYY-MM-DD HH:mm:ss',
  }]
};
