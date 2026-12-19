# Ubuntu + Nginx / CloudPanel deployment

Suggested baseline: 2 vCPU / 4 GB RAM for Laravel + MySQL; 4 vCPU / 8 GB RAM for combined CPU model inference. Measure memory and request latency on your server. No Docker required.

## Server setup
Ubuntu 24.04 example: install php8.3-cli php8.3-fpm php8.3-mysql php8.3-gd php8.3-xml php8.3-curl php8.3-mbstring php8.3-zip nginx mysql-server python3-venv unzip composer. Install Node.js 22+ separately if rebuilding front end.

Create a MySQL database and dedicated restricted user using your database administration tool, granting rights only to the application database. Extract the project to /var/www/photocontest (or CloudPanel site directory). Point the document root to **public**, not project root. Use PHP 8.3+ and a WebP-enabled GD extension. Copy .env.example to .env and enter DB details, APP_URL, SMTP settings, and a unique MODERATION_SECRET (generate with openssl rand -hex 32). Keep APP_DEBUG=false and SESSION_SECURE_COOKIE=true behind HTTPS.

Run deploy/install.sh as your deployment user. Set storage and bootstrap/cache writable by PHP-FPM/service user; keep .env restricted (e.g. mode 640, application group). Ensure deployment and queue users can read code. Do not use chmod 777. Never expose storage or vendor via Nginx.

Use deploy/nginx.conf as a template, updating domain, root, and PHP socket. Check nginx -t; reload Nginx. Obtain an HTTPS certificate through CloudPanel or Certbot and redirect HTTP to HTTPS. Configure PHP upload_max_filesize=10M (or your chosen file limit), post_max_size=110M, max_file_uploads=10, memory_limit=512M, max_execution_time=120. Reload PHP-FPM.

Create initial admin: php artisan contest:admin admin@yourdomain.example

## Queue and scheduler
Adapt deploy/photocontest-queue.service to the actual site path and user, copy to /etc/systemd/system/, then systemctl daemon-reload && systemctl enable --now photocontest-queue. Set queue retry_after greater than worker timeout (e.g. 180) in config/queue.php or DB_QUEUE_RETRY_AFTER=180 where supported. Start workers after migration. Check journalctl -u photocontest-queue.

Add to the application user's crontab:
    * * * * * cd /var/www/photocontest && /usr/bin/php artisan schedule:run >> /dev/null 2>&1

## Private moderation service
Create dedicated system user photomoderation and owned directory /var/lib/photomoderation. In moderation/, create python3 -m venv .venv, then .venv/bin/pip install -r requirements.txt. CPU-specific PyTorch wheels can be installed using the official PyTorch CPU index, compatible with the torchvision version. Set shared MODERATION_SECRET and optional FLAG_THRESHOLD in /etc/photocontest-moderation.env (restrict read permissions). Copy the service template to systemd and enable now. The only listener must be 127.0.0.1:8090. First initialization downloads weights and requires internet; ensure cache permissions. Validate health with an authenticated request, then test safe and flagged sample data. If initialization fails, consult service logs; do not guess a model's class mapping. Laravel marks failed classification for human review. The threshold is uncalibrated until evaluated for your dataset.

## SMTP and health
Configure SMTP password, mail host and port in .env. Test verification delivery and queue logs. Use an authenticated sender and configure SPF/DKIM/DMARC at the mail provider. /up checks Laravel startup only; verify MySQL, queue, and authenticated moderation health separately.

## Updates and backups
Back up MySQL and private storage together, along with secure copies of .env and the APP_KEY. Test restore on an isolated environment. Before updates: maintenance mode, backup, deploy source, composer install --no-dev, npm ci && npm run build if assets changed, php artisan migrate --force, php artisan optimize:clear, php artisan optimize, php artisan queue:restart, php artisan up. Review moderation dependency updates separately. Use Composer audit and npm audit and address findings before production.

## CloudPanel note
Set the site root to the project's public folder, adapt users/paths to the CloudPanel site's Linux account and PHP version. Use systemd for the queue and moderation on the host; Laravel does not need PM2. Configure scheduler using the site's cron user. Do not place model weights or uploaded originals under public/.
