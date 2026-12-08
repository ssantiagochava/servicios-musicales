#!/bin/sh
set -e

# Carga la base la primera vez (si ya tiene usuarios no hace nada)
php /opt/servicios/docker/iniciar_bd.php

# Apache solo admite un modulo de procesos; PHP necesita prefork
a2dismod -f mpm_event mpm_worker >/dev/null 2>&1 || true
a2enmod mpm_prefork >/dev/null 2>&1 || true

# Railway indica el puerto en la variable PORT
sed -ri "s/^Listen .*/Listen ${PORT:-80}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT:-80}>/" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
