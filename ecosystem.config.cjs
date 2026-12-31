module.exports = {
  apps: [
    {
      name: 'unvideoscrapper',
      cwd: '/var/www/unvideoscrapper',
      script: 'artisan',
      args: 'serve --host=127.0.0.1 --port=8004 --no-reload',
      instances: 1,
      exec_mode: 'fork',
      autorestart: true,
      watch: false,
      interpreter: 'php',
      interpreter_args: '',
      env: {
        NODE_ENV: 'production',
        APP_ENV: 'production',
        APP_DEBUG: 'false',
        APP_URL: 'https://uncensoredhentaihd.com',
      },
      error_file: '/var/www/unvideoscrapper/storage/logs/pm2-error.log',
      out_file: '/var/www/unvideoscrapper/storage/logs/pm2-out.log',
      log_file: '/var/www/unvideoscrapper/storage/logs/pm2-combined.log',
      time: true,
    },
  ],
};
