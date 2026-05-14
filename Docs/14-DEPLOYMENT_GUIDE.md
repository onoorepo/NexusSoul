# 🚀 Deployment Guide: Production Go-Live

## 1. Server Environment
- **OS:** Ubuntu 22.04 / 24.04 LTS.
- **Web Server:** Nginx with PHP-FPM 8.2+.
- **Process Manager:** Supervisor (for Queues and Horizon).
- **Reverse Proxy:** Webmin / Virtualmin (Recommended for easy SSL management).

## 2. WAHA Sidecar Setup
NexusSoul requires a running instance of WAHA. It is recommended to run it via Docker on the same VPS or a linked private network.

```bash
docker run -d \
  --name waha \
  -p 3000:3000 \
  -e WHATSAPP_API_KEY=your_secret_key \
  devlikeapro/waha
```

## 3. Nginx Configuration
```nginx
server {
    listen 80;
    server_name nexussoul.yourdomain.com;
    root /var/www/nexussoul/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-XSS-Protection "1; mode=block";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

## 4. Supervisor (Horizon)
Create a config file `/etc/supervisor/conf.d/nexussoul-horizon.conf`:

```ini
[program:nexussoul-horizon]
process_name=%(program_name)s
command=php /var/www/nexussoul/artisan horizon
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/nexussoul/storage/logs/horizon.log
stopwaitsecs=3600
```

## 5. Deployment Script (`deploy.sh`)
```bash
#!/bin/bash
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan horizon:terminate # Restarts Horizon
npm install
npm run build
```

## 6. Post-Deployment Checks
1. Verify SSL via Certbot.
2. Check `php artisan horizon` status.
3. Test the Webhook connection from WAHA.
4. Monitor `storage/logs/laravel.log` for any AI connection errors.
