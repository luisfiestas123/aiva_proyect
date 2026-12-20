/**
 * PM2 — Gestor de procesos para el gateway de WhatsApp de AIVA en producción.
 *
 * Mantiene el gateway corriendo 24/7, lo reinicia si se cae y lo vuelve a levantar
 * al reiniciar el equipo/servidor (con pm2 save + pm2 startup). Así ya NO hay que
 * iniciarlo a mano desde la terminal.
 *
 * Uso:
 *   npm install -g pm2
 *   pm2 start ecosystem.config.cjs
 *   pm2 save
 *   (Windows) npm i -g pm2-windows-startup && pm2-startup install && pm2 save
 *   (Linux)   pm2 startup   -> ejecutar el comando que imprime -> pm2 save
 *
 * Comandos útiles: pm2 status | pm2 logs aiva-gateway | pm2 restart aiva-gateway | pm2 stop aiva-gateway
 */
module.exports = {
  apps: [
    {
      name: 'aiva-gateway',
      // Gateway multi-sesión (una sesión de WhatsApp por tenant).
      script: 'whatsapp-qr-gateway/server-multi.js',
      cwd: __dirname,
      instances: 1,
      exec_mode: 'fork',
      autorestart: true,
      watch: false,
      max_memory_restart: '600M',
      restart_delay: 3000,
      max_restarts: 30,
      min_uptime: '20s',
      error_file: 'storage/logs/gateway-error.log',
      out_file: 'storage/logs/gateway-out.log',
      merge_logs: true,
      time: true,
      env: {
        NODE_ENV: 'production',
        GATEWAY_OUTBOUND_PORT: 3000,
      },
    },
  ],
};
