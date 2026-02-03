<?php

namespace CommonBackendUtils\statichost;

class HostingUtils
{
    public static function generateApacheVhost(string $domain, string $root, string $email = 'admin@example.com'): string
    {
        return <<<CONF
<VirtualHost *:80>
    ServerName {$domain}
    ServerAdmin {$email}
    DocumentRoot {$root}
    
    <Directory "{$root}">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog \${APACHE_LOG_DIR}/{$domain}_error.log
    CustomLog \${APACHE_LOG_DIR}/{$domain}_access.log combined
</VirtualHost>
CONF;
    }

    public static function generateNginxConf(string $domain, string $root): string
    {
        return <<<CONF
server {
    listen 80;
    server_name {$domain};
    root {$root};
    index index.php index.html;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
    }
}
CONF;
    }
}
