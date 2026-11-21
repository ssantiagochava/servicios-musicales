<?php
// Zona horaria única de la aplicación. Sin esto PHP usa la de php.ini (en XAMPP suele ser
// Europa/Berlín) mientras MySQL usa la del sistema, y después de las 5 p. m. en Costa Rica
// PHP cree que ya es "mañana" mientras MySQL aún está en "hoy".

const ZONA_HORARIA = 'America/Costa_Rica';
// Costa Rica es UTC-6 todo el año (sin horario de verano): se fija en MySQL para que
// CURDATE() y NOW() coincidan siempre con date() de PHP, sin depender del servidor.
const ZONA_HORARIA_MYSQL = '-06:00';

date_default_timezone_set(ZONA_HORARIA);
