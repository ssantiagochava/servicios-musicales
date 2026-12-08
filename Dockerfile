# Imagen para publicar en Railway: PHP 8.2 + Apache, con la app en /servicios-musicales/
FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY . /var/www/html/servicios-musicales/

# Los scripts y la base quedan fuera de la carpeta publica
RUN mkdir -p /opt/servicios \
 && mv /var/www/html/servicios-musicales/database /var/www/html/servicios-musicales/docker /opt/servicios/ \
 && cp /opt/servicios/docker/config.railway.php /var/www/html/servicios-musicales/config.php \
 && cp /opt/servicios/docker/index.php /var/www/html/index.php \
 && cp /opt/servicios/docker/apache.conf /etc/apache2/conf-enabled/servicios.conf \
 && sed -i 's/\r$//' /opt/servicios/docker/arrancar.sh

CMD ["sh", "/opt/servicios/docker/arrancar.sh"]
