#!/bin/bash
set -e

PORT="${PORT:-10000}"

echo "=========================================================="
echo " Starting Doctors Appointment System on Port $PORT"
echo " PHP Version: $(php -r 'echo PHP_VERSION;')"
echo " OpenSSL: $(php -r 'echo OPENSSL_VERSION_TEXT;')"
echo "=========================================================="

# 1. Configure Apache port dynamically
sed -i "s/Listen [0-9]*/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost \*:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# 2. Render Reverse Proxy & Port 10000 Redirect Fix (CRITICAL)
cat << 'EOF' > /etc/apache2/conf-available/render-proxy.conf
ServerName localhost
UseCanonicalName Off
UseCanonicalPhysicalPort Off
EOF

a2enconf render-proxy

# 3. Enable AllowOverride All in /etc/apache2/apache2.conf for .htaccess
sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

# 4. Ensure asset upload directory exists with write permissions
mkdir -p /var/www/html/assets/img
chown -R www-data:www-data /var/www/html/assets/img
chmod -R 777 /var/www/html/assets/img

echo "Starting Apache web server on port $PORT..."
exec apache2-foreground
